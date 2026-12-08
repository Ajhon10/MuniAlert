<?php

namespace App\Services;

use App\Models\HazardReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminReportAlerts
{
    /** Insert inside the report transaction; no uncommitted alert can escape. */
    public function submitted(HazardReport $report): void
    {
        $recipients = User::where('is_active', true)->where(fn ($query) => $query->where('role', 'admin')
            ->orWhere(fn ($officials) => $officials->where('role', 'barangay_official')->where('assigned_barangay', $report->barangay)))
            ->select('id', 'role')->cursor();
        foreach ($recipients as $recipient) {
            $message = $recipient->role === 'barangay_official'
                ? 'New incident in your barangay. Open it to plan a site visit.'
                : ($report->assistance_needed ? 'New report: immediate assistance requested. Review and contact the appropriate agency.' : 'New hazard submitted for municipal review.');
            $this->send($report, $recipient->id, 'report_submitted', $message);
        }
    }

    public function send(HazardReport $report, int $recipient, string $type, string $message): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(), 'type' => $type, 'notifiable_type' => User::class, 'notifiable_id' => $recipient,
            'data' => json_encode(['report_id' => $report->id, 'reference_number' => $report->reference_number,
                'category_id' => $report->category_id, 'assistance_needed' => (bool) $report->assistance_needed, 'message' => $message]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
