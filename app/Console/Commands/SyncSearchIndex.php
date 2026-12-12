<?php

namespace App\Console\Commands;

use App\Search\SearchIndex;
use Illuminate\Console\Command;

class SyncSearchIndex extends Command
{
    protected $signature = 'search:sync {--fresh : Clear the index, push settings and re-import everything}';

    protected $description = 'Syncs the top-rated players to the search index (Algolia). Full import on first run, incremental afterwards; no-op until Algolia is configured.';

    public function handle(): int
    {
        if (! SearchIndex::enabled()) {
            $this->info('Search indexing is disabled (set ALGOLIA_APP_ID and ALGOLIA_SECRET to enable). Skipping.');

            return self::SUCCESS;
        }

        $result = SearchIndex::sync((bool) $this->option('fresh'));

        $this->table(
            ['Index', 'Mode', 'Sent', 'Removed', 'Records in index', 'Cap'],
            [[$result['index'], $result['mode'], $result['indexed'], $result['removed'], $result['total'], SearchIndex::maxRecords()]],
        );

        return self::SUCCESS;
    }
}
