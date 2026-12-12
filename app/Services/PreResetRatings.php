<?php

namespace App\Services;

use App\Models\Player;
use App\Models\RatingChange;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

/**
 * Freezes every player's and team's final pre-reset ratings into the
 * `pre_reset_*` columns.
 *
 * The live rating columns are overwritten on every scrape, so once GeoGuessr
 * reset ratings (RatingChange::RATING_CORRECTION_CUTOFF) the only record of
 * the old ladder is the rating_changes history. This takes the latest rating
 * change of each type recorded *before* the cutoff. Since that history can no
 * longer change, this only needs to run once (the migration does it), but it
 * is idempotent and safe to re-run via `php artisan ratings:backfill-pre-reset`.
 */
class PreResetRatings
{
    /** players column => rating_changes.type */
    public const PLAYER_COLUMNS = [
        'pre_reset_rating'         => RatingChange::TYPE_OVERALL,
        'pre_reset_moving_rating'  => RatingChange::TYPE_MOVING,
        'pre_reset_no_move_rating' => RatingChange::TYPE_NO_MOVE,
        'pre_reset_nmpz_rating'    => RatingChange::TYPE_NMPZ,
    ];

    /**
     * @return array<string, int> number of rows populated per column
     */
    public static function backfill(): array
    {
        $counts = [];

        DB::transaction(function () use (&$counts) {
            DB::table('players')->update(array_fill_keys(array_keys(self::PLAYER_COLUMNS), null));
            DB::table('teams')->update(['pre_reset_rating' => null]);

            foreach (self::PLAYER_COLUMNS as $column => $type) {
                $counts["players.$column"] = self::fill('players', $column, Player::class, $type);
            }

            $counts['teams.pre_reset_rating'] = self::fill('teams', 'pre_reset_rating', Team::class, RatingChange::TYPE_OVERALL);
        });

        return $counts;
    }

    private static function fill(string $table, string $column, string $rateableType, string $type): int
    {
        // Portable (Postgres + SQLite) correlated subquery: the most recent
        // pre-cutoff change of this type, served by the
        // (rateable_type, rateable_id, created_at) index on rating_changes.
        $latest = <<<SQL
            SELECT rc.rating
            FROM   rating_changes AS rc
            WHERE  rc.rateable_id = {$table}.id
              AND  rc.rateable_type = ?
              AND  rc.type = ?
              AND  rc.created_at < ?
            ORDER  BY rc.created_at DESC
            LIMIT  1
        SQL;
        $bindings = [$rateableType, $type, RatingChange::RATING_CORRECTION_CUTOFF];

        DB::update("UPDATE {$table} SET {$column} = ({$latest})", $bindings);

        return DB::table($table)->whereNotNull($column)->count();
    }
}
