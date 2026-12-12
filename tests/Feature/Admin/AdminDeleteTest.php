<?php

use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use App\Models\Year;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->year = Year::factory()->create();
    $this->team = Team::factory()->create(['year_id' => $this->year->id]);
});

function unplayedScore(Player $player, Week $week): Score
{
    return Score::factory()->create([
        'player_id' => $player->id,
        'foreign_key' => $week->id,
        'gross' => 0,
        'absent' => false,
    ]);
}

it('deletes an unplayed week and its empty scores without touching the year that shares its id', function () {
    $week = Week::factory()->create(['year_id' => $this->year->id]);
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);
    $score = unplayedScore($player, $week);
    $week->winners()->attach($player->id);

    expect($week->id)->toBe($this->year->id);

    Livewire::actingAs($this->admin)->test('admin.weeks.index')->call('remove', $week->id);

    expect(Week::find($week->id))->toBeNull()
        ->and(Score::find($score->id))->toBeNull()
        ->and($week->winners()->count())->toBe(0)
        ->and(Year::find($this->year->id))->not->toBeNull();
});

it('keeps a week that has scores entered', function (array $entered) {
    $week = Week::factory()->create(['year_id' => $this->year->id]);
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);
    unplayedScore($player, $week);
    $played = Score::factory()->create(['player_id' => $player->id, 'foreign_key' => $week->id, ...$entered]);

    Livewire::actingAs($this->admin)->test('admin.weeks.index')->call('remove', $week->id);

    expect(Week::find($week->id))->not->toBeNull()
        ->and(Score::where('foreign_key', $week->id)->count())->toBe(2)
        ->and(Score::find($played->id))->not->toBeNull();
})->with([
    'with strokes' => [['gross' => 41, 'absent' => false]],
    'marked absent' => [['gross' => 0, 'absent' => true]],
]);

it('keeps a year that has weeks or players', function (string $attached) {
    $attached === 'week'
        ? Week::factory()->create(['year_id' => $this->year->id])
        : Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);

    Livewire::actingAs($this->admin)->test('admin.years.index')->call('remove', $this->year->id);

    expect(Year::find($this->year->id))->not->toBeNull()
        ->and(Team::where('year_id', $this->year->id)->exists())->toBeTrue();
})->with(['week', 'player']);

it('deletes a year with no weeks or players along with its empty teams', function () {
    $emptyYear = Year::factory()->create();

    Livewire::actingAs($this->admin)->test('admin.years.index')->call('remove', $emptyYear->id);

    expect(Year::find($emptyYear->id))->toBeNull()
        ->and(Team::where('year_id', $emptyYear->id)->exists())->toBeFalse()
        ->and(Year::find($this->year->id))->not->toBeNull();
});

it('keeps a user who has played in the league', function () {
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);

    Livewire::actingAs($this->admin)->test('admin.users.index')->call('remove', $player->user_id);

    expect(User::find($player->user_id))->not->toBeNull();
});

it('deletes a user who never played', function () {
    $user = User::factory()->create();

    Livewire::actingAs($this->admin)->test('admin.users.index')->call('remove', $user->id);

    expect(User::find($user->id))->toBeNull();
});

it('removes an unplayed player and their empty scores from the user page', function () {
    $week = Week::factory()->create(['year_id' => $this->year->id]);
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);
    $score = unplayedScore($player, $week);

    Livewire::actingAs($this->admin)
        ->test('admin.users.show', ['user' => $player->user])
        ->call('remove', $player->id);

    expect(Player::find($player->id))->toBeNull()
        ->and(Score::find($score->id))->toBeNull()
        ->and(User::find($player->user_id))->not->toBeNull();
});

it('keeps a player who has scores entered', function () {
    $week = Week::factory()->create(['year_id' => $this->year->id]);
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);
    Score::factory()->create(['player_id' => $player->id, 'foreign_key' => $week->id, 'gross' => 39]);

    Livewire::actingAs($this->admin)
        ->test('admin.users.show', ['user' => $player->user])
        ->call('remove', $player->id);

    expect(Player::find($player->id))->not->toBeNull();
});

it('only removes players that belong to the user being viewed', function () {
    $player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id]);
    $otherUser = User::factory()->create();

    Livewire::actingAs($this->admin)
        ->test('admin.users.show', ['user' => $otherUser])
        ->call('remove', $player->id)
        ->assertNotFound();

    expect(Player::find($player->id))->not->toBeNull();
});
