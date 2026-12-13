<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HazardResource;
use App\Models\HazardPhoto;
use App\Models\HazardReport;
use App\Services\ReportImageReviews;
use App\Services\ReportUpdates;
use App\Services\SecurityEvents;
use App\Support\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportVerificationController extends Controller
{
    public function store(Request $request, HazardReport $report, ReportImageReviews $reviews)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'confirmed_happened' => 'required|accepted',
            'urgent_review_reason' => 'nullable|string|min:15|max:1000',
            'method' => ['required', Rule::in(['barangay_field_check', 'site_visit', 'responder_confirmation', 'official_record', 'cross_checked_evidence'])],
            'verification_note' => 'required|string|min:15|max:1000',
            'verified_latitude' => 'required|numeric|between:-90,90',
            'verified_longitude' => 'required|numeric|between:-180,180',
            'confirmed_all_images' => $request->has('image_reviews') ? 'required|accepted' : 'sometimes|accepted',
            'image_reviews' => 'sometimes|array|list|min:1|max:3',
            'image_reviews.*' => 'required|array:photo_id,assessment_version',
            'image_reviews.*.photo_id' => 'required|uuid|distinct',
            'image_reviews.*.assessment_version' => 'required|integer|min:0',
        ]);
        $report = DB::transaction(function () use ($request, $report, $data, $reviews) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_if($report->status === 'rejected', 422, 'A rejected report cannot be accepted through this action.');
            abort_unless(in_array($report->status, ['submitted', 'under_verification', ...HazardReport::ACCEPTED_STATUSES], true), 422, 'This report is not in a reviewable state.');
            abort_if($report->fact_checked_at !== null, 422, 'This incident already has a recorded fact-check.');
            $urgentReason = $data['urgent_review_reason'] ?? null;
            if (in_array($report->status, ['submitted', 'under_verification'], true)) {
                Workflow::requireFieldCheck($report, $urgentReason);
            }
            abort_if($data['method'] === 'barangay_field_check' && $report->field_check_result !== 'confirmed', 422, 'Choose another verification method unless the barangay confirmed the incident.');
            $pendingImages = $report->photos()->where('photo_type', 'incident')->where('authenticity_review_required', true)
                ->lockForUpdate()->get()->reject(fn (HazardPhoto $image) => $image->reviewed_at
                    && $image->review_verdict === 'accepted_evidence' && $image->reviewed_assessment_version === $image->assessment_version);
            if (isset($data['image_reviews'])) {
                $versions = array_column($data['image_reviews'], 'assessment_version', 'photo_id');
                abort_if($pendingImages->count() !== count($versions) || $pendingImages->contains(
                    fn (HazardPhoto $image) => ! isset($versions[$image->id]) || (int) $versions[$image->id] !== $image->assessment_version
                ), 409, 'The incident photo reviews changed. Refresh the report and review the latest assessments.');
                abort_if($pendingImages->contains(fn (HazardPhoto $image) => $image->review_verdict !== null && $image->review_verdict !== 'accepted_evidence'),
                    422, 'Resolve any suspected or inconclusive photo decisions individually before accepting this incident.');
                foreach ($pendingImages as $image) {
                    $reviews->record($image, $request, 'accepted_evidence', null);
                }
            } else {
                abort_if($pendingImages->isNotEmpty(), 422, 'Review each incident photo and accept its evidence before completing the factual verification. Contact responders first if immediate assistance is needed.');
            }
            if ($report->status === 'submitted') {
                $report->history()->create(['actor_id' => $request->user()->id, 'status' => 'under_verification', 'note' => 'Municipal review completed before acceptance.']);
            }
            $report->forceFill([
                'status' => in_array($report->status, ['submitted', 'under_verification'], true) ? 'verified' : $report->status,
                'fact_checked_at' => now(), 'fact_checked_by' => $request->user()->id,
                'fact_check_method' => $data['method'], 'fact_check_note' => $data['verification_note'],
                'urgent_review_reason' => $report->field_check_result === null ? $urgentReason : null,
                'verified_latitude' => $data['verified_latitude'], 'verified_longitude' => $data['verified_longitude'],
                'verified_at' => $report->verified_at ?? now(),
            ])->save();
            $report->history()->create(['actor_id' => $request->user()->id, 'status' => $report->status, 'note' => 'The municipality fact-checked and accepted this incident.']);
            DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'hazard_report_id' => $report->id, 'action' => 'fact_checked', 'data' => json_encode(['method' => $data['method'], 'verification_note' => $data['verification_note'], 'urgent_review_reason' => $report->urgent_review_reason]), 'created_at' => now(), 'updated_at' => now()]);
            app(SecurityEvents::class)->record('report_fact_checked', $request->user(), $request);
            app(ReportUpdates::class)->notify($report, 'The municipality verified and accepted your report.');

            return $report;
        });

        return new HazardResource($report->load(['category', 'department', 'photos', 'history', 'reporter'])->loadCount('confirmations'));
    }
}
