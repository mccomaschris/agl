<?php

use App\Jobs\UpdateHandicaps;
use App\Jobs\UpdatePlayerStats;
use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use App\Models\Year;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->year = Year::factory()->create(['active' => true]);
    [$this->team, $this->opponentTeam] = Team::where('year_id', $this->year->id)->orderBy('id')->take(2)->get()->all();

    $this->weeks = collect(range(1, 10))->map(fn (int $order) => Week::factory()->create([
        'year_id' => $this->year->id,
        'week_order' => $order,
        'week_date' => now()->subWeeks(11 - $order)->toDateString(),
        'a_first_id' => $this->team->id,
        'a_second_id' => $this->opponentTeam->id,
    ]));

    Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 1]);

    $this->member = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 2, 'hc_first' => 4]);
    $this->opponent = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->opponentTeam->id, 'position' => 2, 'hc_first' => 6]);

    foreach ([$this->member, $this->opponent] as $player) {
        foreach ($this->weeks as $week) {
            Score::factory()->create(['player_id' => $player->id, 'foreign_key' => $week->id, 'gross' => 0, 'points' => 0, 'absent' => false]);
        }

        foreach (['qtr_1_avg', 'qtr_2_avg', 'qtr_3_avg', 'qtr_4_avg', 'season_avg'] as $scoreType) {
            Score::create(['player_id' => $player->id, 'score_type' => $scoreType, 'foreign_key' => $this->year->id]);
        }
    }

    $this->subUser = User::factory()->create();
});

function addSubstitute(array $overrides = [])
{
    return Livewire::actingAs(test()->admin)
        ->test('admin.teams.team', ['team' => test()->team])
        ->call('startSubstitute')
        ->set('sub_position', 2)
        ->set('sub_user_id', $overrides['user'] ?? test()->subUser->id)
        ->set('sub_handicap', 9)
        ->set('sub_first_week_id', $overrides['first'] ?? test()->weeks[5]->id)
        ->set('sub_last_week_id', $overrides['last'] ?? '')
        ->call('addSubstitute');
}

it('gives the substitute his own player and moves only the weeks in the range', function () {
    addSubstitute(['last' => $this->weeks[7]->id])->assertHasNoErrors();

    $sub = Player::where('user_id', $this->subUser->id)->sole();

    expect($sub->team_id)->toBe($this->team->id)
        ->and($sub->position)->toBe(2)
        ->and($sub->hc_first)->toBe(9)
        ->and(Score::where('player_id', $sub->id)->where('score_type', 'weekly_score')->with('week')->get()->pluck('week.week_order')->sort()->values()->all())->toBe([6, 7, 8])
        ->and(Score::where('player_id', $this->member->id)->where('score_type', 'weekly_score')->count())->toBe(7)
        ->and(Score::where('player_id', $sub->id)->where('score_type', 'season_avg')->exists())->toBeTrue();
});

it('makes the substitute the opponent in his weeks and the member in the others', function () {
    addSubstitute(['last' => $this->weeks[7]->id]);
    $sub = Player::where('user_id', $this->subUser->id)->sole();

    $opponentScore = fn (Week $week) => Score::where('player_id', $this->opponent->id)->where('foreign_key', $week->id)->first();

    expect($opponentScore($this->weeks[6])->opponent()->id)->toBe($sub->id)
        ->and($opponentScore($this->weeks[8])->opponent()->id)->toBe($this->member->id)
        ->and($this->team->fresh()->twoPlayer->id)->toBe($this->member->id);
});

it('refuses a range that already has a score entered', function () {
    Score::where('player_id', $this->member->id)->where('foreign_key', $this->weeks[6]->id)->update(['gross' => 42]);

    addSubstitute()->assertHasErrors('sub_first_week_id');

    expect(Player::where('user_id', $this->subUser->id)->exists())->toBeFalse()
        ->and(Score::where('player_id', $this->member->id)->where('score_type', 'weekly_score')->count())->toBe(10);
});

it('refuses someone who already plays this season', function () {
    addSubstitute(['user' => $this->opponent->user_id])->assertHasErrors('sub_user_id');

    expect(Player::where('user_id', $this->opponent->user_id)->count())->toBe(1);
});

it('refuses a last week before the first week', function () {
    addSubstitute(['first' => $this->weeks[7]->id, 'last' => $this->weeks[5]->id])->assertHasErrors('sub_last_week_id');

    expect(Player::where('user_id', $this->subUser->id)->exists())->toBeFalse();
});

it('adds the member and substitute points together for the team', function () {
    addSubstitute();
    $sub = Player::where('user_id', $this->subUser->id)->sole();

    Score::where('player_id', $this->member->id)->where('foreign_key', $this->weeks[0]->id)->update(['gross' => 40, 'points' => 2]);
    Score::where('player_id', $sub->id)->where('foreign_key', $this->weeks[6]->id)->update(['gross' => 41, 'points' => 1]);

    (new UpdatePlayerStats($this->member))->handle();
    (new UpdatePlayerStats($sub))->handle();

    expect($this->team->fresh()->p2_points)->toBe(3)
        ->and($this->team->fresh()->points)->toBe(3);
});

it('leaves the substitute out of individual and handicap rankings', function () {
    addSubstitute();
    $sub = Player::where('user_id', $this->subUser->id)->sole();

    Score::where('player_id', $this->member->id)->where('foreign_key', $this->weeks[0]->id)->update(['gross' => 44, 'points' => 1]);
    Score::where('player_id', $sub->id)->where('foreign_key', $this->weeks[6]->id)->update(['gross' => 36, 'points' => 2]);

    foreach ([$this->member, $sub] as $player) {
        (new UpdatePlayerStats($player->fresh()))->handle();
        (new UpdateHandicaps($player->fresh()))->handle();
    }

    $sub->refresh();

    expect($sub->points)->toBe(2)
        ->and([$sub->points_rank, $sub->wins_rank, $sub->hc_full_rank, $sub->hc_ten_rank])->toBe([0, 0, 0, 0])
        ->and($this->member->fresh()->points_rank)->toBe(1)
        ->and($this->member->fresh()->hc_full_rank)->toBeGreaterThan(0)
        ->and($this->year->playerStandings()->pluck('id'))->not->toContain($sub->id)
        ->and($this->year->playerStandings()->pluck('id'))->toContain($this->member->id);
});

it('keeps the substitute starting handicap until the first update after he joins', function () {
    addSubstitute();
    $sub = Player::where('user_id', $this->subUser->id)->sole();

    foreach ([6, 7, 8] as $index) {
        Score::where('player_id', $sub->id)->where('foreign_key', $this->weeks[$index]->id)->update(['gross' => 40]);
    }

    (new UpdateHandicaps($sub->fresh()))->handle();

    expect($sub->fresh()->hc_second)->toBe(9)
        ->and($sub->fresh()->hc_third)->toBe(3);
});
