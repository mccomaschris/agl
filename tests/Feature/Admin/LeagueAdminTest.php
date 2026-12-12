<?php

use App\Models\EventResult;
use App\Models\Note;
use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use App\Models\Year;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->year = Year::factory()->create(['active' => true]);
    $this->team = Team::where('year_id', $this->year->id)->orderBy('id')->first();
    $this->player = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 1, 'hc_first' => 4, 'hc_current' => 4, 'substitute' => 0]);
});

function seasonWeek(int $order, string $date): Week
{
    return Week::factory()->create(['year_id' => test()->year->id, 'week_order' => $order, 'week_date' => $date]);
}

it('sets the starting and current handicap before the season starts', function () {
    seasonWeek(1, now()->addWeek()->toDateString());

    Livewire::actingAs($this->admin)
        ->test('admin.players.player', ['player' => $this->player])
        ->set('hc_first', 7)
        ->call('update')
        ->assertHasNoErrors();

    expect($this->player->fresh()->only('hc_first', 'hc_current'))->toBe(['hc_first' => 7, 'hc_current' => 7]);
});

it('renames a team, marks it champion, and refreshes the cached champions list', function () {
    Cache::forever('team_champions', 'stale');

    Livewire::actingAs($this->admin)
        ->test('admin.teams.team', ['team' => $this->team])
        ->set('name', 'Eagles')
        ->set('champions', true)
        ->call('update')
        ->assertHasNoErrors();

    expect($this->team->fresh()->name)->toBe('Eagles')
        ->and((bool) $this->team->fresh()->champions)->toBeTrue()
        ->and(Cache::has('team_champions'))->toBeFalse();
});

it('creates score rows for a new week, carrying a substitute forward from the week before', function () {
    $earlier = seasonWeek(1, '2026-04-16');
    $sub = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 1]);
    Score::factory()->create(['player_id' => $sub->id, 'foreign_key' => $earlier->id, 'gross' => 0]);

    Livewire::actingAs($this->admin)
        ->test('admin.weeks.index')
        ->set('year_id', $this->year->id)
        ->set('week_order', 2)
        ->set('week_date', '2026-04-23')
        ->set('side_games', 'Pin')
        ->set(['a_first_id' => $this->team->id, 'a_second_id' => $this->team->id, 'b_first_id' => $this->team->id, 'b_second_id' => $this->team->id, 'c_first_id' => $this->team->id, 'c_second_id' => $this->team->id])
        ->call('save')
        ->assertHasNoErrors();

    $newWeek = Week::where('week_order', 2)->sole();

    expect(Score::where('foreign_key', $newWeek->id)->where('score_type', 'weekly_score')->pluck('player_id')->all())->toBe([$sub->id]);
});

it('pushes a rained-out week and every later week back seven days', function () {
    $before = seasonWeek(1, '2026-04-16');
    $rainedOut = seasonWeek(2, '2026-04-23');
    $after = seasonWeek(3, '2026-04-30');

    Livewire::actingAs($this->admin)->test('admin.weeks.index')->call('pushBack', $rainedOut->id);

    expect($before->fresh()->week_date->toDateString())->toBe('2026-04-16')
        ->and($rainedOut->fresh()->week_date->toDateString())->toBe('2026-04-30')
        ->and($after->fresh()->week_date->toDateString())->toBe('2026-05-07');
});

it('will not push back a week that has scores entered', function () {
    $week = seasonWeek(1, '2026-04-16');
    Score::factory()->create(['player_id' => $this->player->id, 'foreign_key' => $week->id, 'gross' => 40]);

    Livewire::actingAs($this->admin)->test('admin.weeks.index')->call('pushBack', $week->id);

    expect($week->fresh()->week_date->toDateString())->toBe('2026-04-16');
});

it('adds, hides, and deletes a player note', function () {
    $component = Livewire::actingAs($this->admin)
        ->test('admin.players.player', ['player' => $this->player])
        ->set('newNote', 'Out two weeks for surgery')
        ->call('addNote');

    $note = Note::where('player_id', $this->player->id)->sole();
    expect($note->note)->toBe('Out two weeks for surgery')->and((bool) $note->active)->toBeTrue();

    $component->call('toggleNote', $note->id);
    expect((bool) $note->fresh()->active)->toBeFalse();

    $component->call('deleteNote', $note->id);
    expect(Note::find($note->id))->toBeNull();
});

it('will not change another player\'s note', function () {
    $other = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 2]);
    $note = Note::create(['player_id' => $other->id, 'note' => 'Keep', 'active' => true]);

    Livewire::actingAs($this->admin)
        ->test('admin.players.player', ['player' => $this->player])
        ->call('deleteNote', $note->id)
        ->assertNotFound();

    expect(Note::find($note->id))->not->toBeNull();
});

it('charges members full dues and substitutes per week covered, and saves payments', function () {
    $weeks = collect(range(1, 4))->map(fn (int $order) => seasonWeek($order, "2026-05-0{$order}"));
    $sub = Player::factory()->create(['year_id' => $this->year->id, 'team_id' => $this->team->id, 'position' => 1]);
    foreach ($weeks->take(3) as $week) {
        Score::factory()->create(['player_id' => $sub->id, 'foreign_key' => $week->id, 'gross' => 40, 'absent' => false]);
    }

    $component = Livewire::actingAs($this->admin)
        ->test('admin.dues.index')
        ->set("paid.{$sub->id}", '10.50')
        ->call('savePaid', $sub->id);

    $rows = $component->viewData('rows')->keyBy(fn ($row) => $row['player']->id);

    expect($rows[$this->player->id]['owed'])->toBe(70)
        ->and($rows[$sub->id]['owed'])->toBe(10.5)
        ->and($rows[$sub->id]['played'])->toBe(3)
        ->and($rows[$sub->id]['balance'])->toEqual(0)
        ->and((float) $sub->fresh()->dues_paid)->toBe(10.5);
});

it('records an event result for a player in the season', function () {
    Livewire::actingAs($this->admin)
        ->test('admin.results.index')
        ->set('event', 'individual_championship')
        ->set('place', 1)
        ->set('user_id', $this->player->user_id)
        ->set('score', 71)
        ->set('payout', 150)
        ->call('save')
        ->assertHasNoErrors();

    $result = EventResult::sole();

    expect($result->only('year_id', 'event', 'place', 'user_id'))->toBe([
        'year_id' => $this->year->id,
        'event' => 'individual_championship',
        'place' => 1,
        'user_id' => $this->player->user_id,
    ])->and((float) $result->payout)->toBe(150.0);
});

it('requires a result to name a player or team from that season', function () {
    $outsider = User::factory()->create();

    Livewire::actingAs($this->admin)
        ->test('admin.results.index')
        ->call('save')
        ->assertHasErrors('user_id')
        ->set('user_id', $outsider->id)
        ->call('save')
        ->assertHasErrors('user_id');

    expect(EventResult::count())->toBe(0);
});
