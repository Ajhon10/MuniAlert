<?php

namespace Tests\Feature;

use App\Models\HazardReport;
use App\Models\User;
use App\Services\AccountOnboarding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IncidentOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('evidence');
        config(['hazards.photo_disk' => 'evidence']);
    }

    private function staff(string $role, ?string $barangay = null): User
    {
        $user = User::factory()->create(['role' => $role, 'assigned_barangay' => $barangay,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()]);
        app(AccountOnboarding::class)->accept($user);

        return $user;
    }

    private function verify(string $method = 'barangay_field_check'): array
    {
        return ['confirmed_happened' => true, 'method' => $method,
            'verification_note' => 'Reviewed independent supporting information for the incident.',
            'verified_latitude' => 15.864, 'verified_longitude' => 120.399];
    }

    public function test_scoped_field_check_and_verified_assignment_preserve_the_four_role_boundaries(): void
    {
        $citizen = User::factory()->verifiedReporter()->create();
        $local = $this->staff('barangay_official', 'Anambongan');
        $other = $this->staff('barangay_official', 'Bayoyong');
        $admin = $this->staff('admin');
        $responder = $this->staff('responder');
        $replacement = $this->staff('responder');
        $this->authenticateUser($citizen);
        $id = $this->postJson('/api/reports', [
            'category_id' => 'fire', 'title' => 'Synthetic field workflow', 'description' => 'A synthetic incident for branch verification.',
            'address' => 'Synthetic landmark', 'barangay' => 'Anambongan', 'severity' => 'high',
            'selected_latitude' => 15.864, 'selected_longitude' => 120.399, 'location_source' => 'manual',
            'location_confirmed' => true, 'photos' => [UploadedFile::fake()->image('test.png', 30, 30)],
        ])->assertCreated()->json('data.id');
        $report = HazardReport::findOrFail($id);
        $photo = $report->photos()->firstOrFail();
        $verify = "/api/admin/reports/$id/verify";
        $check = "/api/operations/reports/$id/field-check";
        $response = "/api/operations/reports/$id/response";
        $visit = ['result' => 'confirmed', 'note' => 'Field officer confirmed the incident at the site.', 'visited_site' => true];
        $update = ['status' => 'assigned', 'severity' => 'high', 'department_id' => 'fire',
            'note' => 'A municipal response team has been assigned.', 'assigned_responder_id' => $responder->id];

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id, 'type' => 'report_submitted']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $local->id, 'type' => 'report_submitted']);
        $this->getJson('/api/operations/reports')->assertForbidden();

        $this->authenticateUser($other);
        $this->getJson('/api/operations/reports')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/reports/$id/photos/{$photo->id}")->assertForbidden();
        $this->postJson($check, $visit)->assertForbidden();

        $this->authenticateUser($responder);
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(0);
        $this->getJson("/api/reports/$id")->assertForbidden();
        $this->postJson($response, ['status' => 'responding', 'note' => 'Heading to the site.'])->assertForbidden();

        $this->authenticateUser($admin);
        $this->postJson($verify, [...$this->verify('official_record'), 'urgent_review_reason' => 'This non-urgent report cannot use the urgent bypass.'])->assertUnprocessable();
        $this->patchJson("/api/reports/$id", [...$update, 'status' => 'rejected'])->assertUnprocessable();

        $this->authenticateUser($local);
        $this->getJson('/api/operations/reports')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $id)->assertJsonMissingPath('data.0.reporter')->assertJsonMissingPath('data.0.gps_latitude');
        $this->getJson("/api/reports/$id/photos/{$photo->id}")->assertOk();
        $this->postJson($verify, $this->verify())->assertForbidden();
        $this->postJson($check, [...$visit, 'visited_site' => false])->assertUnprocessable();
        $this->postJson($check, $visit)->assertOk()->assertJsonPath('data.status', 'under_verification')->assertJsonPath('data.field_check.result', 'confirmed');
        $this->postJson($check, $visit)->assertConflict();
        $this->getJson('/api/reports')->assertJsonCount(0, 'data');

        $this->authenticateUser($admin);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $admin->id, 'type' => 'field_check_recorded']);
        $this->postJson("/api/admin/reports/$id/photos/{$photo->id}/review", [
            'assessment_version' => 0, 'verdict' => 'accepted_evidence', 'confirmed_reviewed' => true,
        ])->assertOk();
        $this->postJson($verify, $this->verify())->assertOk()->assertJsonPath('data.status', 'verified');
        $this->patchJson("/api/reports/$id", [...$update, 'assigned_responder_id' => $local->id])->assertUnprocessable();
        $this->patchJson("/api/reports/$id", $update)->assertOk()->assertJsonPath('data.assigned_responder_id', $responder->id);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $responder->id, 'type' => 'response_assigned']);

        $this->authenticateUser($responder);
        $this->getJson('/api/operations/reports')->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonMissingPath('data.0.field_check');
        $this->postJson($response, ['status' => 'resolved', 'note' => 'Premature resolution.'])->assertConflict();
        $this->postJson($response, ['status' => 'responding', 'note' => 'Heading to the site.'])->assertOk()->assertJsonPath('data.status', 'responding');
        $this->patchJson("/api/reports/$id", [...$update, 'status' => 'resolved'])->assertForbidden();

        $this->authenticateUser($admin);
        $reassign = [...$update, 'status' => 'responding', 'assigned_responder_id' => $replacement->id];
        $this->patchJson("/api/reports/$id", [...$reassign, 'response_version' => 0])->assertConflict();
        $this->patchJson("/api/reports/$id", $reassign)->assertOk();

        $this->authenticateUser($responder);
        $this->getJson("/api/reports/$id")->assertForbidden();
        $this->getJson("/api/reports/$id/photos/{$photo->id}")->assertForbidden();

        $this->authenticateUser($replacement);
        $this->postJson($response, ['status' => 'resolved', 'note' => 'The response team secured the site.'])->assertOk()->assertJsonPath('data.status', 'resolved');
        $this->postJson($response, ['status' => 'closed', 'note' => 'Closing the incident.'])->assertUnprocessable();
        $this->assertNotNull($report->fresh()->resolved_at);

        $this->authenticateUser($citizen);
        $this->getJson("/api/reports/$id")->assertOk()->assertJsonMissingPath('data.field_check')->assertJsonPath('data.status', 'resolved');
        $this->getJson('/api/reports')->assertJsonMissingPath('data.0.assigned_responder_id')->assertJsonMissingPath('data.0.field_check');
    }

    public function test_urgent_review_records_a_reason_and_can_precede_the_barangay_check(): void
    {
        $owner = User::factory()->create();
        $urgent = HazardReport::create(['user_id' => $owner->id, 'reference_number' => 'URGENT-WORKFLOW', 'title' => 'Urgent fixture',
            'description' => 'Synthetic emergency report', 'address' => 'Synthetic landmark', 'barangay' => 'Anambongan',
            'category_id' => 'fire', 'department_id' => 'fire', 'selected_latitude' => 15.864, 'selected_longitude' => 120.399,
            'location_source' => 'manual', 'assistance_needed' => true]);
        $this->authenticateUser($this->staff('admin'));
        $url = "/api/admin/reports/{$urgent->id}/verify";
        $this->postJson($url, $this->verify('official_record'))->assertUnprocessable()->assertJsonValidationErrors('urgent_review_reason');
        $reason = 'Immediate help was requested and the duty desk independently confirmed the emergency.';
        $this->postJson($url, [...$this->verify('official_record'), 'urgent_review_reason' => $reason])->assertOk()
            ->assertJsonPath('data.urgent_review_reason', $reason)->assertJsonPath('data.field_check', null);
        $this->getJson('/api/reports')->assertJsonMissingPath('data.0.urgent_review_reason');

        $this->authenticateUser($this->staff('barangay_official', 'Anambongan'));
        $this->postJson("/api/operations/reports/{$urgent->id}/field-check", ['visited_site' => true, 'result' => 'inconclusive',
            'note' => 'The hazard had cleared by the time of the field inspection.'])
            ->assertOk()->assertJsonPath('data.status', 'verified');
        $this->assertSame($reason, $urgent->fresh()->urgent_review_reason);
    }

    public function test_staff_provisioning_requires_valid_jurisdiction_and_policy_acceptance(): void
    {
        $admin = $this->staff('admin');
        $this->authenticateUser($admin);
        $payload = ['name' => 'Synthetic Official', 'email' => 'incident-official@example.test',
            'password' => 'synthetic-initial-staff-password', 'role' => 'barangay_official'];
        $this->postJson('/api/admin/accounts', $payload)->assertUnprocessable()->assertJsonValidationErrors('assigned_barangay');
        $this->postJson('/api/admin/accounts', [...$payload, 'assigned_barangay' => 'Anambongan'])->assertCreated();
        $official = User::where('email', $payload['email'])->firstOrFail();
        $this->assertTrue($official->requiresAdministratorMfa());

        $this->authenticateUser($official);
        $this->getJson('/api/operations/reports')->assertUnauthorized();
        $official->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()])->save();
        $this->authenticateUser($official);
        $this->getJson('/api/operations/reports')->assertForbidden()->assertJsonPath('account_verification_required', true);
        app(AccountOnboarding::class)->accept($official);
        $this->getJson('/api/operations/reports')->assertOk();
        $this->postJson('/api/admin/accounts', $payload)->assertForbidden();
    }
}
