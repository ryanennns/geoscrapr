<?php

namespace App\Http\Controllers;

use App\Http\Enums\RatingEra;
use App\Http\Enums\SortOrder;
use App\Http\Resources\PreResetTeamResource;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class GetTeamsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'order'  => Rule::enum(SortOrder::class),
            'active' => 'boolean|nullable',
            'page'   => 'integer|nullable|min:1',
            'era'    => ['nullable', Rule::enum(RatingEra::class)],
        ]);

        $order = Arr::get($validated, 'order');
        $active = Arr::get($validated, 'active');
        $page = Arr::get($validated, 'page', 1);
        $era = RatingEra::tryFrom(Arr::get($validated, 'era') ?? '') ?? RatingEra::CURRENT;
        $isPreReset = $era === RatingEra::PRE_RESET;

        $cached = Cache::remember(
            $this->cacheKey($order, $active, $page, $era),
            now()->addDay(),
            function () use ($order, $active, $page, $isPreReset) {
                if ($isPreReset) {
                    $query = Team::query()
                        ->whereNotNull('pre_reset_rating')
                        ->orderBy('pre_reset_rating', $order ?? 'desc');

                    if ($active) {
                        $query->activeBeforeRatingCorrection();
                    }
                } else {
                    $query = Team::query()->playedSinceRatingCorrection();

                    if ($order) {
                        $query->orderBy('rating', $order);
                    }

                    if ($active) {
                        $query->where('updated_at', '>=', Carbon::now()->subWeek());
                    }
                }

                return $query->with(['playerA', 'playerB'])
                    ->forPage($page, 10)
                    ->limit(10)
                    ->get();
            }
        );

        return $isPreReset
            ? PreResetTeamResource::collection($cached)
            : TeamResource::collection($cached);
    }

    private function cacheKey(?string $order, mixed $active, int $page, RatingEra $era): string
    {
        $params = [
            'active' => (bool) $active,
            'date'   => now()->toDateString(),
            'order'  => $order ?? 'desc',
            'page'   => $page,
        ];

        // Only add the era for non-default values so existing cache keys stay valid.
        if ($era !== RatingEra::CURRENT) {
            $params['era'] = $era->value;
        }

        return 'teams.index:' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
