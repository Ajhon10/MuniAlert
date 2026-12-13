<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountOnboarding;
use App\Services\PushDevices;
use App\Services\SecurityEvents;
use App\Services\SecuritySessions;
use App\Support\PasswordInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminAccountController extends Controller
{
    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        return User::whereIn('role', User::STAFF_ROLES)->orderBy('id')->paginate(20)->through(fn ($user) => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'assigned_barangay' => $user->assigned_barangay,
            'is_active' => $user->is_active, 'mfa_enabled' => $user->mfa_enabled,
            'mfa_required' => $user->requiresAdministratorMfa(),
            'identity_verified' => app(AccountOnboarding::class)->state($user)['identity_verified'],
        ]);
    }

    public function responders(Request $request)
    {
        $this->authorizeAdmin($request);
        $data = $request->validate(['search' => 'nullable|string|max:80']);
        $query = User::where('role', 'responder')->where('is_active', true)->whereNotNull('mfa_confirmed_at')->whereNotNull('mfa_secret')
            ->whereExists(fn ($policies) => $policies->from('policy_acceptances')->whereColumn('user_id', 'users.id')->where('version', config('onboarding.policy_version')));
        if (! empty($data['search'])) {
            $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $data['search']).'%');
        }

        return $query->orderBy('name')->orderBy('id')->limit(50)->get(['id', 'name']);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate(['name' => 'required|string|min:2|max:80',
            'email' => 'required|string|email|max:255|unique:users', 'password' => ['required', ...PasswordInput::rules(true)],
            'role' => ['sometimes', 'required', Rule::in(User::STAFF_ROLES)],
            'assigned_barangay' => ['nullable', 'required_if:role,barangay_official', 'prohibited_unless:role,barangay_official', Rule::in(config('municipality.barangays'))],
        ]);
        DB::transaction(function () use ($data, $request) {
            $user = new User($data);
            $user->role = $data['role'] ?? 'admin';
            $user->assigned_barangay = $data['assigned_barangay'] ?? null;
            $user->mfa_enrollment_until = now()->addMinutes(15);
            $user->save();
            app(SecurityEvents::class)->record('administrator_created', $user, $request);
            DB::table('admin_account_actions')->insert(['actor_id' => $request->user()->id, 'target_id' => $user->id, 'action' => 'created', 'created_at' => now()]);
        });

        $label = ($data['role'] ?? 'admin') === 'admin' ? 'Administrator' : 'Staff account';

        return response()->json(['message' => $label.' created. Complete MFA enrollment within 15 minutes, then accept the current policies.'], 201);
    }

    public function enrollment(Request $request, int $administrator)
    {
        $this->authorizeAdmin($request);
        DB::transaction(function () use ($request, $administrator) {
            $user = User::whereIn('role', User::STAFF_ROLES)->whereKey($administrator)->lockForUpdate()->firstOrFail();
            abort_unless($user->is_active && $user->requiresAdministratorMfa() && ! $user->mfa_enabled, 409, 'Only an active staff account awaiting MFA setup can receive a new enrollment window.');
            $user->forceFill(['mfa_enrollment_until' => now()->addMinutes(15), 'mfa_initial_setup_pending' => false])->save();
            app(SecurityEvents::class)->record('administrator_enrollment_authorized', $user, $request);
            DB::table('admin_account_actions')->insert(['actor_id' => $request->user()->id, 'target_id' => $user->id, 'action' => 'enrollment_authorized', 'created_at' => now()]);
        });

        return ['message' => 'A new 15-minute MFA enrollment window is available.'];
    }

    public function destroy(Request $request, int $administrator)
    {
        $this->authorizeAdmin($request);
        app(SecuritySessions::class)->requireRecent($request);
        DB::transaction(function () use ($request, $administrator) {
            $staff = User::whereIn('role', User::STAFF_ROLES)->orderBy('id')->lockForUpdate()->get();
            $user = $staff->firstWhere('id', $administrator);
            abort_unless($user, 404);
            abort_if($user->id === $request->user()->id, 409, 'You cannot delete the administrator account you are using. Sign in as the replacement administrator first.');
            abort_if($user->role === 'admin' && $user->is_active && $staff->where('role', 'admin')->where('is_active', true)->count() < 2, 409, 'The last active administrator cannot be deleted.');
            app(AccountOnboarding::class)->invalidateIdentity($user);
            app(SecuritySessions::class)->invalidate($user);
            $devices = app(PushDevices::class);
            $devices->revoke($devices->active()->where('user_id', $user->id));
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->forceFill(['is_active' => false, 'mfa_enrollment_until' => null, 'mfa_initial_setup_pending' => false])->save();
            app(SecurityEvents::class)->record('administrator_deleted', $user, $request);
            DB::table('admin_account_actions')->insert(['actor_id' => $request->user()->id, 'target_id' => $user->id, 'action' => 'deleted', 'created_at' => now()]);
            // Preserve foreign-key references in municipal history/audit records.
            $user->delete();
        });

        return ['message' => 'Account deleted and sign-in access revoked. Municipal history and the removal audit record are retained.'];
    }
}
