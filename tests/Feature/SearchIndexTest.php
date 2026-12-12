<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Team;
use App\Search\SearchIndex;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Algolia4Engine;
use Laravel\Scout\Engines\NullEngine;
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

        $this->assertInstanceOf(Algolia4Engine::class, app(EngineManager::class)->engine());
        $this->assertSame('production_players', (new Player)->searchableAs());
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

    public function test_first_sync_pushes_settings_and_imports_every_rated_player(): void
    {
        $engine = $this->fakeAlgolia();

        $rated = Player::factory()->count(3)->create();
        $unrated = Player::factory()->create(['rating' => null]);
        $blacklisted = Player::factory()->create(['user_id' => Player::BLACKLIST[0]]);

        $this->assertSame([], $engine->updates, 'saving models must not sync to Algolia');

        $this->artisan('search:sync')->assertSuccessful();

        $sentIds = collect($engine->sentRecords())->pluck('objectID')->sort()->values()->all();
        $this->assertSame($rated->pluck('id')->sort()->values()->all(), $sentIds);
        $this->assertNotContains($unrated->id, $sentIds);
        $this->assertNotContains($blacklisted->id, $sentIds);

        foreach ($engine->sentRecords() as $record) {
            $this->assertSame(['objectID', 'id', 'name'], array_keys($record));
        }

        $this->assertSame([
            'testing_players' => config('scout.algolia.index-settings.' . Player::class),
        ], $engine->settings);
        $this->assertSame(['name', 'unordered(id)'], $engine->settings['testing_players']['searchableAttributes']);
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

        $engine->updates = [];
        $engine->settings = [];
        $this->artisan('search:sync')
            ->expectsOutputToContain('incremental')
            ->assertSuccessful();

        $sent = collect($engine->sentRecords())->keyBy('objectID');
        $this->assertEqualsCanonicalizing([$renamed->id, $newcomer->id], $sent->keys()->all());
        $this->assertSame('New name', $sent[$renamed->id]['name']);
        $this->assertArrayNotHasKey($unchanged->id, $sent->all());
        $this->assertSame([], $engine->settings, 'settings are only pushed on a full import');

        $engine->updates = [];
        $this->artisan('search:sync', ['--fresh' => true])->assertSuccessful();
        $this->assertCount(3, $engine->sentRecords());
    }

    public function test_search_uses_the_index_for_names_and_the_database_for_ids(): void
    {
        $this->fakeAlgolia();

        $blinky = Player::factory()->create(['name' => 'Blinky', 'rating' => 1600]);
        Player::factory()->create(['name' => 'Blink Unrated', 'rating' => null]);
        Player::factory()->create(['name' => 'Someone else', 'rating' => 1700]);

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
