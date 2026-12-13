<?php

namespace Tests\Feature;

use App\Models\HazardReport;
use App\Models\User;
use App\Services\AccountOnboarding;
use App\Services\PhotoStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function record(User $owner, string $category = 'fire', string $status = 'submitted', bool $accepted = false, bool $published = false): HazardReport
    {
        return HazardReport::create([
            'user_id' => $owner->id, 'reference_number' => 'HZ-REVIEW-'.uniqid(), 'category_id' => $category, 'department_id' => 'mdrrmo',
            'title' => 'PRIVATE_RAW_TITLE', 'description' => 'PRIVATE_RAW_DETAILS', 'address' => 'PRIVATE_EXACT_ADDRESS', 'barangay' => 'Anambongan',
            'selected_latitude' => 15.864, 'selected_longitude' => 120.399, 'gps_latitude' => 15.8641, 'gps_longitude' => 120.3999, 'location_source' => 'gps_adjusted',
            'status' => $status, 'assistance_needed' => true, 'fact_checked_at' => $accepted ? now() : null, 'verified_at' => $accepted ? now() : null,
            'public_title' => $published ? 'Approved community update' : null, 'public_summary' => $published ? 'The municipality has confirmed this hazard. Please follow the approved advice.' : null,
            'published_at' => $published ? now() : null,
        ]);
    }

    private function verification(): array
    {
        return ['confirmed_happened' => true, 'method' => 'responder_confirmation', 'urgent_review_reason' => 'The urgent synthetic incident independently requires immediate review.', 'verification_note' => 'PRIVATE_FACT_NOTE: confirmed independently with the municipal response team.', 'verified_latitude' => 15.865, 'verified_longitude' => 120.4];
    }

    private function postData(): array
    {
        return ['public_title' => 'Verified fire response update', 'public_summary' => 'The municipal team has confirmed a fire incident. Keep access clear for responders.', 'privacy_reviewed' => true];
    }

    public function test_community_progress_is_available_after_verification_and_only_shows_explicit_public_notes(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner);
        $url = '/api/reports/'.$report->id;
        $this->getJson($url.'/progress')->assertNotFound();
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $responder = User::factory()->create(['role' => 'responder', 'mfa_secret' => 'JBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()]);
        app(AccountOnboarding::class)->accept($responder);
        $update = [
            'status' => 'under_verification', 'severity' => 'moderate', 'department_id' => 'fire',
            'note' => 'PRIVATE responder coordination note', 'assigned_responder_id' => $responder->id,
            'public_progress_note' => 'A crew is checking the access road.',
        ];
        $this->patchJson($url, $update)->assertUnprocessable()->assertJsonValidationErrors('public_progress_note');
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', $this->verification())->assertOk();
        $this->patchJson($url, [...$update, 'status' => 'assigned'])->assertOk();
        foreach (['responding', 'resolved', 'closed'] as $status) {
            $this->patchJson($url, [...$update, 'status' => $status, 'public_progress_note' => null])->assertOk();
        }

        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        $this->getJson($url)->assertForbidden();
        $this->getJson($url.'/progress')->assertOk()
            ->assertJsonPath('status', 'closed')
            ->assertJsonStructure(['milestones' => ['verified', 'assigned', 'responding', 'resolved', 'closed']])
            ->assertJsonCount(1, 'updates')
            ->assertJsonPath('updates.0.note', 'A crew is checking the access road.')
            ->assertJsonMissingPath('updates.0.actor_id')
            ->assertDontSee('PRIVATE');
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
    }

    public function test_only_a_privacy_reviewed_incident_thumbnail_can_be_shared_and_revoked(): void
    {
        Storage::fake('evidence');
        config(['hazards.photo_disk' => 'evidence']);
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner, status: 'verified', accepted: true);
        $other = $this->record($owner, status: 'verified', accepted: true);
        $bytes = app(PhotoStorage::class)->store(UploadedFile::fake()->image('PRIVATE-name.png', 600, 300));
        $accepted = ['review_verdict' => 'accepted_evidence', 'reviewed_at' => now(), 'reviewed_assessment_version' => 0];
        $photo = $report->photos()->create([...$bytes, ...$accepted, 'photo_type' => 'incident']);
        $resolution = $report->photos()->create([...$bytes, ...$accepted, 'photo_type' => 'resolution']);
        $unreviewed = $report->photos()->create([...$bytes, 'photo_type' => 'incident']);
        $foreign = $other->photos()->create([...$bytes, ...$accepted, 'photo_type' => 'incident']);
        $url = '/api/reports/'.$report->id;
        $map = $url.'/map-photo';
        $publication = '/api/admin/reports/'.$report->id.'/map-photo';
        $this->get($map)->assertNotFound();

        $this->authenticateUser($owner);
        $this->putJson($publication, ['photo_id' => $photo->id, 'privacy_reviewed' => true])->assertForbidden();
        $admin = User::factory()->verifiedReporter()->create(['role' => 'admin']);
        $this->authenticateUser($admin);
        $this->putJson($publication, ['photo_id' => $photo->id])->assertUnprocessable();
        $this->putJson($publication, ['photo_id' => $photo->id, 'privacy_reviewed' => true])->assertUnprocessable();
        $this->patchJson($url.'/map-photo-permission', ['allowed' => true])->assertForbidden();
        $this->authenticateUser($owner);
        $this->patchJson($url.'/map-photo-permission', ['allowed' => true])->assertOk()->assertJsonPath('map_photo_allowed', true);
        $this->authenticateUser($admin);
        foreach ([$resolution, $foreign, $unreviewed] as $invalid) {
            $this->putJson($publication, ['photo_id' => $invalid->id, 'privacy_reviewed' => true])
                ->assertUnprocessable()->assertJsonValidationErrors('photo_id');
        }
        $this->putJson($publication, ['photo_id' => $photo->id, 'privacy_reviewed' => true])->assertOk()->assertJsonPath('map_photo_url', $map);

        $this->authenticateUser(User::factory()->verifiedReporter()->create());
        $this->getJson('/api/reports?search='.$report->reference_number)->assertOk()->assertJsonPath('data.0.map_photo_url', $map)
            ->assertJsonMissingPath('data.0.map_photo_id')->assertJsonCount(0, 'data.0.photos');
        $this->get($url.'/photos/'.$photo->id)->assertForbidden();
        $thumb = $this->get($map)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertStringContainsString('no-store', $thumb->headers->get('Cache-Control'));
        $this->assertSame([480, 240], array_slice(getimagesizefromstring($thumb->getContent()), 0, 2));

        $this->authenticateUser($admin);
        $this->putJson($publication, ['photo_id' => null])->assertOk()->assertJsonPath('map_photo_url', null);
        $this->get($map)->assertNotFound();
        $this->putJson($publication, ['photo_id' => $photo->id, 'privacy_reviewed' => true])->assertOk();
        $this->postJson('/api/admin/reports/'.$report->id.'/photos/'.$photo->id.'/review', [
            'assessment_version' => 0, 'verdict' => 'inconclusive', 'confirmed_reviewed' => true,
        ])->assertOk();
        $this->get($map)->assertNotFound();
        $this->assertNull($report->fresh()->map_photo_id);
        $this->putJson($publication, ['photo_id' => $foreign->id, 'privacy_reviewed' => true])->assertUnprocessable();
        $this->putJson($publication, ['photo_id' => $resolution->id, 'privacy_reviewed' => true])->assertUnprocessable();
        $this->postJson('/api/admin/reports/'.$report->id.'/photos/'.$photo->id.'/review', [
            'assessment_version' => 0, 'verdict' => 'accepted_evidence', 'confirmed_reviewed' => true,
        ])->assertOk();
        $this->putJson($publication, ['photo_id' => $photo->id, 'privacy_reviewed' => true])->assertOk();
        $this->authenticateUser($owner);
        $this->patchJson($url.'/map-photo-permission', ['allowed' => false])->assertOk()->assertJsonPath('map_photo_url', null);
        $this->get($map)->assertNotFound();
    }

    public function test_lists_statistics_search_and_nearby_never_reveal_unaccepted_submissions(): void
    {
        $member = User::factory()->verifiedReporter()->create();
        $other = User::factory()->verifiedReporter()->create();
        $own = $this->record($member);
        $pending = $this->record($other);
        $legacy = $this->record($other, status: 'verified', published: true);
        $accepted = $this->record($other, status: 'verified', accepted: true);
        $accepted->forceFill(['public_title' => 'UnapprovedDraftHeadline', 'public_summary' => 'UnapprovedDraftSummary'])->save();
        foreach (['/api/reports', '/api/reports?status=submitted', '/api/reports?search=PRIVATE_RAW_TITLE'] as $url) {
            $result = $this->getJson($url)->assertOk();
            $result->assertDontSee($own->id)->assertDontSee($pending->id)->assertDontSee($legacy->id)->assertDontSee('PRIVATE_RAW_DETAILS');
        }
        $this->getJson('/api/reports')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $accepted->id)->assertJsonMissingPath('data.0.reporter');
        $this->getJson('/api/reports')->assertDontSee('UnapprovedDraft');
        $this->getJson('/api/reports?search=UnapprovedDraftHeadline')->assertJsonCount(0, 'data');
        $this->getJson('/api/stats')->assertJsonPath('total', 1)->assertJsonPath('pending', 0);
        $nearby = ['category' => 'fire', 'latitude' => 15.864, 'longitude' => 120.399];
        $this->getJson('/api/reports/nearby')->assertMethodNotAllowed();
        $this->postJson('/api/reports/nearby', $nearby)->assertUnauthorized();
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
        $this->authenticateUser(User::factory()->create());
        $this->postJson('/api/reports/nearby', $nearby)->assertForbidden();
        $this->authenticateUser($member);
        $this->postJson('/api/reports/nearby', $nearby)->assertOk()->assertExactJson([[
            'id' => $accepted->id, 'reference_number' => $accepted->reference_number, 'title' => 'Fire report',
        ]]);
        $this->getJson('/api/reports')->assertJsonCount(1, 'data')->assertDontSee($pending->id);
        $this->getJson('/api/reports/mine')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $own->id)->assertJsonPath('data.0.description', 'PRIVATE_RAW_DETAILS');
        $this->getJson('/api/reports/'.$pending->id)->assertForbidden();
        $this->postJson('/api/reports/'.$pending->id.'/confirm')->assertNotFound();
        $this->getJson('/api/admin/stats')->assertForbidden();
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $this->getJson('/api/admin/reports')->assertJsonCount(4, 'data');
        $this->getJson('/api/admin/stats')->assertJsonPath('total', 4)->assertJsonPath('pending', 2);
        $this->getJson('/api/stats')->assertJsonPath('total', 1);
    }

    public function test_acceptance_requires_admin_attestation_and_keeps_the_review_record_private(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner);
        $this->authenticateUser($owner);
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', $this->verification())->assertForbidden();
        $admin = User::factory()->verifiedReporter()->create(['role' => 'admin']);
        $this->authenticateUser($admin);
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', [...$this->verification(), 'confirmed_happened' => false])->assertUnprocessable();
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', [...$this->verification(), 'verification_note' => 'short'])->assertUnprocessable();
        $this->patchJson('/api/reports/'.$report->id, ['status' => 'verified', 'severity' => 'high', 'department_id' => 'fire', 'note' => 'Attempt to skip fact checking.', 'verified_latitude' => 15.865, 'verified_longitude' => 120.4])->assertUnprocessable();
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', $this->verification())->assertOk()->assertJsonPath('data.status', 'verified')->assertJsonPath('data.fact_check_method', 'responder_confirmation');
        $this->assertSame($admin->id, $report->fresh()->fact_checked_by);
        $this->assertSame(15.8641, $report->fresh()->gps_latitude);
        $this->assertSame(15.864, $report->fresh()->selected_latitude);
        $this->assertSame(15.865, $report->fresh()->verified_latitude);
        $this->getJson('/api/reports')->assertJsonCount(1, 'data')->assertDontSee('PRIVATE_FACT_NOTE');
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', $this->verification())->assertUnprocessable();
        $this->assertDatabaseCount('notifications', 1);
        $this->assertStringNotContainsString('PRIVATE_FACT_NOTE', json_encode(DB::table('notifications')->get()));
        $this->authenticateUser($owner);
        $this->getJson('/api/reports/'.$report->id)->assertOk()->assertJsonMissingPath('data.fact_check_note')->assertJsonMissingPath('data.fact_check_method');
        $this->getJson('/api/profile')->assertJsonPath('verified_reports', 1);
    }

    public function test_only_fact_checked_reports_can_be_explicitly_published_and_shared_without_private_fields(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner);
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $this->postJson('/api/admin/reports/'.$report->id.'/post', $this->postData())->assertUnprocessable();
        $this->get('/news/'.$report->id)->assertNotFound();
        $this->postJson('/api/admin/reports/'.$report->id.'/verify', $this->verification())->assertOk();
        $this->postJson('/api/admin/reports/'.$report->id.'/post', [...$this->postData(), 'privacy_reviewed' => false])->assertUnprocessable();
        $this->postJson('/api/admin/reports/'.$report->id.'/post', [...$this->postData(), 'public_title' => 'Verified fire <script>alert(1)</script>'])->assertOk();
        $this->getJson('/api/news')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.report.reporter')->assertJsonMissingPath('data.0.report.gps_latitude')->assertJsonCount(0, 'data.0.report.photos')->assertDontSee('PRIVATE_FACT_NOTE')->assertDontSee('PRIVATE_RAW_DETAILS');
        $this->get('/news/'.$report->id)->assertOk()->assertSee('og:title', false)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>', false)->assertDontSee('PRIVATE_RAW_TITLE')->assertDontSee('PRIVATE_EXACT_ADDRESS')->assertDontSee('PRIVATE_FACT_NOTE')->assertHeader('Cache-Control', 'no-store, private');
        $this->authenticateUser($owner);
        $this->postJson('/api/admin/reports/'.$report->id.'/post', $this->postData())->assertForbidden();
        $this->deleteJson('/api/admin/reports/'.$report->id.'/post')->assertForbidden();
    }

    public function test_admin_can_delete_post_after_the_reporter_account_is_removed(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner, status: 'verified', accepted: true, published: true);
        $owner->delete();

        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $this->getJson('/api/reports/'.$report->id)->assertOk()->assertJsonPath('data.reporter', null);
        $this->deleteJson('/api/admin/reports/'.$report->id.'/post')->assertOk()
            ->assertJsonPath('data.reporter', null)->assertJsonPath('data.published_at', null);
        $this->assertDatabaseHas('hazard_reports', ['id' => $report->id, 'news_post_deleted' => 1]);
    }

    public function test_soft_deleting_a_post_preserves_data_and_rejection_revokes_public_report_access(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $report = $this->record($owner, status: 'verified', accepted: true, published: true);
        $admin = User::factory()->verifiedReporter()->create(['role' => 'admin']);
        $this->authenticateUser($admin);
        $post = '/api/admin/reports/'.$report->id.'/post';
        $this->deleteJson($post)->assertOk()
            ->assertJsonPath('data.published_at', null)->assertJsonPath('data.public_title', null);
        $this->deleteJson($post)->assertOk();
        $this->assertDatabaseHas('hazard_reports', [
            'id' => $report->id, 'news_post_deleted' => 1, 'deleted_at' => null,
            'public_title' => $report->public_title, 'public_summary' => $report->public_summary,
            'published_at' => $report->published_at,
        ]);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'news_deleted')->where('hazard_report_id', $report->id)->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'Deleted news post', 'report_reference' => $report->reference_number]);
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
        $this->get('/news/'.$report->id)->assertNotFound();
        $this->getJson('/api/news/'.$report->id.'/comments')->assertNotFound();
        $this->getJson('/api/reports')->assertJsonCount(1, 'data')->assertJsonPath('data.0.published_at', null);
        $this->getJson('/api/reports?search='.urlencode($report->public_title))->assertJsonCount(0, 'data');
        $this->getJson('/api/reports/'.$report->id.'/progress')->assertOk()->assertJsonPath('status', 'verified');
        $this->postJson($post, $this->postData())->assertOk()->assertJsonPath('data.public_title', $this->postData()['public_title']);
        $this->assertDatabaseHas('hazard_reports', ['id' => $report->id, 'news_post_deleted' => 0]);
        $this->patchJson('/api/reports/'.$report->id, ['status' => 'rejected', 'severity' => 'high', 'department_id' => 'fire', 'note' => 'Review found this acceptance incorrect.'])->assertOk();
        $this->assertNull($report->fresh()->published_at);
        $this->getJson('/api/reports')->assertJsonCount(0, 'data');
        $this->getJson('/api/news')->assertJsonCount(0, 'data');
        $this->get('/news/'.$report->id)->assertNotFound();
        $this->postJson('/api/admin/reports/'.$report->id.'/post', $this->postData())->assertUnprocessable();
        $this->authenticateUser($owner);
        $this->getJson('/api/profile')->assertJsonPath('verified_reports', 0);
    }

    public function test_category_achievements_count_only_own_accepted_reports_once_in_each_category(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $other = User::factory()->verifiedReporter()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->record($owner, status: 'verified', accepted: true);
        }
        $this->record($owner, 'flood', 'resolved', true);
        $this->record($owner, status: 'submitted');
        $this->record($owner, status: 'verified');
        $this->record($owner, status: 'rejected', accepted: true);
        $this->record($owner, status: 'verified', accepted: true)->delete();
        $otherReport = $this->record($other, status: 'verified', accepted: true);
        $otherReport->confirmations()->create(['user_id' => $owner->id]);
        $this->authenticateUser($owner);
        $profile = $this->getJson('/api/profile?user_id='.$other->id)->assertOk()->assertJsonPath('verified_reports', 6)->assertJsonCount(10, 'hazard_achievements')->json();
        $fire = collect($profile['hazard_achievements'])->first(fn ($track) => $track['category']['id'] === 'fire');
        $flood = collect($profile['hazard_achievements'])->first(fn ($track) => $track['category']['id'] === 'flood');
        $this->assertSame(5, $fire['verified_count']);
        $this->assertSame(15, $fire['next_threshold']);
        $this->assertSame([true, true, false], array_column($fire['levels'], 'earned'));
        $this->assertSame('Firewatch Scout', $fire['levels'][0]['name']);
        $this->assertSame(1, $flood['verified_count']);
        $this->assertSame([true, false, false], array_column($flood['levels'], 'earned'));
        $this->authenticateUser($other);
        $this->getJson('/api/profile')->assertJsonPath('verified_reports', 1);
    }

    public function test_my_reports_includes_every_own_status_and_never_another_members_submission(): void
    {
        $owner = User::factory()->verifiedReporter()->create();
        $other = User::factory()->verifiedReporter()->create();
        $statuses = ['submitted', 'under_verification', ...HazardReport::ACCEPTED_STATUSES, 'rejected'];
        foreach ($statuses as $status) {
            $this->record($owner, status: $status, accepted: in_array($status, HazardReport::ACCEPTED_STATUSES, true));
        }
        $foreign = $this->record($other);
        $this->record($owner)->delete();
        $this->authenticateUser($owner);
        $items = $this->getJson('/api/reports/mine?user_id='.$other->id)->assertOk()->assertJsonCount(8, 'data')->assertDontSee($foreign->id)->json('data');
        $this->assertEqualsCanonicalizing($statuses, array_column($items, 'status'));
        foreach ($statuses as $status) {
            $this->getJson('/api/reports/mine?status='.$status)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', $status)->assertJsonPath('data.0.user_id', $owner->id);
        }
    }

    public function test_public_posts_use_reviewed_name_and_incident_time_snapshots_without_contact_or_evidence(): void
    {
        $name = '<b>Fixture Reporter</b>';
        $owner = User::factory()->verifiedReporter()->create(['name' => $name]);
        $report = $this->record($owner, status: 'verified', accepted: true);
        $report->forceFill(['occurred_at' => '2026-11-09 03:45:00'])->save();
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $post = '/api/admin/reports/'.$report->id.'/post';
        $this->postJson($post, $this->postData())->assertOk()->assertJsonPath('data.public_reporter_name', null);
        $prefs = '/api/reports/'.$report->id.'/post-preferences';
        $this->postJson($post, [...$this->postData(), 'include_reporter_name' => true, 'public_reporter_name' => 'Forged attribution'])
            ->assertOk()->assertJsonPath('data.public_reporter_name', null);
        $this->patchJson($prefs, ['show_reporter_name' => true, 'news_photos_allowed' => false])->assertForbidden();

        $this->authenticateUser($owner);
        $this->patchJson($prefs, ['show_reporter_name' => true])->assertOk()
            ->assertJsonPath('data.news_photos_allowed', false);
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $this->postJson($post, [...$this->postData(), 'include_reporter_name' => false, 'public_reporter_name' => 'Forged attribution', 'public_occurred_at' => '2000-01-01'])
            ->assertOk()->assertJsonPath('data.public_reporter_name', $name);
        $this->assertTrue($report->fresh()->public_occurred_at->equalTo($report->occurred_at));
        $owner->update(['name' => 'Changed private account name']);
        $report->forceFill(['occurred_at' => '2026-11-08 01:00:00'])->save();
        $item = $this->getJson('/api/news?report='.$report->id)->assertOk()->assertJsonPath('data.0.report.public_reporter_name', $name)
            ->assertJsonMissingPath('data.0.report.reporter')->assertJsonMissingPath('data.0.report.user_id')->assertJsonMissingPath('data.0.report.occurred_at')
            ->assertDontSee($owner->email)->assertDontSee('PRIVATE_EXACT_ADDRESS')->assertDontSee('Changed private account name')->json('data.0.report');
        $this->assertStringStartsWith('2026-11-09', $item['public_occurred_at']);
        $this->get('/news/'.$report->id)->assertOk()->assertSee('&lt;b&gt;Fixture Reporter&lt;/b&gt;', false)->assertDontSee($name, false)
            ->assertSee('Incident details')->assertSee('Priority')->assertDontSee($owner->email)->assertDontSee('PRIVATE_RAW_DETAILS');
        $this->authenticateUser($owner);
        $this->patchJson($prefs, ['show_reporter_name' => false, 'news_photos_allowed' => false])->assertOk();
        $this->getJson('/api/news?report='.$report->id)->assertJsonPath('data.0.report.public_reporter_name', null);
        $this->get('/news/'.$report->id)->assertSee('Community member (name withheld)')->assertDontSee('Fixture Reporter');
        $this->authenticateUser(User::factory()->verifiedReporter()->create(['role' => 'admin']));
        $this->deleteJson($post)->assertOk()->assertJsonPath('data.public_occurred_at', null);
        $this->assertNull($report->fresh()->public_reporter_name);
        $this->assertStringStartsWith('2026-11-09', $report->fresh()->public_occurred_at->toDateTimeString());
        $this->get('/news/'.$report->id)->assertNotFound();
    }

    public function test_news_photos_require_reporter_permission_and_current_review_and_stop_after_revocation(): void
    {
        Storage::fake('evidence');
        config(['hazards.photo_disk' => 'evidence']);
        $owner = User::factory()->verifiedReporter()->create();
        $admin = User::factory()->verifiedReporter()->create(['role' => 'admin']);
        $report = $this->record($owner, status: 'verified', accepted: true);
        $foreignReport = $this->record($owner, status: 'verified', accepted: true);
        $stored = app(PhotoStorage::class)->store(UploadedFile::fake()->image('private-image.png', 600, 300));
        $reviewed = [...$stored, 'review_verdict' => 'accepted_evidence', 'reviewed_at' => now(), 'reviewed_assessment_version' => 0, 'photo_type' => 'incident'];
        $photo = $report->photos()->create($reviewed);
        $second = $report->photos()->create($reviewed);
        $resolution = $report->photos()->create([...$reviewed, 'photo_type' => 'resolution']);
        $foreign = $foreignReport->photos()->create($reviewed);
        $post = '/api/admin/reports/'.$report->id.'/post';
        $preferences = '/api/reports/'.$report->id.'/post-preferences';
        $url = '/api/reports/'.$report->id.'/news-photo/'.$photo->id;
        $secondUrl = '/api/reports/'.$report->id.'/news-photo/'.$second->id;
        $this->get($url)->assertNotFound();
        $this->authenticateUser($admin);
        $this->postJson($post, [...$this->postData(), 'news_photo_ids' => [$photo->id]])->assertUnprocessable();
        $this->authenticateUser($owner);
        $this->patchJson($preferences, ['show_reporter_name' => false, 'news_photos_allowed' => true])->assertOk();
        $this->authenticateUser($admin);
        foreach ([$foreign->id, $resolution->id] as $id) {
            $this->postJson($post, [...$this->postData(), 'news_photo_ids' => [$id]])->assertUnprocessable();
        }
        $this->postJson($post, [...$this->postData(), 'news_photo_ids' => [$photo->id, $second->id]])->assertOk();
        $this->getJson('/api/news?report='.$report->id)->assertJsonPath('data.0.report.news_photo_urls', [$url, $secondUrl])
            ->assertJsonMissingPath('data.0.report.news_photo_ids')->assertJsonCount(0, 'data.0.report.photos');
        $this->get('/news/'.$report->id)->assertOk()->assertSee($secondUrl);
        $image = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $image->headers->get('Cache-Control'));
        $review = '/api/admin/reports/'.$report->id.'/photos/'.$photo->id.'/review';
        $this->postJson($review, ['verdict' => 'suspected_ai', 'assessment_version' => 0, 'confirmed_reviewed' => true])->assertOk();
        $this->get($url)->assertNotFound();
        $this->get($secondUrl)->assertOk();
        $this->deleteJson($post)->assertOk()->assertJsonCount(0, 'data.news_photo_urls');
        $this->assertSame([$second->id], $report->fresh()->news_photo_ids);
        $this->get($secondUrl)->assertNotFound();
        $this->postJson($post, [...$this->postData(), 'news_photo_ids' => [$second->id]])->assertOk();
        $this->get($secondUrl)->assertOk();
        $this->authenticateUser($owner);
        $this->patchJson($preferences, ['news_photos_allowed' => false])->assertOk()
            ->assertJsonPath('data.show_reporter_name', false);
        $this->get($secondUrl)->assertNotFound();
        $this->getJson('/api/news?report='.$report->id)->assertJsonCount(0, 'data.0.report.news_photo_urls');
    }
}
