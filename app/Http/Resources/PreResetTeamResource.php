<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A team as it stood just before the 2026-06-29 rating reset.
 */
class PreResetTeamResource extends TeamResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'rating' => $this->pre_reset_rating,
        ];
    }
}
