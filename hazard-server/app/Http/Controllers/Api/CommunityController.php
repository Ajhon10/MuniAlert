<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HazardResource;
use App\Models\HazardReport;
use App\Models\User;
use App\Services\AccountOnboarding;
use App\Services\HazardAchievements;
use App\Services\MunicipalSettingHistory;
use App\Services\SecurityEvents;
use App\Services\SecuritySessions;
use App\Support\PasswordInput;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CommunityController extends Controller
{
    private const CONFIRMED = ['verified', 'assigned', 'responding', 'resolved', 'closed'];

    private function admin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }

    public function settings()
    {
        return DB::table('municipal_settings')->pluck('value', 'key')->map(function ($value, $key) {
            $decoded = json_decode($value, true);

            return $key === 'dashboard_background' ? ($decoded ? '/api/dashboard-background/'.$decoded['id'] : null) : $decoded;
        });
    }

    public function saveSettings(Request $request)
    {
        $this->admin($request);
        $data = $request->validate([
            'map.latitude' => 'required|numeric|between:-90,90', 'map.longitude' => 'required|numeric|between:-180,180', 'map.zoom' => 'required|numeric|between:3,19',
            'hotlines' => 'present|array|max:20', 'hotlines.*.name' => 'required|string|min:2|max:80', 'hotlines.*.number' => ['required', 'string', 'max:30', 'regex:/^[+0-9() -]+$/'],
            'hotlines.*' => 'array:name,number,service,area,address,latitude,longitude',
            'hotlines.*.service' => ['nullable', Rule::in(['police', 'fire', 'medical', 'rescue', 'other'])],
            'hotlines.*.area' => 'nullable|string|max:80', 'hotlines.*.address' => 'nullable|string|max:160',
            'hotlines.*.latitude' => 'nullable|required_with:hotlines.*.longitude|numeric|between:-90,90',
            'hotlines.*.longitude' => 'nullable|required_with:hotlines.*.latitude|numeric|between:-180,180',
        ]);
        DB::transaction(function () use ($data, $request) {
            DB::table('municipal_settings')->updateOrInsert(['key' => 'map'], ['value' => json_encode($data['map']), 'updated_at' => now()]);
            $hotlines = DB::table('municipal_settings')->where('key', 'hotlines');
            $previous = $hotlines->lockForUpdate()->value('value');
            $decoded = $previous === null ? null : json_decode($previous, true);
            if ($decoded && $decoded != $data['hotlines']) {
                app(MunicipalSettingHistory::class)->archive('hotlines', $previous, $request->user()->id);
            }
            DB::table('municipal_settings')->updateOrInsert(['key' => 'hotlines'], ['value' => json_encode($data['hotlines']), 'updated_at' => now()]);
            app(SecurityEvents::class)->record('municipal_settings_changed', $request->user(), $request);
        });

        return $this->settings();
    }

    public function badges()
    {
        return $this->activeBadges()->orderBy('threshold')->get();
    }

    private function activeBadges(): Builder
    {
        return DB::table('badges')->where('is_deleted', false)
            ->select('id', 'threshold', 'name', 'color', 'description', 'reward_type', 'cash_amount', 'reward_description', 'created_at', 'updated_at');
    }

    public function saveBadge(Request $request, int $badge)
    {
        $this->admin($request);

        return $this->writeBadge($request, $badge);
    }

    public function createBadge(Request $request)
    {
        $this->admin($request);

        return response()->json($this->writeBadge($request), 201);
    }

    public function deleteBadge(Request $request, int $badge)
    {
        $this->admin($request);
        DB::transaction(function () use ($badge, $request) {
            abort_unless($this->activeBadges()->where('id', $badge)->update(['is_deleted' => true, 'updated_at' => now()]), 404);
            app(SecurityEvents::class)->record('badge_settings_changed', $request->user(), $request);
        });

        return response()->noContent();
    }

    private function writeBadge(Request $request, ?int $badge = null): object
    {
        try {
            return DB::transaction(function () use ($request, $badge) {
                $threshold = Rule::unique('badges', 'active_threshold');
                if ($badge !== null) {
                    abort_unless($this->activeBadges()->where('id', $badge)->lockForUpdate()->first(), 404);
                    $threshold->ignore($badge);
                }
                $required = $badge === null ? 'required' : 'sometimes';
                $data = $request->validate([
                    'threshold' => [$required, 'integer', 'min:1', 'max:4294967295', $threshold],
                    'color' => [$required, Rule::in(['bronze', 'silver', 'gold', 'platinum'])],
                    'name' => 'required|string|min:2|max:80',
                    'description' => 'required|string|min:5|max:1000',
                    'reward_type' => ['required', Rule::in(['none', 'cash', 'gift'])],
                    'cash_amount' => 'nullable|required_if:reward_type,cash|numeric|min:0|max:1000000',
                    'reward_description' => 'nullable|required_if:reward_type,gift|string|max:255',
                ], ['threshold.unique' => 'An achievement already uses this report threshold.']);
                $data['cash_amount'] = $data['reward_type'] === 'cash' ? $data['cash_amount'] : null;
                $data['reward_description'] = $data['reward_type'] === 'gift' ? $data['reward_description'] : null;
                $data['updated_at'] = now();
                if ($badge === null) {
                    $badge = DB::table('badges')->insertGetId($data + ['created_at' => $data['updated_at']]);
                } else {
                    DB::table('badges')->where('id', $badge)->update($data);
                }
                app(SecurityEvents::class)->record('badge_settings_changed', $request->user(), $request);

                return $this->activeBadges()->where('id', $badge)->first();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['threshold' => 'An achievement already uses this report threshold.']);
        }
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        $count = HazardReport::communityVisible()->where('user_id', $user->id)->count();

        return ['user' => app(AccountOnboarding::class)->serialize($user), 'verified_reports' => $count, 'hazard_achievements' => app(HazardAchievements::class)->forUser($user), 'badges' => $this->badges()->map(fn ($badge) => [...(array) $badge, 'earned' => $count >= $badge->threshold])];
    }

    public function updateProfile(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate(['name' => 'required|string|min:2|max:120', 'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($request->user()->id)], 'current_password' => ['required_with:password', ...PasswordInput::rules()], 'password' => ['nullable', 'confirmed', ...PasswordInput::rules(true)]]);
        $user = DB::transaction(function () use ($request, $data) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $changingPassword = ! empty($data['password']);
            $changingEmail = $data['email'] !== $user->email;
            if ($data['name'] !== $user->name) {
                app(AccountOnboarding::class)->invalidateIdentity($user);
            }
            if ($changingPassword && (! $user->has_password || ! Hash::check($data['current_password'] ?? '', $user->password))) {
                throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
            }
            $user->update(array_filter(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'] ?? null]));
            if ($changingEmail) {
                $user->forceFill(['local_email_verified_at' => null, 'email_verified_at' => null])->save();
            }
            if ($changingPassword || $changingEmail) {
                app(SecuritySessions::class)->invalidate($user, $request);
                app(SecurityEvents::class)->record($changingPassword ? 'password_changed' : 'email_changed', $user, $request);
            }

            return $user;
        });
        $request->setUserResolver(fn () => $user);
        if (! empty($data['password']) && $request->hasSession()) {
            Auth::guard('web')->setRememberDuration(config('hazards.session_days') * 1440)->login($user, true);
            $request->session()->regenerate();
        }

        return $this->profile($request);
    }

    public function news(Request $request)
    {
        $filter = $request->validate(['report' => 'nullable|uuid']);
        $reports = HazardReport::with(['category', 'department'])->withCount('confirmations')->published()->when($filter['report'] ?? null, fn ($query, $id) => $query->whereKey($id))->latest('published_at')->paginate(20);
        $items = $reports->getCollection();
        $ids = $items->pluck('id');
        $reactionCounts = DB::table('news_reactions')->where('is_deleted', false)->whereIn('hazard_report_id', $ids)->selectRaw('hazard_report_id, type, count(*) as total')->groupBy('hazard_report_id', 'type')->get()->groupBy('hazard_report_id');
        $commentCounts = DB::table('news_comments')->where('is_deleted', false)->whereIn('hazard_report_id', $ids)->selectRaw('hazard_report_id, count(*) as total')->groupBy('hazard_report_id')->pluck('total', 'hazard_report_id');
        $mine = $request->user() ? DB::table('news_reactions')->where('is_deleted', false)->where('user_id', $request->user()->id)->whereIn('hazard_report_id', $ids)->pluck('type', 'hazard_report_id') : collect();

        return ['data' => $items->map(fn ($report) => ['report' => (new HazardResource($report))->resolve($request), 'reactions' => $reactionCounts->get($report->id, collect())->pluck('total', 'type'), 'comments_count' => (int) ($commentCounts[$report->id] ?? 0), 'my_reaction' => $mine[$report->id] ?? null]), 'meta' => ['current_page' => $reports->currentPage(), 'last_page' => $reports->lastPage(), 'total' => $reports->total()]];
    }

    public function comments(Request $request, HazardReport $report)
    {
        $this->confirmed($report);
        $data = $request->validate(['after' => 'nullable|integer|min:0']);
        $rows = DB::table('news_comments')->join('users', 'users.id', '=', 'news_comments.user_id')->where('news_comments.is_deleted', false)->where('hazard_report_id', $report->id)
            ->when($data['after'] ?? null, fn ($query, $after) => $query->where('news_comments.id', '>', $after))
            ->orderBy('news_comments.id')->select('news_comments.id', 'news_comments.user_id', 'users.name', 'news_comments.body', 'news_comments.created_at')->limit(26)->get();
        $items = $rows->take(25)->values();

        return ['data' => $items, 'meta' => ['has_more' => $rows->count() > 25, 'next_cursor' => $items->last()?->id]];
    }

    public function comment(Request $request, HazardReport $report)
    {
        $this->citizen($request);
        $this->confirmed($report);
        $data = $request->validate(['body' => 'required|string|min:2|max:1000']);
        DB::table('news_comments')->insert(['hazard_report_id' => $report->id, 'user_id' => $request->user()->id, 'body' => $data['body'], 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['message' => 'Comment posted.'], 201);
    }

    public function deleteComment(Request $request, HazardReport $report, int $comment)
    {
        $query = DB::table('news_comments')->where('id', $comment)->where('hazard_report_id', $report->id)->where('is_deleted', false);
        $row = $query->first();
        abort_unless($row, 404);
        abort_unless($row->user_id === $request->user()->id || $request->user()->role === 'admin', 403);
        abort_unless($query->update(['is_deleted' => true, 'updated_at' => now()]), 404);

        return response()->noContent();
    }

    public function react(Request $request, HazardReport $report)
    {
        $this->citizen($request);
        $data = $request->validate(['type' => ['required', Rule::in(['helpful', 'support'])]]);
        DB::transaction(function () use ($request, $report, $data) {
            $locked = HazardReport::whereKey($report->id)->lockForUpdate()->firstOrFail();
            $this->confirmed($locked);

            $keys = ['hazard_report_id' => $locked->id, 'user_id' => $request->user()->id];
            $query = DB::table('news_reactions')->where($keys);
            $existing = $query->first();
            $remove = $existing && ! $existing->is_deleted && $existing->type === $data['type'];
            $values = ['type' => $data['type'], 'is_deleted' => $remove, 'updated_at' => now()];
            if ($existing) {
                $query->update($values);
            } else {
                DB::table('news_reactions')->insert($keys + $values + ['created_at' => now()]);
            }
        }, 3);

        return ['ok' => true];
    }

    private function confirmed(HazardReport $report): void
    {
        abort_unless($report->isPublished(), 404);
    }

    private function citizen(Request $request): void
    {
        abort_unless($request->user()?->role === 'citizen', 403);
    }
}
