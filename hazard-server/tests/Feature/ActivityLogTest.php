<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_operators_can_filter_safe_records_from_both_roles_and_invalid_actions_do_not_appear(): void
    {
        $this->seed();
        $this->getJson('/api/admin/activity-logs')->assertUnauthorized();
        $citizen = User::factory()->verifiedReporter()->create(['name' => 'Activity fixture member', 'email' => 'activity-private@example.test']);
        $this->authenticateUser($citizen);
        $this->getJson('/api/admin/activity-logs')->assertForbidden();
        $this->patchJson('/api/profile', ['name' => 'Activity member', 'email' => $citizen->email])->assertOk();
        $this->patchJson('/api/profile', ['name' => ''])->assertUnprocessable();
        $this->getJson('/api/notifications')->assertOk();

        $admin = User::factory()->verifiedReporter()->create(['role' => 'admin']);
        $this->authenticateUser($admin);
        $this->postJson('/api/admin/departments', ['id' => 'activity-office', 'name' => 'Activity office'])->assertCreated();
        $this->getJson('/api/admin/activity-logs')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.action', 'Created response office')
            ->assertJsonPath('data.0.actor_role', 'admin')
            ->assertJsonPath('data.1.action', 'Updated profile')
            ->assertJsonPath('data.1.actor_role', 'citizen')
            ->assertJsonMissingPath('data.0.email')->assertDontSee($citizen->email);
        DB::table('activity_logs')->where('action', 'Updated profile')->update(['created_at' => '2026-12-02 16:15:00']);
        $this->getJson('/api/admin/activity-logs?role=citizen&day=2026-12-03&action=Updated%20profile')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.actor_name', 'Activity member');
        $this->getJson('/api/admin/activity-logs?role=citizen&day=2026-12-02')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('activity_logs', 2);
    }
}
