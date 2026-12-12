<?php

namespace Tests\Feature;

use App\Models\EloSnapshot;
use App\Models\Player;
use App\Models\RatingChange;
use App\Models\Team;
use App\Services\PreResetRatings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PreResetRatingsTest extends TestCase
{
    use RefreshDatabase;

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

    private function change(Player|Team $rateable, int $rating, string $at, string $type = RatingChange::TYPE_OVERALL): void
    {
        $change = $rateable->ratingChanges()->create(['rating' => $rating, 'type' => $type]);
        $change->forceFill(['created_at' => Carbon::parse($at)])->save();
    }

    /**
     * Player whose rating history straddles the reset: 1800 going into it,
     * then reset down to 1100 afterwards.
     */
    private function playerWhoPlayedThroughTheReset(array $attributes = []): Player
    {
        Carbon::setTestNow('2026-06-01 12:00:00');
        $player = Player::factory()->create(['rating' => 1500, ...$attributes]);

        $this->change($player, 1700, '2026-06-20 12:00:00');
        $this->change($player, 1800, '2026-06-28 23:59:59');
        $this->change($player, 1650, '2026-06-28 10:00:00', RatingChange::TYPE_MOVING);
        $this->change($player, 1100, '2026-06-29 00:00:00');
        $this->change($player, 1150, '2026-07-02 12:00:00');
        $this->change($player, 900, '2026-07-02 12:00:00', RatingChange::TYPE_MOVING);

        $player->forceFill(['rating' => 1150, 'moving_rating' => 900])->saveQuietly();

        return $player;
    }

    public function test_backfill_freezes_the_latest_rating_before_the_cutoff_per_type(): void
    {
        $player = $this->playerWhoPlayedThroughTheReset();

        Carbon::setTestNow('2026-07-05 12:00:00');
        $newcomer = Player::factory()->create(['rating' => 1300]);

        $counts = PreResetRatings::backfill();

        $player->refresh();
        $this->assertSame(1800, $player->pre_reset_rating);
        $this->assertSame(1650, $player->pre_reset_moving_rating);
        $this->assertNull($player->pre_reset_no_move_rating);
        $this->assertSame(1150, $player->rating, 'live rating is untouched');

        $this->assertNull($newcomer->refresh()->pre_reset_rating, 'players first seen after the reset have no pre-reset rating');
        $this->assertSame(1, $counts['players.pre_reset_rating']);
    }

    public function test_backfill_is_idempotent_and_covers_teams(): void
    {
        Carbon::setTestNow('2026-06-10 12:00:00');
        $team = Team::factory()->create([
            'rating'   => 1400,
            'player_a' => Player::factory()->create()->user_id,
            'player_b' => Player::factory()->create()->user_id,
        ]);
        $this->change($team, 1600, '2026-06-25 12:00:00');
        $this->change($team, 1000, '2026-07-01 12:00:00');

        PreResetRatings::backfill();
        PreResetRatings::backfill();

        $this->assertSame(1600, $team->refresh()->pre_reset_rating);
    }

    public function test_the_backfill_command_reports_counts(): void
    {
        $this->playerWhoPlayedThroughTheReset();

        $this->artisan('ratings:backfill-pre-reset')
            ->expectsOutputToContain('players.pre_reset_rating')
            ->assertSuccessful();
    }

    public function test_players_endpoint_serves_the_pre_reset_leaderboard(): void
    {
        $resetVeteran = $this->playerWhoPlayedThroughTheReset(['name' => 'Veteran']);

        // Quit before the reset: excluded from the current board, but part of history.
        Carbon::setTestNow('2026-06-15 12:00:00');
        $retired = Player::factory()->create(['name' => 'Retired', 'rating' => 2000]);

        // Only ever played after the reset.
        Carbon::setTestNow('2026-07-03 12:00:00');
        $newcomer = Player::factory()->create(['name' => 'Newcomer', 'rating' => 1200]);

        PreResetRatings::backfill();
        Carbon::setTestNow('2026-07-05 12:00:00');

        $this->getJson('players?era=pre_reset')
            ->assertSuccessful()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $retired->id)
            ->assertJsonPath('data.0.rating', 2000)
            ->assertJsonPath('data.1.id', $resetVeteran->id)
            ->assertJsonPath('data.1.rating', 1800)
            ->assertJsonPath('data.1.moving_rating', 1650)
            ->assertJsonMissing(['id' => $newcomer->id]);

        // The default (current) board is unchanged: post-reset players with live ratings.
        $this->getJson('players')
            ->assertSuccessful()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newcomer->id)
            ->assertJsonPath('data.1.id', $resetVeteran->id)
            ->assertJsonPath('data.1.rating', 1150)
            ->assertJsonMissing(['id' => $retired->id]);
    }

    public function test_pre_reset_leaderboard_supports_game_type_and_active_filters(): void
    {
        $veteran = $this->playerWhoPlayedThroughTheReset();

        // Last played well over a week before the reset.
        Carbon::setTestNow('2026-05-01 12:00:00');
        $lapsed = Player::factory()->create(['rating' => 2100]);

        PreResetRatings::backfill();
        Carbon::setTestNow('2026-07-05 12:00:00');

        $this->getJson('players?era=pre_reset&game_type=moving')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $veteran->id)
            ->assertJsonPath('data.0.moving_rating', 1650);

        $this->getJson('players?era=pre_reset&active=1')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $veteran->id);

        $this->getJson('players?era=pre_reset&order=asc')
            ->assertJsonPath('data.0.id', $veteran->id)
            ->assertJsonPath('data.1.id', $lapsed->id);
    }

    public function test_teams_endpoint_serves_the_pre_reset_leaderboard(): void
    {
        $a = Player::factory()->create();
        $b = Player::factory()->create();

        Carbon::setTestNow('2026-06-10 12:00:00');
        $oldTeam = Team::factory()->create(['rating' => 1900, 'player_a' => $a->user_id, 'player_b' => $b->user_id]);
        $bothTeam = Team::factory()->create(['rating' => 1500, 'player_a' => $b->user_id, 'player_b' => $a->user_id]);
        $this->change($bothTeam, 1300, '2026-07-01 12:00:00');

        PreResetRatings::backfill();
        Carbon::setTestNow('2026-07-05 12:00:00');

        $this->getJson('teams?era=pre_reset&order=desc')
            ->assertSuccessful()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $oldTeam->id)
            ->assertJsonPath('data.0.rating', 1900)
            ->assertJsonPath('data.1.id', $bothTeam->id)
            ->assertJsonPath('data.1.rating', 1500);

        $this->getJson('teams?order=desc')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bothTeam->id);
    }

    public function test_invalid_era_is_rejected(): void
    {
        $this->getJson('players?era=yesterday')->assertUnprocessable();
        $this->getJson('teams?era=yesterday')->assertUnprocessable();
    }

    public function test_snapshot_endpoint_includes_percentile_snapshots(): void
    {
        $date = Carbon::parse('2026-06-20');

        foreach (['solo', 'team'] as $gamemode) {
            EloSnapshot::factory()->create(['date' => $date, 'gamemode' => $gamemode, 'type' => EloSnapshot::TYPE_ELO_RANGE]);
        }
        $percentile = EloSnapshot::factory()->create([
            'date' => $date, 'gamemode' => 'solo', 'type' => EloSnapshot::TYPE_PERCENTILE, 'n' => 42,
        ]);

        $this->getJson('snapshots?date=2026-06-20')
            ->assertOk()
            ->assertJsonPath('data.solo.type', EloSnapshot::TYPE_ELO_RANGE)
            ->assertJsonPath('data.solo_percentile.n', 42)
            ->assertJsonPath('data.solo_percentile.buckets', json_decode($percentile->buckets, true))
            ->assertJsonPath('data.team_percentile', null);
    }

    public function test_homepage_exposes_the_reset_date(): void
    {
        // CI doesn't build frontend assets, so there's no Vite manifest.
        $this->withoutVite();

        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('rating_reset_date', '2026-06-29'));
    }
}
