<?php

namespace App\Services;

use App\Jobs\SendSecurityMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountRecovery
{
    private const OPERATOR_RESET = 'operator-admin-reset';

    public function __construct(private AccountMfa $mfa, private SecuritySessions $sessions, private SecurityEvents $events) {}

    public function available(): bool
    {
        $origin = config('security.frontend_url');
        $parts = is_string($origin) ? parse_url($origin) : false;

        return config('security.recovery_enabled') && is_string($origin) && filter_var($origin, FILTER_VALIDATE_URL)
            && $parts && ! empty($parts['host']) && ! str_contains($parts['host'], '*') && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! isset($parts['query']) && ! isset($parts['fragment']) && in_array($parts['path'] ?? '', ['', '/'], true)
            && (($parts['scheme'] ?? '') === 'https' || (app()->environment('local', 'testing') && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1'], true)))
            && app(AccountMailDelivery::class)->available();
    }

    public function request(string $email, string $purpose, ?Request $request = null): void
    {
        $this->queueLink($email, $purpose, $request);
    }

    public function requestAdminRecovery(string $email): bool
    {
        return $this->queueLink($email, 'reset', null, true);
    }

    private function queueLink(string $email, string $purpose, ?Request $request, bool $operatorReset = false): bool
    {
        if (! $this->available()) {
            return false;
        }

        // The user lock serializes issuance/reset/email changes and throttles a
        // recipient independently of shared IPs. No unknown-account distinction.
        return DB::transaction(function () use ($email, $purpose, $request, $operatorReset) {
            $user = User::where('email', strtolower(trim($email)))->lockForUpdate()->first();
            if (! $user || ! $user->is_active || ! app(AccountMailDelivery::class)->recipientAllowed($user->email)
                || ($purpose === 'reset' && ! $this->canReset($user, $operatorReset))) {
                return false;
            }
            if (DB::table('security_challenges')->where('user_id', $user->id)->where('purpose', $purpose)->where('created_at', '>', now()->subMinute())->exists()) {
                return false;
            }
            // Verification emails prove access to the same address. A resend must
            // leave previously delivered links usable until one proves ownership.
            if ($purpose === 'reset') {
                DB::table('security_challenges')->where('user_id', $user->id)->where('purpose', $purpose)->update(['consumed' => true, 'payload' => null]);
            }
            $proof = Str::random(64);
            $id = (string) Str::uuid();
            DB::table('security_challenges')->insert([
                'id' => $id, 'user_id' => $user->id, 'token_hash' => hash('sha256', $proof), 'purpose' => $purpose,
                'security_version' => $user->security_version, 'fingerprint' => $this->mfa->fingerprint($user),
                'role' => $user->role, 'platform' => 'mail', 'binding' => $operatorReset ? self::OPERATOR_RESET : null,
                'expires_at' => now()->addMinutes(30), 'created_at' => now(), 'updated_at' => now(),
                'payload' => Crypt::encryptString($proof),
            ]);
            $event = $purpose === 'reset' ? 'recovery_requested' : 'email_verification_requested';
            $this->events->record($operatorReset ? 'operator_admin_recovery_requested' : $event, $user, $request);
            SendSecurityMail::dispatch($id)->onConnection('security-mail')->onQueue('security-mail');

            return true;
        });
    }

    private function canReset(User $user, bool $operatorReset): bool
    {
        return $user->has_password && ($operatorReset ? $user->role === 'admin' : $user->local_email_verified_at !== null);
    }

    public function consume(string $token, string $purpose, ?string $password, Request $request): void
    {
        if (! $this->available()) {
            throw ValidationException::withMessages(['token' => 'Account recovery is unavailable. Contact approved municipal support.']);
        }
        [$id, $proof] = explode('.', $token);
        $found = DB::table('security_challenges')->where('id', $id)->first();
        $valid = $found ? DB::transaction(function () use ($found, $id, $proof, $purpose, $password, $request) {
            $user = User::whereKey($found->user_id)->lockForUpdate()->first();
            $challenge = DB::table('security_challenges')->where('id', $id)->lockForUpdate()->first();
            if (! $user || ! $user->is_active || ! $challenge || $challenge->purpose !== $purpose || $challenge->platform !== 'mail'
                || $challenge->consumed || Carbon::parse($challenge->expires_at)->lte(now())
                || ! hash_equals($challenge->token_hash, hash('sha256', $proof)) || ! hash_equals($challenge->fingerprint, $this->mfa->fingerprint($user))) {
                return false;
            }
            $operatorReset = $challenge->binding === self::OPERATOR_RESET;
            if ($purpose === 'reset' && ! $this->canReset($user, $operatorReset)) {
                return false;
            }
            if ($purpose === 'verify') {
                DB::table('security_challenges')->where('user_id', $user->id)->where('purpose', 'verify')->where('consumed', false)
                    ->update(['consumed' => true, 'payload' => null]);
                $user->forceFill(['local_email_verified_at' => now()])->save();
                $this->events->record('email_verified', $user, $request);
                app(ActivityLog::class)->record($user, 'Verified email address');
            } else {
                DB::table('security_challenges')->where('id', $id)->update(['consumed' => true, 'payload' => null]);
                if ($operatorReset) {
                    $user->local_email_verified_at ??= now();
                    if (! $user->mfa_enabled) {
                        $user->mfa_enrollment_until = now()->addMinutes(15);
                        $user->mfa_initial_setup_pending = false;
                    }
                }
                $user->password = $password;
                $this->sessions->invalidate($user);
                $this->events->record($operatorReset ? 'operator_admin_recovery_completed' : 'password_recovered', $user, $request);
                app(ActivityLog::class)->record($user, 'Recovered account password');
            }

            return true;
        }) : false;
        if (! $valid) {
            throw ValidationException::withMessages(['token' => $purpose === 'verify'
                ? 'This verification link is invalid or expired. Sign in and request a new link in Settings → Account security & email.'
                : 'This link is invalid or expired. Request a new link.']);
        }
    }
}
