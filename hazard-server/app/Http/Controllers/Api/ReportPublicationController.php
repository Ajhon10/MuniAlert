<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HazardResource;
use App\Models\HazardReport;
use App\Services\PublicIncidentPhoto;
use App\Services\SecurityEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportPublicationController extends Controller
{
    public function store(Request $request, HazardReport $report)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['public_title' => 'required|string|min:5|max:120', 'public_summary' => 'required|string|min:15|max:1000', 'privacy_reviewed' => 'required|accepted', 'news_photo_ids' => 'sometimes|array|max:3', 'news_photo_ids.*' => 'required|uuid|distinct']);
        unset($data['privacy_reviewed']);
        $report = DB::transaction(function () use ($request, $report, $data) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($report->isCommunityVisible(), 422, 'Fact-check and accept this report before creating a news post.');
            $publishingAgain = ! $report->isPublished();
            $photoIds = array_values($data['news_photo_ids'] ?? ($publishingAgain ? [] : ($report->news_photo_ids ?? [])));
            abort_if($photoIds && ! $report->news_photos_allowed, 422, 'The reporter has not allowed incident photos in community news.');
            foreach ($photoIds as $photoId) {
                abort_unless($report->photos()->find($photoId)?->canPreviewOnMap(), 422, 'Choose reviewed incident photos from this report.');
            }

            $report->forceFill([...$data, 'news_photo_ids' => $photoIds, 'news_post_deleted' => false,
                'public_reporter_name' => $report->show_reporter_name ? $report->reporter?->name : null,
                'public_occurred_at' => $report->occurred_at,
                'published_at' => $publishingAgain ? now() : $report->published_at, 'published_by' => $request->user()->id])->save();
            $this->audit($request, $report, 'news_published');

            return $report;
        });

        return $this->resource($report);
    }

    public function destroy(Request $request, HazardReport $report)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $report = DB::transaction(function () use ($request, $report) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if ($report->isPublished()) {
                $report->forceFill(['news_post_deleted' => true])->save();
                $this->audit($request, $report, 'news_deleted');
            }

            return $report;
        });

        return $this->resource($report);
    }

    public function photo(HazardReport $report, string $photo, PublicIncidentPhoto $photos)
    {
        abort_unless($report->isPublished() && $report->news_photos_allowed && in_array($photo, $report->news_photo_ids ?? [], true), 404);

        return $photos->thumbnail($report->photos()->findOrFail($photo));
    }

    public function preferences(Request $request, HazardReport $report): array
    {
        abort_unless($request->user()->id === $report->user_id, 403);
        $data = $request->validate([
            'show_reporter_name' => 'required_without:news_photos_allowed|boolean',
            'news_photos_allowed' => 'required_without:show_reporter_name|boolean',
        ]);
        $report = DB::transaction(function () use ($request, $report, $data) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $showName = $data['show_reporter_name'] ?? $report->show_reporter_name;
            $allowPhotos = $data['news_photos_allowed'] ?? $report->news_photos_allowed;
            $name = $report->public_reporter_name;
            if (! $showName) {
                $name = null;
            } elseif (! $report->show_reporter_name && $report->isPublished()) {
                $name = $request->user()->name;
            }

            $report->forceFill([
                'show_reporter_name' => $showName,
                'news_photos_allowed' => $allowPhotos,
                'public_reporter_name' => $name,
                'news_photo_ids' => $allowPhotos ? $report->news_photo_ids : null,
            ])->save();

            return $report;
        });

        return ['data' => [
            'show_reporter_name' => $report->show_reporter_name,
            'news_photos_allowed' => $report->news_photos_allowed,
            'public_reporter_name' => $report->publicReporterName(),
            'news_photo_urls' => $report->newsPhotoUrls(),
        ]];
    }

    private function resource(HazardReport $report): HazardResource
    {
        return new HazardResource($report->load(['category', 'department', 'photos', 'history', 'reporter'])->loadCount('confirmations'));
    }

    private function audit(Request $request, HazardReport $report, string $action): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'hazard_report_id' => $report->id, 'action' => $action, 'data' => json_encode(['published' => $report->isPublished()]), 'created_at' => now(), 'updated_at' => now()]);
        app(SecurityEvents::class)->record($action, $request->user(), $request);
    }
}
