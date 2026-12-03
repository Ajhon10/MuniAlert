<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class InitialAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seed_has_no_shared_demo_logins_and_missing_password_creates_no_account(): void
    {
        app(DatabaseSeeder::class)->run();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('categories', 10);
    }

    public function test_configured_starter_admin_is_created_without_email_policy_or_identity_bypass(): void
    {
        config(['initial_accounts.password' => 'synthetic-private-password']);
        app(DatabaseSeeder::class)->run();
        $user = User::sole();
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('synthetic-private-password', $user->password));
        $this->assertNull($user->local_email_verified_at);
        $this->assertFalse($user->mfa_enabled);
        $this->assertTrue($user->mfa_initial_setup_pending);
        $this->assertNull($user->mfa_enrollment_until);
        $this->assertDatabaseCount('policy_acceptances', 0);
        $this->assertDatabaseCount('identity_verifications', 0);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'synthetic-private-password'])
            ->assertOk()->assertJsonPath('enrollment_required', true)->assertJsonMissingPath('token');
    }

    public function test_delayed_first_sign_in_lets_the_starter_enroll_once_and_own_their_credentials(): void
    {
        config(['initial_accounts.password' => 'synthetic-starter-password']);
        app(DatabaseSeeder::class)->run();
        $admin = User::sole();
        $this->travel(1)->days();

        $login = ['email' => $admin->email, 'password' => 'synthetic-starter-password'];
        $start = fn () => $this->postJson('/api/auth/login', $login)->assertOk()
            ->assertJsonPath('enrollment_required', true)->assertJsonMissingPath('token')->json();
        $expired = $start();
        $this->travel(config('security.challenge_minutes') + 1)->minutes();
        $this->postJson('/api/auth/mfa/verify', ['challenge_token' => $expired['challenge_token'], 'code' => '000000'])->assertUnprocessable();

        $setup = $start();
        $code = (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->timestamp, 30));
        $session = $this->postJson('/api/auth/mfa/verify', ['challenge_token' => $setup['challenge_token'], 'code' => $code])
            ->assertOk()->assertJsonCount(10, 'recovery_codes')->assertJsonMissingPath('user.mfa_initial_setup_pending')->json();
        $this->assertFalse($admin->fresh()->mfa_initial_setup_pending);
        $this->assertTrue($admin->fresh()->mfa_enabled);
        $this->assertNull($admin->fresh()->local_email_verified_at);

        $this->withToken($session['token'])->postJson('/api/account/policies', ['accepted' => true, 'version' => config('onboarding.policy_version')])
            ->assertOk()->assertJsonPath('can_administer', true)->assertJsonPath('email_verified', false);
        $this->getJson('/api/admin/stats')->assertOk();
        $this->patchJson('/api/profile', ['name' => $admin->name, 'email' => 'new-owner@example.test',
            'current_password' => 'synthetic-starter-password', 'password' => 'synthetic-new-password',
            'password_confirmation' => 'synthetic-new-password'])->assertOk();

        app(DatabaseSeeder::class)->run();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('new-owner@example.test', $admin->fresh()->email);
        $this->assertTrue(Hash::check('synthetic-new-password', $admin->fresh()->password));
        $this->assertFalse($admin->fresh()->mfa_initial_setup_pending);
        $this->postJson('/api/auth/login', ['email' => 'new-owner@example.test', 'password' => 'synthetic-new-password'])
            ->assertOk()->assertJsonPath('mfa_required', true)->assertJsonPath('enrollment_required', false);
    }

    public function test_production_seed_accepts_private_initial_credentials_and_is_idempotent(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['initial_accounts.name' => 'Municipal Operator', 'initial_accounts.email' => 'operator@municipality.gov.ph',
            'initial_accounts.password' => 'synthetic-private-password', 'initial_accounts.local_password_only' => true]);
        app(DatabaseSeeder::class)->run();
        $user = User::sole();
        $before = $user->getRawOriginal();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'synthetic-private-password'])
            ->assertOk()->assertJsonPath('enrollment_required', true)->assertJsonMissingPath('token');
        config(['initial_accounts.password' => 'changed-private-password']);
        app(DatabaseSeeder::class)->run();
        $this->assertSame($before, User::sole()->getRawOriginal());
        $this->assertDatabaseCount('users', 1);
    }

    public function test_password_only_local_starter_can_hand_off_to_an_mfa_protected_replacement(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['initial_accounts.password' => 'synthetic-starter-password', 'initial_accounts.local_password_only' => true]);
        app(DatabaseSeeder::class)->run();
        $starter = User::sole();
        $credentials = ['email' => $starter->email, 'password' => 'synthetic-starter-password'];
        $this->postJson('/api/auth/login', array_replace($credentials, ['password' => 'incorrect']))->assertUnprocessable();
        $session = $this->postJson('/api/auth/login', $credentials)->assertOk()
            ->assertJsonPath('user.mfa_enabled', false)->assertJsonMissingPath('challenge_token')->json();

        $policies = ['accepted' => true, 'version' => config('onboarding.policy_version')];
        $this->withToken($session['token'])->getJson('/api/admin/accounts')->assertForbidden();
        $this->postJson('/api/account/policies', $policies)->assertOk();
        $this->getJson('/api/security/status')->assertOk()->assertJsonPath('mfa_required', false);
        $this->getJson('/api/admin/accounts')->assertOk()->assertJsonPath('data.0.mfa_required', false);
        $this->deleteJson('/api/admin/accounts/'.$starter->id)->assertConflict();
        $this->travel(config('security.reauth_minutes') + 1)->minutes();
        $replacement = ['name' => 'Replacement Admin', 'email' => 'replacement@munialert.test', 'password' => 'synthetic-replacement-password'];
        $this->postJson('/api/admin/accounts', $replacement)->assertCreated();
        $replacementId = User::where('email', $replacement['email'])->firstOrFail()->id;
        $this->deleteJson('/api/admin/accounts/'.$replacementId)->assertStatus(428)->assertJsonPath('mfa_required', false);
        $this->postJson('/api/security/reauthenticate', ['password' => $credentials['password']])->assertOk();

        config(['initial_accounts.local_password_only' => false]);
        $this->getJson('/api/auth/me')->assertUnauthorized();
        config(['initial_accounts.local_password_only' => true]);
        $this->app['auth']->forgetGuards();
        $setup = $this->withoutToken()->postJson('/api/auth/login', $replacement)->assertOk()
            ->assertJsonPath('enrollment_required', true)->assertJsonMissingPath('token')->json();
        $code = (new Google2FA)->oathTotp($setup['secret'], intdiv(now()->timestamp, 30));
        $replacementSession = $this->postJson('/api/auth/mfa/verify', ['challenge_token' => $setup['challenge_token'], 'code' => $code])->assertOk()->json();
        $this->withToken($replacementSession['token'])->postJson('/api/account/policies', $policies)->assertOk();
        $this->deleteJson('/api/admin/accounts/'.$starter->id)->assertOk();
        $this->assertSoftDeleted($starter);
        $this->app['auth']->forgetGuards();
        $this->withToken($session['token'])->getJson('/api/auth/me')->assertUnauthorized();
        $this->withoutToken()->postJson('/api/auth/login', $credentials)->assertUnprocessable();
        app(DatabaseSeeder::class)->run();
        $this->assertSame($replacement['email'], User::sole()->email);
    }

    public function test_production_sample_email_and_invalid_password_are_rejected_without_partial_writes(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['initial_accounts.password' => 'synthetic-private-password']);
        try {
            app(DatabaseSeeder::class)->run();
            $this->fail('Production requires a reachable initial email.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('configuration is invalid', $error->getMessage());
            $this->assertStringNotContainsString('synthetic-private-password', $error->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_existing_citizen_is_never_promoted_by_seeding(): void
    {
        $user = User::factory()->create(['email' => 'admin@munialert.test']);
        config(['initial_accounts.password' => 'synthetic-private-password']);
        try {
            app(DatabaseSeeder::class)->run();
            $this->fail('An existing account cannot be taken over.');
        } catch (\RuntimeException) {
            $this->assertSame('citizen', $user->fresh()->role);
            $this->assertDatabaseCount('users', 1);
        }
    }

    public function test_reseeding_does_not_recreate_a_deleted_starter_administrator(): void
    {
        config(['initial_accounts.password' => 'synthetic-private-password']);
        app(DatabaseSeeder::class)->run();
        $user = User::sole();
        $user->delete();
        app(DatabaseSeeder::class)->run();
        $this->assertCount(0, User::all());
        $this->assertCount(1, User::withTrashed()->get());
    }
}
