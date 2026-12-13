<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property list<string>|null $news_photo_ids */
class HazardReport extends Model
{
    public const ACCEPTED_STATUSES = ['verified', 'assigned', 'responding', 'resolved', 'closed'];

    use HasUuids, SoftDeletes;

    protected $attributes = ['status' => 'submitted', 'severity' => 'moderate', 'injuries' => 'unknown', 'map_photo_allowed' => false, 'show_reporter_name' => false, 'news_photos_allowed' => false, 'news_post_deleted' => false];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['assigned_responder_id' => 'integer', 'field_checked_at' => 'datetime', 'assistance_needed' => 'boolean', 'map_photo_allowed' => 'boolean', 'show_reporter_name' => 'boolean', 'news_photos_allowed' => 'boolean', 'news_photo_ids' => 'array', 'news_post_deleted' => 'boolean', 'selected_latitude' => 'float', 'selected_longitude' => 'float', 'gps_latitude' => 'float', 'gps_longitude' => 'float', 'gps_accuracy' => 'float', 'verified_latitude' => 'float', 'verified_longitude' => 'float', 'location_difference_meters' => 'float', 'verified_at' => 'datetime', 'responded_at' => 'datetime', 'resolved_at' => 'datetime', 'occurred_at' => 'datetime', 'people_affected' => 'integer', 'fact_checked_at' => 'datetime', 'published_at' => 'datetime', 'public_occurred_at' => 'datetime'];
    }

    /** @param Builder<static> $query @return Builder<static> */
    public function scopeCommunityVisible(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACCEPTED_STATUSES)->whereNotNull('fact_checked_at');
    }

    /** @param Builder<static> $query @return Builder<static> */
    public function scopePublished(Builder $query): Builder
    {
        return $query->communityVisible()->where('news_post_deleted', false)->whereNotNull('published_at')->whereNotNull('public_title')->where('public_title', '<>', '')->whereNotNull('public_summary')->where('public_summary', '<>', '');
    }

    /** @param Builder<static> $query @return Builder<static> */
    public function scopeForOperations(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            'barangay_official' => $user->assigned_barangay
                ? $query->where('barangay', $user->assigned_barangay) : $query->whereRaw('1 = 0'),
            'responder' => $query->communityVisible()->where('assigned_responder_id', $user->id),
            default => abort(403),
        };
    }

    public function isAssignedTo(User $user): bool
    {
        return $user->role === 'responder' && $this->assigned_responder_id === $user->id && $this->isCommunityVisible();
    }

    public function canViewPrivate(User $user): bool
    {
        return $user->role === 'admin' || $user->id === $this->user_id || $this->isAssignedTo($user)
            || ($user->role === 'barangay_official' && $user->assigned_barangay === $this->barangay);
    }

    public function isUrgent(): bool
    {
        return $this->assistance_needed || $this->severity === 'critical' || $this->injuries === 'yes';
    }

    public function isCommunityVisible(): bool
    {
        return ! $this->trashed() && $this->fact_checked_at !== null && in_array($this->status, self::ACCEPTED_STATUSES, true);
    }

    public function isPublished(): bool
    {
        return $this->isCommunityVisible() && ! $this->news_post_deleted && $this->published_at !== null && filled($this->public_title) && filled($this->public_summary);
    }

    public function newsPhotoUrls(): array
    {
        if (! $this->isPublished() || ! $this->news_photos_allowed) {
            return [];
        }

        return array_map(fn (string $photoId) => '/api/reports/'.$this->id.'/news-photo/'.$photoId, $this->news_photo_ids ?? []);
    }

    public function publicReporterName(): ?string
    {
        return $this->show_reporter_name && $this->isPublished() ? $this->public_reporter_name : null;
    }

    public function mapPhotoUrl(): ?string
    {
        return $this->isCommunityVisible() && $this->map_photo_allowed && $this->map_photo_id ? '/api/reports/'.$this->id.'/map-photo' : null;
    }

    /** @return HasMany<HazardPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(HazardPhoto::class);
    }

    /** @return HasMany<StatusHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->oldest('id');
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ReportConfirmation, $this> */
    public function confirmations(): HasMany
    {
        return $this->hasMany(ReportConfirmation::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
