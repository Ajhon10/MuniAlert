<?php

namespace App\Services;

use App\Models\HazardReport;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLog
{
    public const OUTCOMES = ['completed', 'denied', 'throttled'];

    public function record(User $actor, string $action, ?HazardReport $report = null, string $outcome = 'completed', bool $deduplicate = false): void
    {
        try {
            if ($deduplicate) {
                $key = 'activity-repeat:'.hash('sha256', $actor->id.'|'.$action.'|'.$outcome.'|'.$report?->id);
                if (! Cache::add($key, true, 60)) {
                    return;
                }
            }
            DB::table('activity_logs')->insert([
                'actor_id' => $actor->id,
                'actor_role' => $actor->role,
                'action' => $action,
                'outcome' => $outcome,
                'report_reference' => $report?->reference_number,
                'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            Log::error('Unable to record workspace activity.', ['action' => $action, 'exception_type' => $error::class]);
        }
    }
}
