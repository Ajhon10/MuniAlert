<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HazardResource;
use App\Models\HazardReport;
use App\Models\User;
use App\Services\AdminReportAlerts;
use App\Services\ReportUpdates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncidentOperationsController extends Controller
{
    public function fieldCheck(Request $request, HazardReport $report, AdminReportAlerts $alerts): HazardResource
    {
        $official = $request->user();
        abort_unless($official->role === 'barangay_official' && $official->assigned_barangay === $report->barangay, 403);
        $data = $request->validate([
            'visited_site' => 'required|accepted',
            'result' => ['required', Rule::in(['confirmed', 'not_found', 'inconclusive'])],
            'note' => 'required|string|min:15|max:1000',
        ]);
        $report = DB::transaction(function () use ($official, $report, $data, $alerts) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->field_check_result !== null, 409, 'A barangay field check is already recorded. Reopen the report to read it.');
            abort_if(in_array($locked->status, ['closed', 'rejected'], true), 409, 'This incident is closed to new field checks.');
            $locked->update([
                'status' => $locked->status === 'submitted' ? 'under_verification' : $locked->status,
                'field_checked_by' => $official->id, 'field_checked_at' => now(),
                'field_check_result' => $data['result'], 'field_check_note' => $data['note'],
            ]);
            $locked->history()->create(['actor_id' => $official->id, 'status' => $locked->status, 'note' => 'The barangay recorded its on-site findings.']);
            foreach (User::where('role', 'admin')->where('is_active', true)->select('id')->cursor() as $admin) {
                $alerts->send($locked, $admin->id, 'field_check_recorded', 'The barangay recorded on-site findings. Open the report to review them.');
            }

            return $locked;
        });

        return $this->resource($report);
    }

    public function response(Request $request, HazardReport $report, ReportUpdates $updates): HazardResource
    {
        $responder = $request->user();
        abort_unless($report->isAssignedTo($responder), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(['responding', 'resolved'])],
            'note' => 'required|string|min:5|max:1000',
        ]);
        $report = DB::transaction(function () use ($responder, $report, $data, $updates) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->isAssignedTo($responder), 403);
            $from = $data['status'] === 'responding' ? 'assigned' : 'responding';
            abort_unless($locked->status === $from, 409, 'The response status changed. Reopen the report for the latest status.');
            $timestamp = $data['status'] === 'responding' ? 'responded_at' : 'resolved_at';
            $locked->update(['status' => $data['status'], $timestamp => $locked->$timestamp ?? now()]);
            $locked->history()->create(['actor_id' => $responder->id, 'status' => $locked->status, 'note' => $data['note']]);
            $updates->notify($locked, ucfirst($locked->status).': '.$data['note']);

            return $locked;
        });

        return $this->resource($report);
    }

    private function resource(HazardReport $report): HazardResource
    {
        return new HazardResource($report->load(['category', 'department', 'photos', 'history', 'reporter'])->loadCount('confirmations'));
    }
}
