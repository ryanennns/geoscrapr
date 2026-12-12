<?php

namespace App\Http\Controllers;

use App\Http\Resources\PlayerResource;
use App\Http\Resources\TeamResource;
use App\Models\Player;
use App\Models\Team;
use App\Search\SearchIndex;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    private const LIMIT = 5;

    /** Algolia hits to fetch before dropping rows that are no longer rated. */
    private const ALGOLIA_CANDIDATES = 20;

    public function __invoke(Request $request): JsonResource
    {
        $query = (string) $request->input('q');

        $players = SearchIndex::enabled()
            ? Cache::remember('players.search.' . $query, now()->addDay(), fn () => $this->searchPlayersWithScout($query))
            : Cache::remember('players.' . $query, now()->addDay(), fn () => $this->searchPlayersWithSql($query));

        $teams = Cache::remember(
            'teams.' . $query,
            now()->addDay(),
            fn () => Team::query()
                ->where('name', 'like', "%$query%")
                ->orWhere('team_id', 'like', "%$query%")
                ->orderBy('rating', 'desc')
                ->limit(self::LIMIT)
                ->get()
        );

        return JsonResource::collection([
            'players' => PlayerResource::collection($players),
            'teams'   => TeamResource::collection($teams),
        ]);
    }

    /**
     * Algolia only indexes player names (+ UUID), so pasted IDs are matched
     * exactly in the database and names go through the search index.
     */
    private function searchPlayersWithScout(string $query): Collection
    {
        if ($this->looksLikeId($query)) {
            // Only compare against the matching column: Postgres rejects
            // non-UUID strings for the uuid `id` column.
            return Player::query()
                ->where(Str::isUuid($query) ? 'id' : 'user_id', $query)
                ->whereNotNull('rating')
                ->limit(self::LIMIT)
                ->get();
        }

        // Hits come back in Algolia's relevance order, which Scout preserves.
        $players = Player::search($query)
            ->take(self::ALGOLIA_CANDIDATES)
            ->query(fn ($builder) => $builder->whereNotNull('rating'))
            ->get()
            ->take(self::LIMIT)
            ->values();

        if ($players->count() >= self::LIMIT) {
            return $players;
        }

        // Only the top-rated players fit in the Algolia plan, so top up with
        // database matches to still find everyone else.
        $fallback = Player::query()
            ->whereLike('name', "%$query%")
            ->whereNotNull('rating')
            ->whereNotIn('id', $players->modelKeys())
            ->orderByDesc('rating')
            ->limit(self::LIMIT - $players->count())
            ->get();

        return $players->concat($fallback)->values();
    }

    private function searchPlayersWithSql(string $query): Collection
    {
        return Player::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'ilike', "%$query%")
                    ->orWhere('user_id', 'like', "%$query%");
            })
            ->whereNotNull('rating')
            ->orderBy('rating', 'desc')
            ->limit(self::LIMIT)
            ->get();
    }

    /** A GeoGuessr user ID (24 hex chars) or a database UUID. */
    private function looksLikeId(string $query): bool
    {
        return (bool) preg_match('/^[0-9a-f]{24}$/i', $query) || Str::isUuid($query);
    }
}
