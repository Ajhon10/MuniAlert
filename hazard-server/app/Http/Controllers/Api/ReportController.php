<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Resources\HazardResource;
use App\Jobs\ScreenReportImage;
use App\Models\Category;
use App\Models\Department;
use App\Models\HazardReport;
use App\Models\User;
use App\Services\AccountOnboarding;
use App\Services\AdminReportAlerts;
use App\Services\PhotoStorage;
use App\Services\ReportUpdates;
use App\Services\SecurityEvents;
use App\Support\Location;
use App\Support\Workflow;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function catalog()
    {
        $departments = Department::where('is_active', true)->get();

        $categories = Category::whereIn('department_id', $departments->pluck('id'))->get()
            ->map(fn (Category $category) => [...$category->toArray(), 'incident_details' => in_array($category->id, config('hazards.incident_detail_categories'), true)]);

        return ['categories' => $categories, 'departments' => $departments];
    }

    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(array_keys(Workflow::NEXT))], 'category' => 'bail|nullable|string|max:40|exists:categories,id', 'search' => 'nullable|string|max:120', 'page' => 'nullable|integer|min:1']);
        $private = $request->routeIs('reports.mine', 'reports.admin', 'reports.operations');
        $query = HazardReport::with($private ? ['category', 'department', 'photos', 'history', 'reporter'] : ['category', 'department'])->withCount('confirmations');
        if ($request->routeIs('reports.mine')) {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->routeIs('reports.admin')) {
            abort_unless($request->user()->role === 'admin', 403);
        } elseif ($request->routeIs('reports.operations')) {
            $query->forOperations($request->user());
        } else {
            $query->communityVisible();
        }
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['category'])) {
            $query->where('category_id', $data['category']);
        }
        if (! empty($data['search'])) {
            $query->where(function ($q) use ($data, $private) {
                $pattern = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $data['search']).'%';
                if ($private) {
                    foreach (['title', 'reference_number', 'barangay', 'address'] as $field) {
                        $q->orWhere($field, 'like', $pattern);
                    }
                } else {
                    $q->where('reference_number', 'like', $pattern)->orWhere('barangay', 'like', $pattern)
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $pattern))
                        ->orWhere(fn ($published) => $published->published()->where('public_title', 'like', $pattern));
                }
            });
        }

        return HazardResource::collection($query->when($request->routeIs('reports.admin', 'reports.operations'),
            fn ($queue) => $queue->orderByRaw("CASE WHEN status IN ('resolved', 'closed', 'rejected') THEN 1 ELSE 0 END")
                ->orderByDesc('assistance_needed')->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'high' THEN 1 ELSE 2 END"))
            ->latest()->paginate(100));
    }

    public function stats(Request $request)
    {
        $query = HazardReport::query();
        if ($request->routeIs('reports.admin.stats')) {
            abort_unless($request->user()->role === 'admin', 403);
        } elseif ($request->routeIs('reports.operations.stats')) {
            $query->forOperations($request->user());
        } else {
            $query->communityVisible();
        }
        $counts = $query->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['total' => $counts->sum() - ($counts['rejected'] ?? 0), 'active' => collect(['submitted', 'under_verification', 'verified', 'assigned', 'responding'])->sum(fn ($s) => $counts[$s] ?? 0), 'pending' => ($counts['submitted'] ?? 0) + ($counts['under_verification'] ?? 0), 'responding' => $counts['responding'] ?? 0, 'resolved' => ($counts['resolved'] ?? 0) + ($counts['closed'] ?? 0)];
    }

    public function nearby(Request $request)
    {
        $d = $request->validate(['category' => 'required|exists:categories,id', 'latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180']);
        if (! Location::inServiceArea((float) $d['latitude'], (float) $d['longitude'])) {
            throw ValidationException::withMessages(['latitude' => Location::OUTSIDE_SERVICE_AREA]);
        }
        $matches = [];
        // The indexed category/time filter and latitude band keep candidate sets small on MySQL.
        $candidates = HazardReport::communityVisible()->where('category_id', $d['category'])->whereNotIn('status', ['resolved', 'closed', 'rejected'])->where('created_at', '>=', now()->subHours(6))->whereRaw('COALESCE(verified_latitude, selected_latitude) BETWEEN (? + 0.0) AND (? + 0.0)', [$d['latitude'] - 0.001, $d['latitude'] + 0.001])->cursor();
        foreach ($candidates as $r) {
            $distance = Location::distance($d['latitude'], $d['longitude'], $r->verified_latitude ?? $r->selected_latitude, $r->verified_longitude ?? $r->selected_longitude);
            if ($distance <= 100) {
                $matches[] = ['id' => $r->id, 'reference_number' => $r->reference_number, 'title' => $r->isPublished() ? $r->public_title : $r->category->name.' report', 'distance' => $distance];
            }
        }
        usort($matches, fn ($a, $b) => $a['distance'] <=> $b['distance']);

        return array_map(fn ($match) => Arr::except($match, ['distance']), array_slice($matches, 0, 5));
    }

    public function store(StoreReportRequest $request, PhotoStorage $storage)
    {
        abort_unless($request->user()->role === 'citizen', 403);
        $data = $request->safe()->except(['photos', 'location_confirmed']);
        if (! empty($data['occurred_at'])) {
            $data['occurred_at'] = CarbonImmutable::parse($data['occurred_at'])->utc();
        }
        $photos = [];
        try {
            foreach ($request->file('photos') as $file) {
                $photos[] = $storage->store($file);
            }
            $report = DB::transaction(function () use ($request, $data, $photos) {
                $reporter = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                app(AccountOnboarding::class)->requireReporter($reporter);
                $data['user_id'] = $request->user()->id;
                $data['department_id'] = Category::findOrFail($data['category_id'])->department_id;
                $data['reference_number'] = 'HZ-'.now()->year.'-'.strtoupper(Str::random(8));
                $data['location_difference_meters'] = isset($data['gps_latitude']) ? Location::distance($data['gps_latitude'], $data['gps_longitude'], $data['selected_latitude'], $data['selected_longitude']) : null;
                $report = HazardReport::create($data);
                $images = $report->photos()->createMany($photos);
                foreach ($images as $image) {
                    if ($image->ai_status === 'queued') {
                        ScreenReportImage::dispatch($image->id)->onConnection('image-screening')->onQueue('image-screening')->beforeCommit();
                    }
                }
                $report->history()->create(['actor_id' => $request->user()->id, 'status' => 'submitted', 'note' => 'Report sent to the barangay and municipal review queues.']);
                $this->audit($report, $request, 'created', ['category_id' => $report->category_id]);
                app(AdminReportAlerts::class)->submitted($report);

                return $report;
            });
        } catch (\Throwable $error) {
            foreach ($photos as $photo) {
                try {
                    Storage::disk($photo['disk'])->delete($photo['path']);
                } catch (\Throwable) {
                }
            } throw $error;
        }

        return (new HazardResource($report->load(['category', 'department', 'photos'])->loadCount('confirmations')))->response()->setStatusCode(201);
    }

    public function show(Request $request, HazardReport $report)
    {
        abort_unless($report->canViewPrivate($request->user()), 403, 'You do not have access to this private report.');

        return new HazardResource($report->load(['category', 'department', 'photos', 'history', 'reporter'])->loadCount('confirmations'));
    }

    public function update(Request $request, HazardReport $report)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Workflow::NEXT))], 'severity' => ['required', Rule::in(['low', 'moderate', 'high', 'critical'])], 'department_id' => 'required|exists:departments,id', 'assigned_responder' => 'nullable|string|min:2|max:100', 'assigned_responder_id' => 'nullable|integer|min:1', 'urgent_review_reason' => 'nullable|string|min:15|max:1000', 'note' => 'required|string|min:5|max:1000', 'response_version' => 'sometimes|integer|min:0', 'public_progress_note' => 'nullable|string|max:500', 'verified_latitude' => 'nullable|required_with:verified_longitude|required_if:status,verified|numeric|between:-90,90', 'verified_longitude' => 'nullable|required_with:verified_latitude|required_if:status,verified|numeric|between:-180,180']);
        $request->validate(['public_title' => 'prohibited', 'public_summary' => 'prohibited', 'public_reporter_name' => 'prohibited', 'public_occurred_at' => 'prohibited']);
        $report = DB::transaction(function () use ($request, $report, $data) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            if (isset($data['response_version'])) {
                $current = (int) $report->history()->reorder()->latest('id')->value('id');
                abort_if($current !== (int) $data['response_version'], 409, 'Another administrator updated this report. Load the latest response before saving.');
            }
            unset($data['response_version']);
            Workflow::check($report->status, $data['status']);
            if (in_array($data['status'], HazardReport::ACCEPTED_STATUSES, true) && ! $report->fact_checked_at) {
                throw ValidationException::withMessages(['status' => 'Use Fact-check incident to verify and accept this report first.']);
            }
            $urgentReason = $data['urgent_review_reason'] ?? null;
            unset($data['urgent_review_reason']);
            if ($data['status'] === 'rejected' && ! $report->fact_checked_at) {
                Workflow::requireFieldCheck($report, $urgentReason);
                $data['urgent_review_reason'] = $report->field_check_result === null ? $urgentReason : null;
            }
            $previousResponder = $report->assigned_responder_id;
            if (isset($data['assigned_responder_id']) && in_array($data['status'], ['assigned', 'responding'], true)) {
                $responder = User::whereKey($data['assigned_responder_id'])->where('role', 'responder')->where('is_active', true)->lockForUpdate()->first();
                if (! $responder || ! $responder->mfa_enabled || ! app(AccountOnboarding::class)->state($responder)['account_ready']) {
                    throw ValidationException::withMessages(['assigned_responder_id' => 'Choose an active emergency responder who has completed MFA and accepted the current policies.']);
                }
                $data['assigned_responder'] = $responder->name;
            } else {
                unset($data['assigned_responder_id']);
                if ($previousResponder !== null) {
                    unset($data['assigned_responder']);
                }
            }
            $publicNote = $data['public_progress_note'] ?? null;
            if ($publicNote !== null && ! in_array($data['status'], HazardReport::ACCEPTED_STATUSES, true)) {
                throw ValidationException::withMessages(['public_progress_note' => 'Community updates are available for verified reports.']);
            }
            if ($data['status'] === 'rejected') {
                $data['map_photo_id'] = null;
                if (! $report->news_post_deleted) {
                    $data['public_title'] = null;
                    $data['public_summary'] = null;
                    $data['published_at'] = null;
                    $data['published_by'] = null;
                    $data['public_reporter_name'] = null;
                    $data['public_occurred_at'] = null;
                    $data['news_photo_ids'] = null;
                }
            }
            if ($data['status'] === 'assigned' && $report->status === 'verified' && ! isset($data['assigned_responder_id'])) {
                throw ValidationException::withMessages(['assigned_responder_id' => 'Choose an emergency responder account to send this incident to.']);
            }
            $note = $data['note'];
            unset($data['note'], $data['public_progress_note']);
            $from = $report->status;
            foreach (['verified' => 'verified_at', 'responding' => 'responded_at', 'resolved' => 'resolved_at'] as $status => $field) {
                if ($data['status'] === $status && ! $report->$field) {
                    $data[$field] = now();
                }
            }
            $report->update($data);
            $report->history()->create(['actor_id' => $request->user()->id, 'status' => $report->status, 'note' => $note, 'public_note' => $publicNote]);
            $this->audit($report, $request, 'updated', ['from' => $from, ...$data, 'note' => $note, 'urgent_review_reason' => $urgentReason]);
            if (isset($responder) && $previousResponder !== $report->assigned_responder_id) {
                app(AdminReportAlerts::class)->send($report, $responder->id, 'response_assigned', 'A verified incident has been assigned to you. Open it to see directions and record your response.');
            }
            app(SecurityEvents::class)->record('municipal_response_changed', $request->user(), $request);
            app(ReportUpdates::class)->notify($report, ucfirst(str_replace('_', ' ', $report->status)).': '.$note);

            return $report;
        });

        return new HazardResource($report->load(['category', 'department', 'photos', 'history'])->loadCount('confirmations'));
    }

    public function progress(HazardReport $report)
    {
        abort_unless($report->isCommunityVisible(), 404);
        // Return one entry per milestone and only the explicitly shared notes.
        $stages = $report->history()->reorder()->whereIn('status', HazardReport::ACCEPTED_STATUSES)
            ->select('status')->selectRaw('MIN(created_at) AS reached_at')->groupBy('status')->pluck('reached_at', 'status');
        $updates = $report->history()->reorder()->latest('id')->whereIn('status', HazardReport::ACCEPTED_STATUSES)
            ->whereNotNull('public_note')->limit(25)->get(['id', 'status', 'public_note', 'created_at'])
            ->map(fn ($item) => ['id' => $item->id, 'status' => $item->status, 'note' => $item->public_note, 'created_at' => $item->created_at]);

        return response()->json([
            'status' => $report->status,
            'milestones' => $stages->map(fn ($date) => CarbonImmutable::parse($date)->toISOString())->merge([
                'verified' => CarbonImmutable::parse($report->fact_checked_at)->toISOString(),
                ...($report->responded_at ? ['responding' => CarbonImmutable::parse($report->responded_at)->toISOString()] : []),
                ...($report->resolved_at ? ['resolved' => CarbonImmutable::parse($report->resolved_at)->toISOString()] : []),
            ]),
            'updates' => $updates,
        ])->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, HazardReport $report)
    {
        return DB::transaction(function () use ($request, $report) {
            $reporter = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            app(AccountOnboarding::class)->requireReporter($reporter);
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless($report->isCommunityVisible(), 404);
            abort_if(in_array($report->status, ['resolved', 'closed', 'rejected']), 422, 'This report is no longer active.');
            abort_if($request->user()->id === $report->user_id, 422, 'You already reported this hazard.');
            $report->confirmations()->firstOrCreate(['user_id' => $request->user()->id]);

            return ['confirmed' => true];
        });
    }

    public function destroy(Request $request, HazardReport $report)
    {
        abort_unless($request->user()->id === $report->user_id, 403, 'Only your own unverified report can be deleted.');
        DB::transaction(function () use ($request, $report) {
            $report = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($report->status, ['submitted', 'under_verification'], true), 403, 'Only your own unverified report can be deleted.');
            $report->delete();
            $this->audit($report, $request, 'deleted', ['status' => $report->status]);
        });

        return response()->noContent();
    }

    private function audit(HazardReport $report, Request $request, string $action, array $data): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'hazard_report_id' => $report->id, 'action' => $action, 'data' => json_encode($data), 'created_at' => now(), 'updated_at' => now()]);
    }
}
