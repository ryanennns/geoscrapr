<?php

namespace App\Http\Enums;

use App\Models\RatingChange;

/**
 * Which side of GeoGuessr's 2026-06-29 rating reset a leaderboard query targets.
 *
 * @see RatingChange::RATING_CORRECTION_CUTOFF
 */
enum RatingEra: string
{
    /** Ratings earned since the reset (live `rating` columns). */
    case CURRENT = 'current';

    /** Final ratings as they stood just before the reset (frozen `pre_reset_*` columns). */
    case PRE_RESET = 'pre_reset';
}
