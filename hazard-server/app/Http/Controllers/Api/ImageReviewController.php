<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HazardReport;
use App\Services\ReportImageReviews;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ImageReviewController extends Controller
{
    public function store(Request $request, HazardReport $report, string $photo, ReportImageReviews $reviews): array
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'assessment_version' => 'required|integer|min:0',
            'verdict' => ['required', Rule::in(['accepted_evidence', 'suspected_ai', 'inconclusive'])],
            'review_note' => 'nullable|string|max:1000', 'confirmed_reviewed' => 'required|accepted',
        ]);
        DB::transaction(function () use ($request, $report, $photo, $data, $reviews) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $image = $locked->photos()->whereKey($photo)->lockForUpdate()->firstOrFail();
            abort_if($image->assessment_version !== $data['assessment_version'], 409, 'The assessment changed. Refresh and review the latest result.');
            $reviews->record($image, $request, $data['verdict'], $data['review_note'] ?? null);
            if (! $image->canPreviewOnMap()) {
                $photoIds = $locked->news_photo_ids ?? [];
                if (in_array($image->id, $photoIds, true)) {
                    $locked->news_photo_ids = array_values(array_diff($photoIds, [$image->id]));
                }
                if ($locked->map_photo_id === $image->id) {
                    $locked->map_photo_id = null;
                }
                if ($locked->isDirty()) {
                    $locked->save();
                }
            }
        });

        return ['reviewed' => true];
    }
}
