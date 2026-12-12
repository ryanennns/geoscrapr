<?php

namespace App\Http\Controllers;

use App\Models\EloSnapshot;
use App\Models\Player;
use App\Models\RatingChange;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HomePageController extends Controller
{
    const MAX_SNAPSHOTS = 14;

    public function __invoke(): Response
    {
        $today = now()->toDateString();

        $rangeDates = Cache::remember(
            "{$today}_range_dates",
            now()->addDay(),
            fn () => EloSnapshot::query()->select(DB::raw('DATE(created_at) as date'))
                ->where('type', EloSnapshot::TYPE_ELO_RANGE)
                ->distinct()
                ->orderBy('date')
                ->pluck('date')
                ->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
        );

        $percentileDates = Cache::remember(
            "{$today}_percentile_dates",
            now()->addDay(),
            fn () => EloSnapshot::query()->select(DB::raw('DATE(created_at) as date'))
                ->where('type', EloSnapshot::TYPE_PERCENTILE)
                ->distinct()
                ->orderBy('date')
                ->pluck('date')
                ->map(fn ($date) => Carbon::parse($date)->format('Y-m-d'))
        );

        $soloRangeSnapshots = Cache::remember(
            "{$today}_solo_range_snapshots",
            now()->addDay(),
            fn () => EloSnapshot::query()
                ->where('gamemode', 'solo')
                ->where('type', EloSnapshot::TYPE_ELO_RANGE)
                ->orderByDesc('date')
                ->limit(self::MAX_SNAPSHOTS)
                ->get()
        );

        $teamRangeSnapshots = Cache::remember(
            "{$today}_team_range_snapshots",
            now()->addDay(),
            fn () => EloSnapshot::query()
                ->where('gamemode', 'team')
                ->where('type', EloSnapshot::TYPE_ELO_RANGE)
                ->orderByDesc('date')
                ->limit(self::MAX_SNAPSHOTS)
                ->get()
        );

        $soloPercentileSnapshots = Cache::remember(
            "{$today}_solo_percentile_snapshots",
            now()->addDay(),
            fn () => EloSnapshot::query()
                ->where('gamemode', 'solo')
                ->where('type', EloSnapshot::TYPE_PERCENTILE)
                ->orderByDesc('date')
                ->limit(self::MAX_SNAPSHOTS)
                ->get()
        );

        $teamPercentileSnapshots = Cache::remember(
            "{$today}_team_percentile_snapshots",
            now()->addDay(),
            fn () => EloSnapshot::query()
                ->where('gamemode', 'team')
                ->where('type', EloSnapshot::TYPE_PERCENTILE)
                ->orderByDesc('date')
                ->limit(self::MAX_SNAPSHOTS)
                ->get()
        );

        $playerQuery = Player::query()
            ->whereNotNull('rating')
            ->playedSinceRatingCorrection()
            ->orderBy('rating', 'desc');

        $playerData = Cache::remember(
            "{$today}_player_data",
            now()->addDay(),
            fn () => $playerQuery->limit(10)->get(),
        );

        $totalCount = Cache::remember(
            "{$today}_total_count",
            now()->addDay(),
            fn () => $playerQuery->count(),
        );
        $playerData = $playerData->map(fn ($item) => [
            ...$item->toArray(),
            'percentile' => 100 - (($item->rank - 1) / $totalCount * 100),
        ]);

        return Inertia::render('HomePage', [
            'solo_snapshots' => $soloRangeSnapshots->map(fn ($snapshot) => [
                'date'    => Carbon::parse($snapshot->date)->format('Y-m-d'),
                'buckets' => json_decode($snapshot->buckets, true),
                'n'       => $snapshot->n,
            ])->toArray(),
            'team_snapshots' => $teamRangeSnapshots->map(fn ($snapshot) => [
                'date'    => Carbon::parse($snapshot->date)->format('Y-m-d'),
                'buckets' => json_decode($snapshot->buckets, true),
                'n'       => $snapshot->n,
            ])->toArray(),
            'solo_percentile_snapshots' => $soloPercentileSnapshots->map(fn ($snapshot) => [
                'date'    => Carbon::parse($snapshot->date)->format('Y-m-d'),
                'buckets' => json_decode($snapshot->buckets, true),
                'n'       => $snapshot->n,
            ])->toArray(),
            'team_percentile_snapshots' => $teamPercentileSnapshots->map(fn ($snapshot) => [
                'date'    => Carbon::parse($snapshot->date)->format('Y-m-d'),
                'buckets' => json_decode($snapshot->buckets, true),
                'n'       => $snapshot->n,
            ])->toArray(),
            'range_dates'       => $rangeDates,
            'percentile_dates'  => $percentileDates,
            'leaderboard'       => $playerData->toArray(),
            'leaderboard_count' => $totalCount,
            'rating_reset_date' => Carbon::parse(RatingChange::RATING_CORRECTION_CUTOFF)->format('Y-m-d'),
        ]);
    }
}
