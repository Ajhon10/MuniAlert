<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HazardReport;
use App\Services\PublicIncidentPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportMapPhotoController extends Controller
{
    public function show(HazardReport $report, PublicIncidentPhoto $photos)
    {
        abort_unless($report->mapPhotoUrl(), 404);
        $photo = $report->photos()->findOrFail($report->map_photo_id);

        return $photos->thumbnail($photo);
    }

    public function update(Request $request, HazardReport $report): array
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate([
            'photo_id' => 'present|nullable|uuid',
            'privacy_reviewed' => $request->filled('photo_id') ? 'required|accepted' : 'sometimes|accepted',
        ]);
        $report = DB::transaction(function () use ($request, $report, $data) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->isCommunityVisible(), 422, 'Map photos are available for verified reports.');
            $photoId = $data['photo_id'];
            if ($photoId !== null) {
                abort_unless($locked->map_photo_allowed, 422, 'The reporter has not allowed a community map thumbnail.');
                $photo = $locked->photos()->find($photoId);
                if (! $photo?->canPreviewOnMap()) {
                    throw ValidationException::withMessages(['photo_id' => 'Choose an accepted incident photo from this report.']);
                }
            }
            if ($locked->map_photo_id !== $photoId) {
                $locked->forceFill(['map_photo_id' => $photoId])->save();
                DB::table('audit_logs')->insert([
                    'actor_id' => $request->user()->id, 'hazard_report_id' => $locked->id,
                    'action' => $photoId ? 'map_photo_published' : 'map_photo_removed',
                    'data' => json_encode(['photo_id' => $photoId]), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $locked;
        });

        return ['map_photo_id' => $report->map_photo_id, 'map_photo_url' => $report->mapPhotoUrl()];
    }

    public function permission(Request $request, HazardReport $report): array
    {
        abort_unless($request->user()->id === $report->user_id, 403);
        $data = $request->validate(['allowed' => 'required|boolean']);
        $allowed = (bool) $data['allowed'];
        $report = DB::transaction(function () use ($request, $report, $allowed) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status === 'rejected', 422, 'Map photo permission is unavailable for rejected reports.');
            if ($locked->map_photo_allowed !== $allowed) {
                $locked->forceFill(['map_photo_allowed' => $allowed, ...($allowed ? [] : ['map_photo_id' => null])])->save();
                DB::table('audit_logs')->insert([
                    'actor_id' => $request->user()->id, 'hazard_report_id' => $locked->id, 'action' => 'map_photo_permission_changed',
                    'data' => json_encode(['allowed' => $allowed]), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $locked;
        });

        return ['map_photo_allowed' => $report->map_photo_allowed, 'map_photo_url' => $report->mapPhotoUrl()];
    }
}
