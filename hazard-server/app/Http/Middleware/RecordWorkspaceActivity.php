<?php

namespace App\Http\Middleware;

use App\Models\HazardReport;
use App\Services\ActivityLog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordWorkspaceActivity
{
    private const ACTIONS = [
        'POST auth/logout' => 'Signed out',
        'POST account/policies' => 'Accepted account policies',
        'POST account/identity' => 'Submitted identity verification',
        'DELETE account/identity' => 'Withdrew identity verification',
        'POST admin/accounts' => 'Created administrator account',
        'POST admin/accounts/{administrator}/enrollment' => 'Renewed administrator enrollment',
        'DELETE admin/accounts/{administrator}' => 'Removed administrator account',
        'GET admin/identities/{identity}/image' => 'Viewed private identity image',
        'POST admin/identities/{identity}/review' => 'Reviewed identity verification',
        'POST security/verify-email' => 'Requested email verification',
        'POST security/reauthenticate' => 'Confirmed account identity',
        'POST security/recovery-codes' => 'Generated recovery codes',
        'PUT preferences/reading' => 'Updated reading preferences',
        'PUT preferences/email' => 'Updated email preferences',
        'PATCH profile' => 'Updated profile',
        'PUT admin/settings' => 'Updated municipal settings',
        'POST admin/departments' => 'Created response office',
        'PATCH admin/departments/{department}' => 'Updated response office',
        'PATCH admin/categories/{category}/routing' => 'Updated hazard routing',
        'POST admin/dashboard-background' => 'Changed dashboard background',
        'DELETE admin/dashboard-background' => 'Removed dashboard background',
        'POST admin/badges' => 'Created achievement badge',
        'PATCH admin/badges/{badge}' => 'Updated achievement badge',
        'DELETE admin/badges/{badge}' => 'Deleted achievement badge',
        'GET admin/analytics/export/{format}' => 'Exported incident summary',
        'POST admin/reports/{report}/verify' => 'Verified hazard report',
        'PUT admin/reports/{report}/map-photo' => 'Updated public map photo',
        'POST admin/reports/{report}/photos/{photo}/review' => 'Reviewed hazard photo',
        'POST admin/reports/{report}/post' => 'Published or updated news post',
        'DELETE admin/reports/{report}/post' => 'Deleted news post',
        'POST reports' => 'Submitted hazard report',
        'POST reports/nearby' => 'Checked for nearby reports',
        'POST operations/reports/{report}/field-check' => 'Recorded barangay field check',
        'POST operations/reports/{report}/response' => 'Recorded responder progress',
        'GET reports/{report}' => 'Viewed private hazard report',
        'PATCH reports/{report}' => 'Updated municipal response',
        'PATCH reports/{report}/map-photo-permission' => 'Updated map photo permission',
        'PATCH reports/{report}/post-preferences' => 'Updated news sharing preferences',
        'GET reports/{report}/photos/{photo}' => 'Viewed private hazard photo',
        'POST reports/{report}/resolution-photos' => 'Uploaded resolution photos',
        'POST reports/{report}/confirm' => 'Confirmed community hazard',
        'DELETE reports/{report}' => 'Deleted unverified hazard report',
        'POST news/{report}/comments' => 'Commented on community news',
        'DELETE news/{report}/comments/{comment}' => 'Deleted news comment',
        'POST news/{report}/reactions' => 'Reacted to community news',
        'PATCH notifications/read' => 'Marked notifications as read',
        'PATCH notifications/{notification}/read' => 'Marked a notification as read',
        'POST devices' => 'Registered notification device',
        'DELETE devices' => 'Removed notification device',
    ];

    private const ADMIN_READS = [
        'GET admin/activity-logs' => 'Viewed workspace activity logs',
        'GET admin/accounts' => 'Viewed administrator accounts',
        'GET admin/identities' => 'Viewed identity review queue',
        'GET admin/reports' => 'Viewed private report queue',
        'GET admin/analytics' => 'Viewed incident analytics',
        'GET admin/analytics/export/{format}' => 'Exported incident summary',
        'GET reports/{report}' => 'Viewed private hazard report',
        'GET admin/responders' => 'Viewed responder directory',
        'GET operations/reports' => 'Viewed scoped incident queue',
    ];

    private const REPORT_DETAIL = 'GET reports/{report}';

    public function __construct(private readonly ActivityLog $activity) {}

    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        $route = substr($request->route()->uri(), 4);
        $signature = $request->method().' '.$route;
        $sampledRead = isset(self::ADMIN_READS[$signature]);
        $action = self::ACTIONS[$signature] ?? self::ADMIN_READS[$signature] ?? null;
        if (! $action && ! $request->isMethodSafe()) {
            $action = 'Updated workspace via '.$route;
        }

        $response = $next($request);
        if (! $actor || ! $action) {
            return $response;
        }

        $outcome = $response->isSuccessful() ? 'completed' : match ($response->getStatusCode()) {
            403 => 'denied',
            429 => 'throttled',
            default => null,
        };
        if ($outcome === null || (($sampledRead || $outcome !== 'completed') && $actor->role !== 'admin')) {
            return $response;
        }

        $report = $request->route('report');
        if (! $report && $response instanceof JsonResponse) {
            $report = $response->getOriginalContent();
        }
        $this->activity->record(
            $actor, $action, $report instanceof HazardReport ? $report : null,
            $outcome, deduplicate: $sampledRead || $signature === self::REPORT_DETAIL || $outcome !== 'completed',
        );

        return $response;
    }
}
