<?php

use App\Jobs\UpdateRoundStats;
use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use App\Models\Year;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $year = Year::factory()->create(['active' => true]);
    [$teamA, $teamB] = Team::where('year_id', $year->id)->orderBy('id')->take(2)->get()->all();

    $this->week = Week::factory()->create([
        'year_id' => $year->id,
        'week_order' => 3,
        'a_first_id' => $teamA->id,
        'a_second_id' => $teamB->id,
    ]);

    $row = function (Team $team, int $position, int $handicap, int $hole, bool $absent = false) use ($year) {
        $player = Player::factory()->create(['year_id' => $year->id, 'team_id' => $team->id, 'position' => $position, 'hc_first' => $handicap]);

        return Score::factory()->create([
            'player_id' => $player->id,
            'foreign_key' => $this->week->id,
            'absent' => $absent,
            ...collect(range(1, 9))->mapWithKeys(fn ($i) => ["hole_$i" => $absent ? 0 : $hole])->all(),
        ]);
    };

    $this->a1 = $row($teamA, 1, 5, 5);
    $this->a2 = $row($teamA, 2, 9, 5);
    $this->b1 = $row($teamB, 1, 3, 0, absent: true);
    $this->b2 = $row($teamB, 2, 1, 4);
});

function scoreRow(Score $score)
{
    return Livewire::actingAs(test()->admin)->test('admin.scores.score', ['scoreId' => $score->id, 'isOdd' => true]);
}

it('gives strokes on the hardest holes and caps a hole at two over the opponent before deciding it', function () {
    $results = Score::holeResults([5, 4, 5, 5, 0, 4, 5, 5, 8], [4, 4, 4, 4, 4, 4, 4, 4, 4], 10, 0);

    expect(array_column($results, 'strokes'))->toBe([1, 1, 1, 1, 1, 1, 1, 1, 2])
        ->and(array_column($results, 'result'))->toBe(['halved', 'won', 'halved', 'halved', null, 'won', 'halved', 'halved', 'halved'])
        ->and($results[8]['overMax'])->toBeTrue()
        ->and($results[8]['max'])->toBe(6)
        ->and(array_column(Score::holeResults(array_fill(0, 9, 5), array_fill(0, 9, 5), 4, 0), 'strokes'))->toBe([0, 1, 0, 1, 1, 0, 0, 0, 1]);
});

it('plays the opponent\'s partner when the opponent is absent', function () {
    $component = scoreRow($this->a1);

    expect($component->viewData('status'))->toBe('stand-in')
        ->and($component->viewData('against')['name'])->toBe($this->b2->player->user->name)
        ->and(array_column($component->viewData('results'), 'result'))->toBe(['lost', 'halved', 'lost', 'halved', 'halved', 'lost', 'lost', 'lost', 'halved']);

    $component->call('standInChanged', holes: array_fill(0, 9, 0), absent: true, handicap: 1);

    expect($component->viewData('status'))->toBe('opponents-absent')
        ->and($component->viewData('results'))->toBeNull();
});

it('scores a substitute with the handicap he played with', function () {
    Queue::fake();

    $component = scoreRow($this->a2)
        ->set('substitute_id', true)
        ->set('substitute_handicap', 1)
        ->assertDispatched("score-row-changed.{$this->a2->id}", handicap: 1);

    expect(array_column($component->viewData('results'), 'strokes'))->toBe(array_fill(0, 9, 0));

    $component->call('save');
    $score = $this->a2->fresh();
    (new UpdateRoundStats($score))->handle();

    expect($score->substitute_handicap)->toBe(1)
        ->and((int) $score->fresh()->net)->toBe(44)
        ->and(scoreRow($this->b2)->get('opponent')['handicap'])->toBe(1);

    scoreRow($this->a2)->set('substitute_id', false)->call('save');

    expect($this->a2->fresh()->substitute_handicap)->toBeNull();
});
