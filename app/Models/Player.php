<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Scout\Searchable;

class Player extends Model
{
    use HasFactory;
    use HasUuids;
    use Searchable;

    public const BLACKLIST = [
        '5759d0d2c3eb4f349c4974fa',
    ];

    protected $guarded = [];

    public function teamAsA(): HasOne
    {
        return $this->hasOne(Team::class, 'player_a', 'user_id');
    }

    public function teamAsB(): HasOne
    {
        return $this->hasOne(Team::class, 'player_b', 'user_id');
    }

    public function getTeamAttribute(): ?Team
    {
        return $this->teamAsA()->first() ?? $this->teamAsB()->first();
    }

    /**
     * Algolia only stores the player's name and database UUID (the UUID is
     * also the objectID). Everything else is loaded from the database.
     */
    public function toSearchableArray(): array
    {
        return [
            'id'   => $this->id,
            'name' => $this->name,
        ];
    }

    /** Search only ever returns rated players, so only those are indexed. */
    public function shouldBeSearchable(): bool
    {
        return $this->rating !== null && ! in_array($this->user_id, self::BLACKLIST, true);
    }

    public function ratingChanges(): MorphMany
    {
        return $this->morphMany(RatingChange::class, 'rateable');
    }

    public function scopeIsActive(Builder $query): void
    {
        $query->where('updated_at', '>=', Carbon::now()->subWeek());
    }

    public function scopePlayedSinceRatingCorrection(Builder $query): void
    {
        $query->whereHas('ratingChanges', function (Builder $query) {
            $query->where('created_at', '>=', Carbon::parse(RatingChange::RATING_CORRECTION_CUTOFF));
        });
    }

    /**
     * Has a rating change in the week leading up to the reset, i.e. was
     * "active" as of the end of the pre-reset era.
     */
    public function scopeActiveBeforeRatingCorrection(Builder $query): void
    {
        $cutoff = Carbon::parse(RatingChange::RATING_CORRECTION_CUTOFF);

        $query->whereHas('ratingChanges', function (Builder $query) use ($cutoff) {
            $query->where('created_at', '>=', $cutoff->copy()->subWeek())
                ->where('created_at', '<', $cutoff);
        });
    }
}
