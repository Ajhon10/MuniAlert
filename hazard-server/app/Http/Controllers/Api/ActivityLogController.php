<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ActivityLogController extends Controller
{
    private const MAX_PAGE = 10000;

    public function index(Request $request): array
    {
        abort_unless($request->user()->role === 'admin', 403);
        $filters = $request->validate([
            'role' => 'sometimes|in:admin,citizen,barangay_official,responder',
            'action' => 'sometimes|string|max:120',
            'outcome' => ['sometimes', Rule::in(ActivityLog::OUTCOMES)],
            'day' => 'sometimes|date_format:Y-m-d',
            'page' => 'sometimes|integer|min:1|max:'.self::MAX_PAGE,
        ]);

        $logs = DB::table('activity_logs as activity')->leftJoin('users', 'activity.actor_id', '=', 'users.id')
            ->select('activity.id', 'activity.actor_role', 'activity.action', 'activity.outcome', 'activity.report_reference', 'activity.created_at', 'users.name as actor_name')
            ->orderByDesc('activity.id');
        if (isset($filters['role'])) {
            $logs->where('activity.actor_role', $filters['role']);
        }
        if (isset($filters['action'])) {
            $logs->where('activity.action', $filters['action']);
        }
        if (isset($filters['outcome'])) {
            $logs->where('activity.outcome', $filters['outcome']);
        }
        if (isset($filters['day'])) {
            $day = Carbon::parse($filters['day'], 'Asia/Manila')->startOfDay();
            $logs->where('activity.created_at', '>=', $day->copy()->utc())
                ->where('activity.created_at', '<', $day->copy()->addDay()->utc());
        }

        $page = $logs->paginate(25);
        $events = $page->getCollection()->map(function ($event) {
            $event->created_at = Carbon::parse($event->created_at, 'UTC')->toIso8601String();

            return $event;
        });

        return [
            'data' => $events,
            'actions' => DB::table('activity_logs')->distinct()->orderBy('action')->pluck('action'),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => min($page->lastPage(), self::MAX_PAGE), 'total' => $page->total()],
        ];
    }
}
