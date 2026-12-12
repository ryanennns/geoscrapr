<?php

namespace App\Search;

use App\Models\Player;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;

/**
 * Keeps the Algolia (Scout) index of players in sync with the database.
 *
 * The first sync for an index (or `--fresh`) pushes the index settings and
 * imports every searchable player; later syncs only send players whose row
 * changed since the previous sync. Nothing happens unless a real Scout
 * driver is configured, i.e. until Algolia credentials are provided.
 */
class SearchIndex
{
    /** Models kept in the search index. */
    public const MODELS = [Player::class];

    public static function enabled(): bool
    {
        return ! in_array(config('scout.driver'), [null, '', 'null'], true);
    }

    /**
     * @return array<string, array{index: string, mode: string, count: int}>
     */
    public static function sync(bool $fresh = false): array
    {
        $results = [];

        foreach (self::MODELS as $modelClass) {
            /** @var Model&Searchable $model */
            $model = new $modelClass;
            $index = $model->searchableAs();
            $startedAt = Carbon::now();

            $lastSyncedAt = $fresh ? null : DB::table('search_index_syncs')
                ->where('index', $index)
                ->value('synced_at');

            if ($lastSyncedAt === null && config('scout.driver') === 'algolia') {
                Artisan::call('scout:sync-index-settings', ['--driver' => 'algolia']);
            }

            $query = self::searchableQuery($modelClass);

            if ($lastSyncedAt !== null) {
                $query->where($model->qualifyColumn('updated_at'), '>=', Carbon::parse($lastSyncedAt));
            }

            $count = (clone $query)->count();
            $query->searchable();

            // Record the start time so rows written during this sync are
            // picked up again next time rather than missed.
            DB::table('search_index_syncs')->updateOrInsert(
                ['index' => $index],
                ['synced_at' => $startedAt, 'updated_at' => $startedAt, 'created_at' => $startedAt],
            );

            $results[$modelClass] = [
                'index' => $index,
                'mode'  => $lastSyncedAt === null ? 'full' : 'incremental',
                'count' => $count,
            ];
        }

        return $results;
    }

    /** Rows eligible for the index (mirrors Model::shouldBeSearchable()). */
    private static function searchableQuery(string $modelClass)
    {
        return match ($modelClass) {
            Player::class => Player::query()
                ->whereNotNull('rating')
                ->whereNotIn('user_id', Player::BLACKLIST),
        };
    }
}
