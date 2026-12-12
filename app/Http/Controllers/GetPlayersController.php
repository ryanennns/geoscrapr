<?php

namespace App\Http\Controllers;

use App\Http\Enums\RatingEra;
use App\Http\Requests\GetPlayersRequest;
use App\Http\Resources\PlayerResource;
use App\Http\Resources\PreResetPlayerResource;
use App\Models\Player;
use Carbon\Carbon;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class GetPlayersController extends Controller
{
    public function __invoke(GetPlayersRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $countries = Arr::get($validated, 'country', []);
        $order = Arr::get($validated, 'order');
        $active = Arr::get($validated, 'active');
        $gameType = Arr::get($validated, 'game_type');
        $page = Arr::get($validated, 'page', 1);
        $era = RatingEra::tryFrom(Arr::get($validated, 'era') ?? '') ?? RatingEra::CURRENT;
        $isPreReset = $era === RatingEra::PRE_RESET;

        $players = Cache::remember(
            $this->cacheKey($countries, $order, $active, $gameType, $page, $era),
            now()->addDay(),
            function () use ($countries, $order, $active, $gameType, $page, $isPreReset) {
                $query = Player::query();

                $query->whereNotIn('user_id', Player::BLACKLIST);

                // Before the reset everyone with a recorded rating counts; since the
                // reset only players who have actually played a rated game count.
                if (! $isPreReset) {
                    $query->playedSinceRatingCorrection();
                }

                if (! empty($countries)) {
                    $countries = is_array($countries) ? $countries : [$countries];
                    if (count($countries) > 0) {
                        $query->whereIn('country_code', $countries);
                    }
                }

                if ($active && $isPreReset) {
                    $query->activeBeforeRatingCorrection();
                } elseif ($active) {
                    $query->whereHas('ratingChanges', function ($q) {
                        $q->where('created_at', '>=', Carbon::now()->subWeek());
                    });
                }

                $column = ($isPreReset ? 'pre_reset_' : '')
                    . ($gameType !== null ? $gameType . '_rating' : 'rating');

                $query->whereNotNull($column);
                $query->orderBy($column, $order ?? 'desc');

                return $query->forPage($page, 10)->limit(10)->get();
            }
        );

        return $isPreReset
            ? PreResetPlayerResource::collection($players)
            : PlayerResource::collection($players);
    }

    private function cacheKey(array|string|null $countries, ?string $order, mixed $active, ?string $gameType, int $page, RatingEra $era): string
    {
        $countries = is_array($countries) ? $countries : Arr::wrap($countries);
        sort($countries);

        $params = [
            'active'    => (bool) $active,
            'country'   => $countries,
            'date'      => now()->toDateString(),
            'game_type' => $gameType ?? 'rating',
            'order'     => $order ?? 'desc',
            'page'      => $page,
        ];

        // Only add the era for non-default values so existing cache keys stay valid.
        if ($era !== RatingEra::CURRENT) {
            $params['era'] = $era->value;
        }

        return 'players.index:' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
