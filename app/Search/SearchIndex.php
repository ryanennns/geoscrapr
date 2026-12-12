<?php

namespace App\Search;

use App\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the Algolia (Scout) player index in sync with the database.
 *
 * The Algolia plan only holds a limited number of records, so the index
 * contains the top `scout.algolia.max_records` players by rating (players
 * outside it are still found through the SQL fallback in SearchController).
 * Membership is tracked per player in `players.search_indexed_at`:
 *
 *  - full sync (first run, or --fresh): clear the index, push the index
 *    settings, then import the current top N;
 *  - incremental sync: remove players who dropped out of the top N first
 *    (so the record count never exceeds the quota), then send players who
 *    entered it or whose row changed since they were last indexed.
 *
 * Nothing happens unless a real Scout driver is configured, i.e. until
 * Algolia credentials are provided.
 */
class SearchIndex
{
    private const CHUNK = 500;

    public static function enabled(): bool
    {
        return ! in_array(config('scout.driver'), [null, '', 'null'], true);
    }

    public static function maxRecords(): int
    {
        return max(0, (int) config('scout.algolia.max_records', 50000));
    }

    /**
     * @return array{index: string, mode: string, indexed: int, removed: int, total: int}
     */
    public static function sync(bool $fresh = false): array
    {
        $index = (new Player)->searchableAs();
        $startedAt = Carbon::now();

        $full = $fresh || ! DB::table('search_index_syncs')->where('index', $index)->exists();

        if ($full) {
            // Also cleans up anything left by an earlier, interrupted import.
            Player::removeAllFromSearch();
            Player::query()->whereNotNull('search_indexed_at')->toBase()->update(['search_indexed_at' => null]);

            if (config('scout.driver') === 'algolia') {
                Artisan::call('scout:sync-index-settings', ['--driver' => 'algolia']);
            }
        }

        $topIds = self::topPlayerIds();

        // 1. Remove players that fell out of the top N (before adding any).
        $removed = 0;
        Player::query()
            ->whereNotNull('search_indexed_at')
            ->select('id')
            ->chunkById(self::CHUNK, function ($chunk) use ($topIds, &$removed) {
                $drop = $chunk->pluck('id')->reject(fn ($id) => $topIds->has($id));

                if ($drop->isEmpty()) {
                    return;
                }

                Player::query()->whereIn('id', $drop)->get()->unsearchable();
                Player::query()->whereIn('id', $drop)->toBase()->update(['search_indexed_at' => null]);
                $removed += $drop->count();
            });

        // 2. Add new members and re-send members whose row changed.
        $indexed = 0;
        foreach ($topIds->keys()->chunk(self::CHUNK) as $ids) {
            $players = Player::query()
                ->whereIn('id', $ids->values())
                ->where(fn ($q) => $q->whereNull('search_indexed_at')
                    ->orWhereColumn('updated_at', '>', 'search_indexed_at'))
                ->get();

            if ($players->isEmpty()) {
                continue;
            }

            $players->searchable();
            // toBase(): bookkeeping must not bump updated_at, or every player would
            // look "changed" again on the next run.
            Player::query()->whereIn('id', $players->modelKeys())->toBase()->update(['search_indexed_at' => $startedAt]);
            $indexed += $players->count();
        }

        DB::table('search_index_syncs')->updateOrInsert(
            ['index' => $index],
            ['synced_at' => $startedAt, 'updated_at' => $startedAt, 'created_at' => $startedAt],
        );

        return [
            'index'   => $index,
            'mode'    => $full ? 'full' : 'incremental',
            'indexed' => $indexed,
            'removed' => $removed,
            'total'   => $topIds->count(),
        ];
    }

    /**
     * IDs of the players that belong in the index (highest rated first),
     * keyed by ID for fast lookups. Mirrors Player::shouldBeSearchable().
     *
     * @return Collection<string, true>
     */
    private static function topPlayerIds(): Collection
    {
        return Player::query()
            ->whereNotNull('rating')
            ->whereNotIn('user_id', Player::BLACKLIST)
            ->orderByDesc('rating')
            ->orderBy('id')
            ->limit(self::maxRecords())
            ->pluck('id')
            ->mapWithKeys(fn ($id) => [$id => true]);
    }
}
