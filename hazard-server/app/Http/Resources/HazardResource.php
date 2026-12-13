<?php

namespace App\Http\Resources;

use App\Models\HazardPhoto;
use App\Models\HazardReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HazardReport */
class HazardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Public feeds never acquire private fields just because an admin is signed in.
        $private = $request->routeIs('reports.mine', 'reports.admin', 'reports.show', 'reports.store', 'reports.update', 'reports.verify', 'reports.publish', 'reports.delete-post', 'reports.unpublish', 'reports.operations', 'reports.field-check', 'reports.response')
            && $request->user() && $this->resource->canViewPrivate($request->user());

        $admin = $private && $request->user()->role === 'admin';
        $owner = $private && $request->user()->id === $this->user_id;
        $fieldReviewer = $private && ($admin || $request->user()->role === 'barangay_official');
        $reporter = $admin || $owner ? $this->reporter : null;

        return [
            'id' => $this->id, 'reference_number' => $this->reference_number,
            'title' => $private ? $this->title : ($this->isPublished() ? $this->public_title : $this->category->name.' report'),
            'description' => $private ? $this->description : ($this->isPublished() ? $this->public_summary : 'This hazard was verified by the municipality. A community news post has not been published.'),
            'address' => $private ? $this->address : 'Approximate area only', 'barangay' => $this->barangay, 'category' => $this->category, 'department' => $this->department,
            'selected_latitude' => $private ? $this->selected_latitude : round($this->selected_latitude, 2),
            'selected_longitude' => $private ? $this->selected_longitude : round($this->selected_longitude, 2),
            'verified_latitude' => $this->verified_latitude === null ? null : ($private ? $this->verified_latitude : round($this->verified_latitude, 2)),
            'verified_longitude' => $this->verified_longitude === null ? null : ($private ? $this->verified_longitude : round($this->verified_longitude, 2)),
            'approximate_location' => ! $private,
            'fact_checked_at' => $this->fact_checked_at, 'published_at' => $this->news_post_deleted ? null : $this->published_at,
            'public_reporter_name' => $this->publicReporterName(),
            'news_photo_urls' => $this->newsPhotoUrls(),
            'public_occurred_at' => (($private && ! $this->news_post_deleted) || $this->isPublished()) ? $this->public_occurred_at : null,
            'status' => $this->status, 'severity' => $this->severity, 'confirmations_count' => $this->confirmations_count ?? $this->confirmations()->count(),
            'map_photo_url' => $this->mapPhotoUrl(),
            'created_at' => $this->created_at, 'updated_at' => $this->updated_at, 'verified_at' => $this->verified_at, 'responded_at' => $this->responded_at, 'resolved_at' => $this->resolved_at,
            'photos' => $private ? $this->photos->map(fn ($photo) => $this->photo($photo, $request)) : [],
            $this->mergeWhen($private, fn () => [
                ...($admin || $owner ? ['user_id' => $this->user_id, 'reporter' => $reporter ? ['name' => $reporter->name, 'email' => $reporter->email] : null] : []),
                'assistance_needed' => (bool) $this->assistance_needed, 'occurred_at' => $this->occurred_at, 'injuries' => $this->injuries, 'people_affected' => $this->people_affected,
                'public_title' => $this->news_post_deleted ? null : $this->public_title,
                'public_summary' => $this->news_post_deleted ? null : $this->public_summary,
                'map_photo_allowed' => $this->map_photo_allowed,
                'show_reporter_name' => $this->show_reporter_name,
                'news_photos_allowed' => $this->news_photos_allowed,
                'news_photo_ids' => $this->news_post_deleted ? [] : ($this->news_photo_ids ?? []),
                ...($admin ? ['fact_check_method' => $this->fact_check_method, 'fact_check_note' => $this->fact_check_note, 'fact_checked_by' => $this->fact_checked_by, 'map_photo_id' => $this->map_photo_id, 'assigned_responder_id' => $this->assigned_responder_id, 'urgent_review_reason' => $this->urgent_review_reason, 'urgent_review_available' => $this->resource->isUrgent() && $this->field_check_result === null, 'response_version' => $this->history->max('id') ?? 0] : []),
                ...($fieldReviewer ? ['field_check' => $this->field_check_result ? ['result' => $this->field_check_result, 'note' => $this->field_check_note, 'at' => $this->field_checked_at] : null] : []),
                ...($owner ? ['barangay_checked_at' => $this->field_checked_at] : []),
                ...($admin || $owner ? ['gps_latitude' => $this->gps_latitude, 'gps_longitude' => $this->gps_longitude, 'gps_accuracy' => $this->gps_accuracy,
                    'location_source' => $this->location_source, 'location_difference_meters' => $this->location_difference_meters,
                    'location_review_required' => $this->location_difference_meters > config('hazards.location_review_meters') || ($this->gps_accuracy !== null && $this->gps_accuracy > 100),
                    'history' => $this->history->map(fn ($history) => ['id' => $history->id, 'status' => $history->status, 'note' => $history->note, 'public_note' => $history->public_note, 'created_at' => $history->created_at])] : []),
                'assigned_responder' => $this->assigned_responder,
            ]),
        ];
    }

    private function photo(HazardPhoto $photo, Request $request): array
    {
        return ['id' => $photo->id, 'url' => '/api/reports/'.$this->id.'/photos/'.$photo->id, 'photo_type' => $photo->photo_type,
            ...($request->user()->role === 'admin' ? ['map_preview_eligible' => $photo->canPreviewOnMap(), 'authenticity' => [
                'required' => (bool) $photo->authenticity_review_required, 'status' => $photo->ai_status,
                'probability' => $photo->ai_probability, 'model' => $photo->ai_model, 'version' => $photo->assessment_version,
                'review' => $photo->reviewed_at ? ['verdict' => $photo->review_verdict, 'note' => $photo->review_note, 'at' => $photo->reviewed_at, 'version' => $photo->reviewed_assessment_version] : null,
            ]] : []),
        ];
    }
}
