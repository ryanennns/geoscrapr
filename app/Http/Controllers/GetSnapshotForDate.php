<?php

namespace App\Http\Controllers;

use App\Models\EloSnapshot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GetSnapshotForDate extends Controller
{
    public function __invoke(Request $request): array
    {
        $validated = $request->validate([
            'date' => [
                'required', Rule::date()->format('Y-m-d'),
            ],
        ]);
        $date = $validated['date'];

        $find = fn (string $type, string $gamemode) => EloSnapshot::query()
            ->whereDate('date', $date)
            ->where('type', $type)
            ->where('gamemode', $gamemode)
            ->orderByDesc('date')
            ->first();

        $solo = $find(EloSnapshot::TYPE_ELO_RANGE, 'solo');
        $team = $find(EloSnapshot::TYPE_ELO_RANGE, 'team');

        abort_if($solo === null || $team === null, 404);

        return [
            'data' => [
                'solo' => $this->present($solo),
                'team' => $this->present($team),
                // Percentile snapshots are only embedded in the homepage for the
                // most recent dates, so older ones (e.g. pre-reset) come from here.
                'solo_percentile' => $this->present($find(EloSnapshot::TYPE_PERCENTILE, 'solo')),
                'team_percentile' => $this->present($find(EloSnapshot::TYPE_PERCENTILE, 'team')),
            ],
        ];
    }

    private function present(?EloSnapshot $snapshot): ?array
    {
        if ($snapshot === null) {
            return null;
        }

        return [
            'date'    => Carbon::parse($snapshot->date)->format('Y-m-d'),
            'buckets' => json_decode($snapshot->buckets, true),
            'n'       => $snapshot->n,
            'type'    => $snapshot->type,
        ];
    }
}
