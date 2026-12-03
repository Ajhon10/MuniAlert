<?php

namespace App\Services;

use App\Models\HazardPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportImageReviews
{
    /** Record a municipal decision while the caller holds the report and photo locks. */
    public function record(HazardPhoto $image, Request $request, string $verdict, ?string $note): void
    {
        if ($image->ai_status === 'queued') {
            // A later detector result must not replace the assessment the administrator reviewed.
            $image->forceFill(['ai_status' => 'not_assessed', 'assessment_version' => $image->assessment_version + 1]);
        }
        $image->forceFill([
            'review_verdict' => $verdict, 'review_note' => $note,
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'reviewed_assessment_version' => $image->assessment_version,
        ])->save();
        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id, 'hazard_report_id' => $image->hazard_report_id, 'action' => 'image_reviewed',
            'data' => json_encode(['photo_id' => $image->id, 'assessment_version' => $image->assessment_version, 'verdict' => $verdict]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        app(SecurityEvents::class)->record('report_image_reviewed', $request->user(), $request);
    }
}
