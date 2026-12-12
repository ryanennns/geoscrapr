<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A player as they stood just before the 2026-06-29 rating reset. Exposes the
 * frozen pre_reset_* values under the regular rating keys so clients can
 * render either era with the same code.
 */
class PreResetPlayerResource extends PlayerResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'rating'         => $this->pre_reset_rating,
            'moving_rating'  => $this->pre_reset_moving_rating,
            'no_move_rating' => $this->pre_reset_no_move_rating,
            'nmpz_rating'    => $this->pre_reset_nmpz_rating,
            // rank/percentile are computed from current ratings only.
            'rank'       => null,
            'percentile' => null,
        ];
    }
}
