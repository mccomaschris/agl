<?php

use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use App\Models\Year;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->year = Year::factory()->create(['active' => true]);
    $this->teams = Team::where('year_id', $this->year->id)->orderBy('id')->get();
    view()->share('activeYear', $this->year);

    foreach ($this->teams as $team) {
        foreach (range(1, 4) as $position) {
            $user = User::factory()->create(['name' => "Member {$team->name}-{$position}"]);
            $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $team->id, 'position' => $position, 'user_id' => $user->id]);
            Score::create(['player_id' => $player->id, 'score_type' => 'season_avg', 'foreign_key' => $this->year->id]);
        }
    }

    $this->addWeek = fn (int $order) => Week::factory()->create([
        'year_id' => $this->year->id,
        'week_order' => $order,
        'week_date' => now()->addWeeks($order)->toDateString(),
        'a_first_id' => $this->teams[0]->id, 'a_second_id' => $this->teams[1]->id,
        'b_first_id' => $this->teams[2]->id, 'b_second_id' => $this->teams[3]->id,
        'c_first_id' => $this->teams[4]->id, 'c_second_id' => $this->teams[5]->id,
    ]);
});

function queriesRunBy(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();

    return count(DB::getQueryLog());
}

it('shows each position\'s original player in the schedule in a fixed number of queries', function () {
    ($this->addWeek)(1);
    Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->teams[0]->id, 'position' => 1, 'user_id' => User::factory()->create(['name' => 'Later Substitute'])->id]);

    $oneWeek = queriesRunBy(fn () => $this->get(route('schedule', $this->year))
        ->assertOk()
        ->assertSee('Member 1-1')
        ->assertSee('Member 6-4')
        ->assertDontSee('Later Substitute'));

    ($this->addWeek)(2);
    ($this->addWeek)(3);

    expect(queriesRunBy(fn () => $this->get(route('schedule', $this->year))->assertOk()))->toBe($oneWeek)
        ->and($oneWeek)->toBeLessThan(20);
});

it('loads team stats in the same number of queries however many weeks have scores', function () {
    $scoreWeek = function (int $order) {
        $week = ($this->addWeek)($order);

        foreach (Player::all() as $player) {
            Score::factory()->create(['player_id' => $player->id, 'foreign_key' => $week->id]);
        }
    };

    $scoreWeek(1);
    $oneWeek = queriesRunBy(fn () => Livewire::test('team-stats.show', ['year' => $this->year])->assertSee('Member 3-2'));

    $scoreWeek(2);
    $scoreWeek(3);

    expect(queriesRunBy(fn () => Livewire::test('team-stats.show', ['year' => $this->year])))->toBe($oneWeek)
        ->and(queriesRunBy(fn () => Livewire::test('group-stats.show', ['year' => $this->year])))->toBeLessThan(40);
});
