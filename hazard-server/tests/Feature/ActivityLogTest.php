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
            ->assertJsonPath('data.0.outcome', 'completed')
            ->assertJsonPath('data.1.action', 'Updated profile')
            ->assertJsonPath('data.1.actor_role', 'citizen')
            ->assertJsonMissingPath('data.0.email')->assertDontSee($citizen->email);
        DB::table('activity_logs')->where('action', 'Updated profile')->update(['created_at' => '2026-12-02 16:15:00']);
        $this->getJson('/api/admin/activity-logs?role=citizen&day=2026-12-03&action=Updated%20profile')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.actor_name', 'Activity member');
        $this->getJson('/api/admin/activity-logs?role=citizen&day=2026-12-02')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseCount('activity_logs', 3);
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'Viewed workspace activity logs', 'outcome' => 'completed']);
    }

    public function test_admin_activity_captures_denied_and_throttled_actions_and_deduplicates_sensitive_reads(): void
    {
        $incomplete = User::factory()->create(['role' => 'admin']);
        $this->authenticateUser($incomplete, false);
        $this->getJson('/api/admin/accounts')->assertForbidden();
        $this->getJson('/api/admin/accounts')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->authenticateUser($admin);
        $this->getJson('/api/admin/accounts')->assertOk();
        $this->getJson('/api/admin/accounts')->assertOk();
        $this->assertSame(2, DB::table('activity_logs')->where('action', 'Viewed administrator accounts')->count());
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'Viewed administrator accounts', 'outcome' => 'completed']);

        $this->getJson('/api/admin/reports')->assertOk();
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $admin->id, 'action' => 'Viewed private report queue', 'outcome' => 'completed']);

        for ($i = 0; $i < 30; $i++) {
            $path = $i % 2 ? '/api/admin/badges' : '/api/admin/settings';
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.12.'.($i + 1)])
                ->json($i % 2 ? 'POST' : 'PUT', $path, [])->assertUnprocessable();
        }
        $this->putJson('/api/admin/settings', ['private-fixture' => 'never-log-this'])->assertTooManyRequests()->assertHeader('Retry-After');
        $this->putJson('/api/admin/settings', [])->assertTooManyRequests();
        $this->getJson('/api/admin/activity-logs?outcome=throttled')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.outcome', 'throttled')
            ->assertJsonPath('data.0.action', 'Updated municipal settings')->assertDontSee('never-log-this');
        $this->getJson('/api/admin/activity-logs?outcome=denied')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.outcome', 'denied')->assertJsonPath('data.0.action', 'Viewed administrator accounts');
        $this->getJson('/api/admin/activity-logs?outcome=invalid')->assertUnprocessable();
        $this->getJson('/api/admin/activity-logs?page=10001')->assertUnprocessable();
    }
}
