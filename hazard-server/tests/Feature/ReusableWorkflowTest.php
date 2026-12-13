<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\HazardReport;
use App\Models\User;
use App\Services\AccountMfa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReusableWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_departments_require_admin_and_preserve_category_and_report_history(): void
    {
        $this->seed();
        $citizen = User::factory()->create();
        $this->authenticateUser($citizen);
        $this->postJson('/api/admin/departments', ['id' => 'health', 'name' => 'Health Office'])->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()])->save();
        $this->authenticateUser($admin);
        $this->postJson('/api/admin/departments', ['id' => 'health', 'name' => 'Health Office'])->assertCreated();
        $this->patchJson('/api/admin/departments/mdrrmo', ['name' => 'Disaster Office', 'is_active' => false])->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->patchJson('/api/admin/categories/accident/routing', ['department_id' => 'health'])->assertOk();
        $this->assertSame('health', Category::findOrFail('accident')->department_id);
        $this->patchJson('/api/admin/departments/health', ['name' => 'Community Health Office', 'is_active' => true])->assertOk();
        $this->seed();
        $this->assertSame('health', Category::findOrFail('accident')->department_id);
        $this->assertSame('Community Health Office', Department::findOrFail('health')->name);
        $this->patchJson('/api/admin/departments/general', ['name' => 'General Services', 'is_active' => false])->assertUnprocessable();
        $report = HazardReport::create(['reference_number' => 'HZ-ROUTING-HISTORY', 'user_id' => $citizen->id, 'category_id' => 'accident', 'department_id' => 'health', 'title' => 'Synthetic previous assignment', 'description' => 'Synthetic history retained after office archival.', 'address' => 'Synthetic Street', 'barangay' => 'Anambongan', 'selected_latitude' => 15.864, 'selected_longitude' => 120.399, 'location_source' => 'manual']);
        $this->patchJson('/api/admin/categories/accident/routing', ['department_id' => 'mdrrmo'])->assertOk();
        $this->patchJson('/api/admin/departments/health', ['name' => 'Community Health Office', 'is_active' => false])->assertOk();
        $this->assertSame('health', $report->fresh()->department_id);
        $this->assertFalse(Department::findOrFail('health')->is_active);
        $this->patchJson('/api/admin/categories/accident/routing', ['department_id' => 'health'])->assertUnprocessable();
    }

    public function test_one_seed_command_loads_initial_admin_and_preserves_existing_passwords(): void
    {
        config(['initial_accounts.password' => 'synthetic-private-password']);
        $this->seed();
        $this->assertSame(1, User::count());
        $this->assertSame(10, Category::count());
        $this->assertSame(5, Department::count());
        $this->assertSame(4, DB::table('badges')->count());
        $admin = User::where('email', 'admin@munialert.test')->firstOrFail();
        $hash = $admin->password;
        config(['initial_accounts.password' => 'different-private-password']);
        $this->seed();
        $this->assertSame($hash, $admin->fresh()->password);
        $this->assertSame(1, User::count());
    }

    public function test_administrator_can_manage_achievement_definitions_without_reseeding_deleted_badges(): void
    {
        $badge = [
            'name' => 'Community Watch', 'description' => 'Recognizes verified community reports.',
            'threshold' => 25, 'color' => 'bronze', 'reward_type' => 'gift', 'reward_description' => 'Certificate',
        ];
        $bronze = DB::table('badges')->where('threshold', 50)->value('id');
        $this->postJson('/api/admin/badges', $badge)->assertUnauthorized();
        $this->authenticateUser(User::factory()->create());
        $this->postJson('/api/admin/badges', $badge)->assertForbidden();
        $this->patchJson("/api/admin/badges/{$bronze}", $badge)->assertForbidden();
        $this->deleteJson("/api/admin/badges/{$bronze}")->assertForbidden();

        $this->authenticateUser(User::factory()->create(['role' => 'admin']));
        $this->postJson('/api/admin/badges', array_replace($badge, ['threshold' => 50]))->assertUnprocessable()->assertJsonValidationErrors('threshold');
        $this->postJson('/api/admin/badges', array_replace($badge, ['threshold' => 0, 'color' => 'unknown', 'reward_description' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors(['threshold', 'color', 'reward_description']);
        $id = $this->postJson('/api/admin/badges', $badge)->assertCreated()->assertJsonPath('threshold', 25)->json('id');
        $this->patchJson("/api/admin/badges/{$id}", array_replace($badge, ['threshold' => 35, 'color' => 'silver', 'reward_type' => 'cash', 'cash_amount' => 75.50]))
            ->assertOk()->assertJsonPath('threshold', 35)->assertJsonPath('color', 'silver')->assertJsonPath('reward_description', null);

        // Existing clients can still update the descriptive fields without sending the threshold or color.
        $legacyEdit = ['name' => 'Updated badge', 'description' => 'Updated achievement description.', 'reward_type' => 'none'];
        $this->patchJson("/api/admin/badges/{$id}", $legacyEdit)->assertOk()->assertJsonPath('threshold', 35)->assertJsonPath('cash_amount', null);
        $this->getJson('/api/badges')->assertJsonFragment(['id' => $id, 'name' => 'Updated badge']);
        $this->getJson('/api/profile')->assertJsonFragment(['id' => $id, 'earned' => false]);

        $this->deleteJson("/api/admin/badges/{$bronze}")->assertNoContent();
        $this->deleteJson("/api/admin/badges/{$bronze}")->assertNotFound();
        $this->patchJson("/api/admin/badges/{$bronze}", $legacyEdit)->assertNotFound();
        $this->seed();
        $this->getJson('/api/badges')->assertJsonMissing(['id' => $bronze])->assertJsonFragment(['id' => $id, 'name' => 'Updated badge']);
        $this->getJson('/api/profile')->assertJsonMissing(['threshold' => 50]);
        $this->assertDatabaseHas('badges', ['id' => $bronze, 'threshold' => 50, 'is_deleted' => 1]);
        $replacement = $this->postJson('/api/admin/badges', array_replace($badge, ['threshold' => 50]))
            ->assertCreated()->assertJsonMissingPath('active_threshold')->json('id');
        $this->assertNotEquals($bronze, $replacement);
        $this->getJson('/api/badges')->assertJsonMissing(['id' => $bronze])->assertJsonFragment(['id' => $replacement, 'threshold' => 50]);
    }

    public function test_saved_code_resets_once_revokes_sessions_and_preserves_admin_mfa(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()])->save();
        $codes = app(AccountMfa::class)->recoveryCodes($user);
        $user->createToken('old');
        $payload = ['email' => $user->email, 'code' => $codes[0], 'password' => 'new-isolated-password', 'password_confirmation' => 'new-isolated-password'];
        $this->postJson('/api/auth/recovery/code', $payload)->assertOk()->assertJsonMissingPath('user');
        $this->assertTrue(Hash::check($payload['password'], $user->fresh()->password));
        $this->assertTrue($user->fresh()->mfa_enabled);
        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/auth/recovery/code', $payload)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertCount(9, $user->fresh()->mfa_recovery_codes);
    }

    public function test_invalid_initial_admin_configuration_rolls_back_reference_writes(): void
    {
        config(['initial_accounts.password' => 'short']);
        try {
            $this->seed();
            $this->fail('Partial credential configuration must reject the seed command.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('Initial administrator configuration', $error->getMessage());
        }
        $this->assertSame(0, User::count());
        $this->assertSame(0, Department::count());
        $this->assertSame(0, Category::count());
    }

    public function test_recovery_errors_do_not_expose_accounts_and_lockout_applies_to_codes(): void
    {
        $user = User::factory()->create();
        $codes = app(AccountMfa::class)->recoveryCodes($user);
        $payload = ['email' => $user->email, 'code' => 'aaaaaaaaaa-bbbbbbbbbb', 'password' => 'new-isolated-password', 'password_confirmation' => 'new-isolated-password'];
        $unknown = $this->postJson('/api/auth/recovery/code', $payload + [])->assertUnprocessable()->json('errors.code');
        $payload['email'] = 'unknown@example.test';
        $this->assertSame($unknown, $this->postJson('/api/auth/recovery/code', $payload)->assertUnprocessable()->json('errors.code'));
        $payload['email'] = $user->email;
        for ($i = 0; $i < 4; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.1.'.($i + 1)]);
            $this->postJson('/api/auth/recovery/code', $payload)->assertUnprocessable();
        }
        $payload['code'] = $codes[0];
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.1.10']);
        $this->postJson('/api/auth/recovery/code', $payload)->assertUnprocessable();
        $this->assertCount(10, $user->fresh()->mfa_recovery_codes);
        $this->postJson('/api/auth/register', [])->assertUnprocessable()->assertJsonPath('code', 'validation_error')->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_citizen_can_create_saved_codes_after_recent_verification(): void
    {
        $user = User::factory()->create();
        $this->authenticateUser($user);
        $this->postJson('/api/security/recovery-codes')->assertOk()->assertJsonCount(10, 'recovery_codes');
        $this->assertCount(10, $user->fresh()->mfa_recovery_codes);
        $this->assertFalse($user->fresh()->mfa_enabled);
    }
}
