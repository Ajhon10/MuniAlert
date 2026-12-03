<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BasistaScopeTest extends TestCase
{
    use RefreshDatabase;

    private function payload(string $barangay): array
    {
        return ['category_id' => 'fire', 'title' => 'Synthetic fire for scope verification', 'description' => 'A fictional event used only in the isolated test database.', 'address' => 'Synthetic landmark', 'barangay' => $barangay, 'selected_latitude' => 15.865448, 'selected_longitude' => 120.400132, 'location_source' => 'manual', 'location_confirmed' => 1, 'severity' => 'high', 'photos' => [UploadedFile::fake()->image('scope.jpg', 20, 20)]];
    }

    public function test_new_reports_accept_basista_names_and_reject_another_municipality_barangay(): void
    {
        $this->seed();
        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        $this->postJson('/api/reports', $this->payload('Anambongan'))->assertCreated()->assertJsonPath('data.barangay', 'Anambongan');
        $this->postJson('/api/reports', $this->payload('San Antonio'))->assertUnprocessable()->assertJsonValidationErrors('barangay');
        $this->assertDatabaseCount('hazard_reports', 1);
    }

    public function test_ascii_and_case_variants_are_normalized_to_the_user_approved_name(): void
    {
        $this->seed();
        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        $this->postJson('/api/reports', $this->payload(' osmena sr. '))->assertCreated()->assertJsonPath('data.barangay', 'Osmeña Sr.');
    }

    public function test_report_and_nearby_endpoints_reject_pins_outside_the_reference_boundary(): void
    {
        $this->seed();
        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        // The second point is inside the map extent, but outside all barangay polygons.
        foreach ([[14.6, 120.98], [15.8392, 120.3651]] as [$latitude, $longitude]) {
            $this->postJson('/api/reports', [
                ...$this->payload('Anambongan'), 'selected_latitude' => $latitude, 'selected_longitude' => $longitude,
            ])->assertUnprocessable()->assertJsonValidationErrors('selected_latitude');
            $this->postJson('/api/reports/nearby', [
                'category' => 'fire', 'latitude' => $latitude, 'longitude' => $longitude,
            ])->assertUnprocessable()->assertJsonValidationErrors('latitude');
        }
        $this->assertDatabaseCount('hazard_reports', 0);
        // The incident pin governs coverage. A distant original GPS reading remains evidence.
        $this->postJson('/api/reports', [
            ...$this->payload('Palma'), 'location_source' => 'gps_adjusted', 'gps_latitude' => 14.6, 'gps_longitude' => 120.98, 'gps_accuracy' => 9,
        ])->assertCreated()->assertJsonPath('data.gps_latitude', 14.6)->assertJsonPath('data.location_review_required', true);
    }

    public function test_routine_details_are_excluded_unless_immediate_assistance_is_needed(): void
    {
        $this->seed();
        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        $categories = collect($this->getJson('/api/catalog')->assertOk()->json('categories'))->keyBy('id');
        $this->assertFalse($categories['streetlight']['incident_details']);
        $this->assertTrue($categories['accident']['incident_details']);

        $routine = ['category_id' => 'streetlight', 'injuries' => 'yes', 'people_affected' => 4, 'occurred_at' => now()->subHour()->toISOString()];
        $this->postJson('/api/reports', [...$this->payload('Palma'), ...$routine])->assertCreated()
            ->assertJsonPath('data.injuries', 'unknown')->assertJsonPath('data.people_affected', null)->assertJsonPath('data.occurred_at', null);
        $this->postJson('/api/reports', [...$this->payload('Palma'), ...$routine, 'assistance_needed' => true])->assertCreated()
            ->assertJsonPath('data.injuries', 'yes')->assertJsonPath('data.people_affected', 4)->assertJsonPath('data.assistance_needed', true);
    }

    public function test_scope_contains_exactly_the_thirteen_user_selected_barangays(): void
    {
        $this->assertCount(13, config('municipality.barangays'));
        $this->assertSame(['Anambongan', 'Bayoyong', 'Cabeldatan', 'Dumpay', 'Malimpec East', 'Mapolopolo', 'Nalneran', 'Navatat', 'Obong', 'Osmeña Sr.', 'Palma', 'Patacbo', 'Poblacion'], config('municipality.barangays'));
        $this->assertSame('Basista Municipal Hall', config('municipality.office'));
    }

    public function test_camera_migration_changes_only_the_generic_default_and_keeps_custom_settings(): void
    {
        $migration = require database_path('migrations/2026_11_09_000001_center_default_map_on_basista.php');
        DB::table('municipal_settings')->where('key', 'map')->update(['value' => json_encode(['latitude' => 14.5995, 'longitude' => 120.9842, 'zoom' => 13])]);
        $migration->up();
        $this->getJson('/api/settings')->assertOk()->assertJsonPath('map.latitude', 15.865448);
        $custom = ['latitude' => 15.85, 'longitude' => 120.39, 'zoom' => 16];
        DB::table('municipal_settings')->where('key', 'map')->update(['value' => json_encode($custom)]);
        $migration->up();
        $this->getJson('/api/settings')->assertOk()->assertJsonPath('map', $custom);
    }
}
