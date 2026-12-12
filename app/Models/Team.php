<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Team extends Model
{
    use HasFactory;
    use HasUuids;

    protected $guarded = [];

    public function playerA(): HasOne
    {
        return $this->hasOne(Player::class, 'user_id', 'player_a');
    }

    public function playerB(): HasOne
    {
        return $this->hasOne(Player::class, 'user_id', 'player_b');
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
