<?php

namespace App\Support;

use App\Models\HazardReport;
use Illuminate\Validation\ValidationException;

final class Workflow
{
    public const NEXT = ['submitted' => ['under_verification', 'rejected'], 'under_verification' => ['verified', 'rejected'], 'verified' => ['assigned', 'rejected'], 'assigned' => ['responding'], 'responding' => ['resolved'], 'resolved' => ['closed'], 'closed' => [], 'rejected' => []];

    public static function requireFieldCheck(HazardReport $report, ?string $urgentReason): void
    {
        if ($report->field_check_result !== null || ($report->isUrgent() && filled($urgentReason))) {
            return;
        }

        throw ValidationException::withMessages(['urgent_review_reason' => $report->isUrgent()
            ? 'Explain why a municipal decision is needed before the barangay field check.'
            : 'Wait for the barangay to record its on-site findings before making a final decision.']);
    }

    public static function check(string $from, string $to): void
    {
        if ($from === $to && ! in_array($from, ['closed', 'rejected'])) {
            return;
        }
        if (! in_array($to, self::NEXT[$from] ?? [])) {
            throw ValidationException::withMessages(['status' => "Cannot change $from to $to."]);
        }
    }
}
