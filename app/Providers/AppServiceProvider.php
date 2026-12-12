<?php

namespace App\Providers;

use App\Models\Player;
use App\Models\Team;
use App\Models\WorldCupMatch;
use App\Observers\PlayerObserver;
use App\Observers\TeamObserver;
use App\Observers\WorldCupMatchObserver;
use App\Search\WaitingAlgoliaEngine;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Team::observe(TeamObserver::class);
        Player::observe(PlayerObserver::class);

        // Players are mostly written via bulk upserts (no model events) and
        // teams/players are saved one-by-one during scrapes, so syncing on
        // save would both miss updates and make thousands of Algolia calls.
        // The index is kept up to date by the hourly `search:sync` command.
        Player::disableSearchSyncing();

        // Same as Scout's Algolia driver, but clears/deletes wait for Algolia
        // to finish so a capped index never trips the record quota.
        $this->app->make(EngineManager::class)->extend('algolia', fn () => WaitingAlgoliaEngine::make(
            config: config('scout.algolia'),
            headers: [],
            softDelete: (bool) config('scout.soft_delete'),
        ));
        WorldCupMatch::observe(WorldCupMatchObserver::class);
    }
}
