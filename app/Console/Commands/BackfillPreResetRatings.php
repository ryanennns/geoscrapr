<?php

namespace App\Console\Commands;

use App\Models\RatingChange;
use App\Services\PreResetRatings;
use Illuminate\Console\Command;

class BackfillPreResetRatings extends Command
{
    protected $signature = 'ratings:backfill-pre-reset';

    protected $description = 'Freezes each player/team\'s final rating from before the ' . RatingChange::RATING_CORRECTION_CUTOFF . ' rating reset into the pre_reset_* columns.';

    public function handle(): int
    {
        $counts = PreResetRatings::backfill();

        $this->table(
            ['Column', 'Rows populated'],
            collect($counts)->map(fn ($count, $column) => [$column, $count])->values()->all(),
        );

        return self::SUCCESS;
    }
}
