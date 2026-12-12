<?php

namespace App\Console\Commands;

use App\Search\SearchIndex;
use Illuminate\Console\Command;

class SyncSearchIndex extends Command
{
    protected $signature = 'search:sync {--fresh : Push index settings and re-import everything}';

    protected $description = 'Syncs players to the search index (Algolia). Full import on first run, incremental afterwards; no-op until Algolia is configured.';

    public function handle(): int
    {
        if (! SearchIndex::enabled()) {
            $this->info('Search indexing is disabled (set ALGOLIA_APP_ID and ALGOLIA_SECRET to enable). Skipping.');

            return self::SUCCESS;
        }

        $results = SearchIndex::sync((bool) $this->option('fresh'));

        $this->table(
            ['Index', 'Mode', 'Records sent'],
            collect($results)->map(fn ($r) => [$r['index'], $r['mode'], $r['count']])->values()->all(),
        );

        return self::SUCCESS;
    }
}
