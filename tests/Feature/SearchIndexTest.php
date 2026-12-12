<?php

namespace Tests\Feature;

use Algolia\AlgoliaSearch\Api\SearchClient;
use App\Models\Player;
use App\Models\Team;
use App\Search\SearchIndex;
use App\Search\WaitingAlgoliaEngine;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Algolia4Engine;
use Laravel\Scout\Engines\NullEngine;
use Mockery;
use Tests\Support\RecordingSearchEngine;
use Tests\TestCase;

class SearchIndexTest extends TestCase
{
    use RefreshDatabase;

    private RecordingSearchEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Pretend Algolia is configured, but record calls instead of sending them. */
    private function fakeAlgolia(): RecordingSearchEngine
    {
        $this->engine = new RecordingSearchEngine;
        $manager = app(EngineManager::class);
        $manager->forgetDrivers();
        $manager->extend('algolia', fn () => $this->engine);
        config(['scout.driver' => 'algolia']);

        return $this->engine;
    }

    /** Evaluate config/scout.php as it would be with the given environment. */
    private function scoutConfigWithEnv(array $env): array
    {
        $keys = ['SCOUT_DRIVER', 'SCOUT_PREFIX', 'ALGOLIA_APP_ID', 'ALGOLIA_SECRET', 'APP_ENV'];
        $backup = [];
        foreach ($keys as $key) {
            $backup[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);
        }
        foreach ($env as $key => $value) {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv("$key=$value");
        }

        try {
            return require config_path('scout.php');
        } finally {
            foreach ($backup as $key => [$e, $s, $g]) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
                if ($e !== null) {
                    $_ENV[$key] = $e;
                }
                if ($s !== null) {
                    $_SERVER[$key] = $s;
                }
                if ($g !== false) {
                    putenv("$key=$g");
                }
            }
        }
    }

    public function test_algolia_turns_on_only_when_both_credentials_are_present(): void
    {
        // (env() turns the string "null" into null; Scout treats both as its null engine.)
        $this->assertContains($this->scoutConfigWithEnv([])['driver'], [null, 'null']);
        $this->assertContains($this->scoutConfigWithEnv(['ALGOLIA_APP_ID' => 'APP'])['driver'], [null, 'null']);

        $config = $this->scoutConfigWithEnv([
            'ALGOLIA_APP_ID' => 'APP123',
            'ALGOLIA_SECRET' => 'secret',
            'APP_ENV'        => 'production',
        ]);
        $this->assertSame('algolia', $config['driver']);
        $this->assertSame('APP123', $config['algolia']['id']);
        $this->assertSame('secret', $config['algolia']['secret']);
        $this->assertSame('production_', $config['prefix']);
        $this->assertFalse((bool) $config['queue']);

        // An explicit driver still wins.
        $this->assertContains($this->scoutConfigWithEnv([
            'ALGOLIA_APP_ID' => 'APP123', 'ALGOLIA_SECRET' => 'secret', 'SCOUT_DRIVER' => 'null',
        ])['driver'], [null, 'null']);
    }

    public function test_the_real_algolia_engine_is_wired_from_the_credentials(): void
    {
        config([
            'scout.driver'         => 'algolia',
            'scout.prefix'         => 'production_',
            'scout.algolia.id'     => 'APP123',
            'scout.algolia.secret' => 'secret',
        ]);

        $this->assertInstanceOf(WaitingAlgoliaEngine::class, app(EngineManager::class)->engine());
        $this->assertInstanceOf(Algolia4Engine::class, app(EngineManager::class)->engine());
        $this->assertSame('production_players', (new Player)->searchableAs());
    }

    public function test_clearing_waits_for_algolia_to_finish_before_returning(): void
    {
        $client = Mockery::mock(SearchClient::class);
        $client->shouldReceive('clearObjects')->once()->ordered()
            ->with('testing_players')->andReturn(['taskID' => 42, 'updatedAt' => 'now']);
        $client->shouldReceive('waitForTask')->once()->ordered()->with('testing_players', 42);

        (new WaitingAlgoliaEngine($client))->flush(new Player);
    }

    public function test_deleting_waits_for_algolia_to_finish_before_returning(): void
    {
        $players = Player::factory()->count(2)->create();

        $client = Mockery::mock(SearchClient::class);
        $client->shouldReceive('deleteObjects')->once()
            ->with('testing_players', $players->pluck('id')->all(), true);

        (new WaitingAlgoliaEngine($client))->delete($players);
    }

    public function test_tests_never_talk_to_algolia(): void
    {
        $this->assertFalse(SearchIndex::enabled());
        $this->assertInstanceOf(NullEngine::class, app(EngineManager::class)->engine());
    }

    public function test_only_the_name_and_uuid_are_indexed(): void
    {
        $player = Player::factory()->create(['name' => 'Blinky', 'rating' => 1600, 'country_code' => 'fr']);

        $this->assertSame(['id' => $player->id, 'name' => 'Blinky'], $player->toSearchableArray());
        $this->assertSame($player->id, $player->getScoutKey());
    }

    public function test_sync_is_a_no_op_until_algolia_is_configured(): void
    {
        Player::factory()->create();

        $this->artisan('search:sync')
            ->expectsOutputToContain('Search indexing is disabled')
            ->assertSuccessful();

        $this->assertDatabaseCount('search_index_syncs', 0);
    }

    public function test_first_sync_clears_the_index_pushes_settings_and_imports_rated_players(): void
    {
        $engine = $this->fakeAlgolia();

        $rated = Player::factory()->count(3)->create();
        $unrated = Player::factory()->create(['rating' => null]);
        $blacklisted = Player::factory()->create(['user_id' => Player::BLACKLIST[0]]);

        $this->assertSame([], $engine->updates, 'saving models must not sync to Algolia');

        $this->artisan('search:sync')->expectsOutputToContain('full')->assertSuccessful();

        $this->assertSame('flush', $engine->ops[0], 'a full sync starts from an empty index');
        $this->assertEqualsCanonicalizing($rated->pluck('id')->all(), array_keys($engine->index));
        $this->assertArrayNotHasKey($unrated->id, $engine->index);
        $this->assertArrayNotHasKey($blacklisted->id, $engine->index);

        foreach ($engine->sentRecords() as $record) {
            $this->assertSame(['objectID', 'id', 'name'], array_keys($record));
        }

        $this->assertSame([
            'testing_players' => config('scout.algolia.index-settings.' . Player::class),
        ], $engine->settings);
        $this->assertSame(['name', 'unordered(id)'], $engine->settings['testing_players']['searchableAttributes']);
        $this->assertSame(3, Player::query()->whereNotNull('search_indexed_at')->count());
    }

    public function test_later_syncs_only_send_players_that_changed(): void
    {
        $engine = $this->fakeAlgolia();

        Carbon::setTestNow('2026-12-12 09:59:00');
        $unchanged = Player::factory()->create(['name' => 'Unchanged']);
        $renamed = Player::factory()->create(['name' => 'Old name']);

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->artisan('search:sync')->assertSuccessful();

        Carbon::setTestNow('2026-12-12 11:00:00');
        // Bulk upsert, exactly like the daily scrape (no model events fire).
        Player::query()->upsert(
            [['user_id' => $renamed->user_id, 'name' => 'New name', 'country_code' => 'ca', 'rating' => 1500, 'updated_at' => now()]],
            ['user_id'],
            ['name', 'rating', 'updated_at'],
        );
        $newcomer = Player::factory()->create(['name' => 'Newcomer']);

        $engine->resetLog();
        $this->artisan('search:sync')
            ->expectsOutputToContain('incremental')
            ->assertSuccessful();

        $sent = collect($engine->sentRecords())->keyBy('objectID');
        $this->assertEqualsCanonicalizing([$renamed->id, $newcomer->id], $sent->keys()->all());
        $this->assertSame('New name', $engine->index[$renamed->id]['name']);
        $this->assertArrayNotHasKey($unchanged->id, $sent->all());
        $this->assertSame([], $engine->settings, 'settings are only pushed on a full import');
        $this->assertSame(0, $engine->flushes);

        // Nothing changed since: the next run sends nothing (bookkeeping
        // must not make rows look "changed").
        Carbon::setTestNow('2026-12-12 12:00:00');
        $engine->resetLog();
        $this->artisan('search:sync')->assertSuccessful();
        $this->assertSame([], $engine->updates);

        $engine->resetLog();
        $this->artisan('search:sync', ['--fresh' => true])->assertSuccessful();
        $this->assertSame(1, $engine->flushes);
        $this->assertCount(3, $engine->index);
    }

    public function test_only_the_top_rated_players_fit_and_membership_follows_ratings(): void
    {
        $engine = $this->fakeAlgolia();
        config(['scout.algolia.max_records' => 2]);

        Carbon::setTestNow('2026-12-12 09:00:00');
        $low = Player::factory()->create(['rating' => 1000]);
        $mid = Player::factory()->create(['rating' => 1500]);
        $top = Player::factory()->create(['rating' => 2000]);
        $other = Player::factory()->create(['rating' => 1200]);

        Carbon::setTestNow('2026-12-12 10:00:00');
        $this->artisan('search:sync')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$top->id, $mid->id], array_keys($engine->index));
        $this->assertLessThanOrEqual(2, $engine->peak);

        // $low climbs past $mid: $mid must leave the index *before* $low joins.
        Carbon::setTestNow('2026-12-12 11:00:00');
        Player::query()->upsert(
            [['user_id' => $low->user_id, 'name' => $low->name, 'country_code' => 'ca', 'rating' => 2500, 'updated_at' => now()]],
            ['user_id'],
            ['rating', 'updated_at'],
        );

        $engine->resetLog();
        $this->artisan('search:sync')
            ->expectsOutputToContain('incremental')
            ->assertSuccessful();

        $this->assertSame(['delete', 'update'], $engine->ops);
        $this->assertSame([[$mid->id]], $engine->deletes);
        $this->assertEqualsCanonicalizing([$top->id, $low->id], array_keys($engine->index));
        $this->assertLessThanOrEqual(2, $engine->peak, 'never exceeds the record quota');
        $this->assertNull($mid->refresh()->search_indexed_at);
        $this->assertNull($other->refresh()->search_indexed_at);
    }

    public function test_a_full_sync_recovers_from_an_interrupted_import(): void
    {
        $engine = $this->fakeAlgolia();
        config(['scout.algolia.max_records' => 2]);

        $players = Player::factory()->count(3)->create();
        // Leftovers from an import that hit the quota before recording state.
        $engine->index = $players->mapWithKeys(fn ($p) => [$p->id => ['objectID' => $p->id]])->all()
            + ['stale-1' => ['objectID' => 'stale-1'], 'stale-2' => ['objectID' => 'stale-2']];

        $this->artisan('search:sync')->expectsOutputToContain('full')->assertSuccessful();

        $this->assertCount(2, $engine->index);
        $this->assertArrayNotHasKey('stale-1', $engine->index);
    }

    public function test_search_uses_the_index_for_names_and_the_database_for_ids(): void
    {
        $engine = $this->fakeAlgolia();

        $blinky = Player::factory()->create(['name' => 'Blinky', 'rating' => 1600]);
        Player::factory()->create(['name' => 'Blink Unrated', 'rating' => null]);
        Player::factory()->create(['name' => 'Someone else', 'rating' => 1700]);
        $this->artisan('search:sync')->assertSuccessful();
        $this->assertArrayHasKey($blinky->id, $engine->index);

        $this->getJson('search?q=blink')
            ->assertOk()
            ->assertJsonCount(1, 'data.players')
            ->assertJsonPath('data.players.0.id', $blinky->id)
            ->assertJsonPath('data.players.0.rating', 1600);

        $geoguessrId = str_repeat('ab', 12);
        $byId = Player::factory()->create(['user_id' => $geoguessrId, 'name' => 'Zed']);

        $this->getJson("search?q=$geoguessrId")
            ->assertOk()
            ->assertJsonPath('data.players.0.id', $byId->id);

        $this->getJson("search?q={$blinky->id}")
            ->assertOk()
            ->assertJsonPath('data.players.0.id', $blinky->id);
    }

    public function test_players_outside_the_index_are_still_found_via_the_database(): void
    {
        $engine = $this->fakeAlgolia();
        config(['scout.algolia.max_records' => 1]);

        $indexed = Player::factory()->create(['name' => 'Blinky', 'rating' => 1600]);
        $notIndexed = Player::factory()->create(['name' => 'blinkster', 'rating' => 900]);
        $this->artisan('search:sync')->assertSuccessful();

        $this->assertSame([$indexed->id], array_keys($engine->index));

        $this->getJson('search?q=BLINK')
            ->assertOk()
            ->assertJsonCount(2, 'data.players')
            ->assertJsonPath('data.players.0.id', $indexed->id)
            ->assertJsonPath('data.players.1.id', $notIndexed->id);
    }

    public function test_team_search_still_works_alongside_algolia(): void
    {
        $this->fakeAlgolia();

        $a = Player::factory()->create();
        $b = Player::factory()->create();
        $team = Team::factory()->create(['name' => 'REPEAT FARMERS', 'player_a' => $a->user_id, 'player_b' => $b->user_id]);

        $this->getJson('search?q=REPEAT')
            ->assertOk()
            ->assertJsonPath('data.teams.0.id', $team->id);
    }

    public function test_sync_is_scheduled_hourly(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'search:sync'));

        $this->assertNotNull($event);
        $this->assertSame('0 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
