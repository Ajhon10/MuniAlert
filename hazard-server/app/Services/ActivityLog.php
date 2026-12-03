<?php

namespace App\Services;

use App\Models\HazardReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLog
{
    public function record(User $actor, string $action, ?HazardReport $report = null): void
    {
        try {
            DB::table('activity_logs')->insert([
                'actor_id' => $actor->id,
                'actor_role' => $actor->role,
                'action' => $action,
                'report_reference' => $report?->reference_number,
                'created_at' => now(),
            ]);
        } catch (Throwable $error) {
            Log::error('Unable to record workspace activity.', ['action' => $action, 'exception_type' => $error::class]);
        }
    }
}
