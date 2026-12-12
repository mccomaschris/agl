<?php

use App\Jobs\UpdateHandicaps;
use App\Jobs\UpdatePlayerStats;
use App\Jobs\UpdateRoundStats;
use App\Models\Player;
use App\Models\Score;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public $scoreId;

    public $isOdd;

    public Score $score;

    public $gross;

    public $memberHandicap = 0;

    public int $opponentScoreId = 0;

    public int $standInScoreId = 0;

    /**
     * The opponent's row, or null when nobody holds that spot.
     *
     * @var array{name: string, holes: list<int>, absent: bool, handicap: int}|null
     */
    public ?array $opponent = null;

    /**
     * The opponent's partner, who plays this player when the opponent is absent.
     *
     * @var array{name: string, holes: list<int>, absent: bool, handicap: int}|null
     */
    public ?array $standIn = null;

    #[Validate('integer|nullable')]
    public $absent;

    #[Validate('integer|nullable')]
    public $weekly_winner;

    #[Validate('integer|nullable')]
    public $substitute_id;

    #[Validate('integer|nullable')]
    public $substitute_handicap;

    #[Validate('integer|nullable')]
    public $hole_1;

    #[Validate('integer|nullable')]
    public $hole_2;

    #[Validate('integer|nullable')]
    public $hole_3;

    #[Validate('integer|nullable')]
    public $hole_4;

    #[Validate('integer|nullable')]
    public $hole_5;

    #[Validate('integer|nullable')]
    public $hole_6;

    #[Validate('integer|nullable')]
    public $hole_7;

    #[Validate('integer|nullable')]
    public $hole_8;

    #[Validate('integer|nullable')]
    public $hole_9;

    #[Validate('integer|nullable')]
    public $points;

    public function mount($scoreId, $isOdd)
    {
        $this->score = Score::find($scoreId);
        $this->isOdd = $isOdd;

        $this->absent = (bool) $this->score->absent;
        $this->weekly_winner = (bool) $this->score->weekly_winner;
        $this->substitute_id = (bool) $this->score->substitute_id;
        $this->substitute_handicap = $this->score->substitute_handicap;
        $this->hole_1 = intval($this->score->hole_1);
        $this->hole_2 = intval($this->score->hole_2);
        $this->hole_3 = intval($this->score->hole_3);
        $this->hole_4 = intval($this->score->hole_4);
        $this->hole_5 = intval($this->score->hole_5);
        $this->hole_6 = intval($this->score->hole_6);
        $this->hole_7 = intval($this->score->hole_7);
        $this->hole_8 = intval($this->score->hole_8);
        $this->hole_9 = intval($this->score->hole_9);
        $this->points = intval($this->score->points);

        $this->memberHandicap = $this->score->memberHandicap();

        $opponentPlayer = $this->score->opponent();

        if ($opponentPlayer) {
            $partnerPosition = $opponentPlayer->position % 2 ? $opponentPlayer->position + 1 : $opponentPlayer->position - 1;
            $partner = $this->score->week->playerFor($opponentPlayer->team_id, $partnerPosition);

            $opponentScore = $this->weekScoreFor($opponentPlayer);
            $standInScore = $partner ? $this->weekScoreFor($partner) : null;

            $this->opponentScoreId = (int) $opponentScore?->id;
            $this->standInScoreId = (int) $standInScore?->id;
            $this->opponent = $this->side($opponentScore);
            $this->standIn = $this->side($standInScore);
        }

        $this->calculateGross();
    }

    public function updated($propertyName)
    {
        if (str_starts_with($propertyName, 'hole_')) {
            $this->calculateGross();
        }

        if (str_starts_with($propertyName, 'hole_') || in_array($propertyName, ['absent', 'substitute_id', 'substitute_handicap'])) {
            $this->dispatch("score-row-changed.{$this->score->id}", holes: $this->holes(), absent: (bool) $this->absent, handicap: $this->handicap());
        }
    }

    #[On('score-row-changed.{opponentScoreId}')]
    public function opponentChanged(array $holes, bool $absent, int $handicap): void
    {
        $this->opponent = [...$this->opponent, 'holes' => $holes, 'absent' => $absent, 'handicap' => $handicap];
    }

    #[On('score-row-changed.{standInScoreId}')]
    public function standInChanged(array $holes, bool $absent, int $handicap): void
    {
        $this->standIn = [...$this->standIn, 'holes' => $holes, 'absent' => $absent, 'handicap' => $handicap];
    }

    /**
     * Lower every hole above the +2 maximum to the maximum.
     */
    public function capToMax(): void
    {
        foreach ($this->with()['results'] ?? [] as $i => $hole) {
            if ($hole['overMax']) {
                $this->{'hole_'.($i + 1)} = $hole['max'];
            }
        }

        $this->updated('hole_1');
    }

    public function calculateGross()
    {
        $this->gross = array_sum($this->holes());
    }

    /**
     * @return list<int>
     */
    public function holes(): array
    {
        return array_map(fn (int $hole) => (int) $this->{"hole_$hole"}, range(1, 9));
    }

    public function handicap(): int
    {
        if ($this->substitute_id && filled($this->substitute_handicap)) {
            return (int) $this->substitute_handicap;
        }

        return (int) $this->memberHandicap;
    }

    /**
     * @return array{name: string, holes: list<int>, absent: bool, handicap: int}|null
     */
    private function side(?Score $score): ?array
    {
        if (! $score) {
            return null;
        }

        return [
            'name' => $score->player->user->name,
            'holes' => array_map(fn (int $hole) => (int) $score->{"hole_$hole"}, range(1, 9)),
            'absent' => (bool) $score->absent,
            'handicap' => $score->playingHandicap(),
        ];
    }

    private function weekScoreFor(Player $player): ?Score
    {
        return Score::where('foreign_key', $this->score->foreign_key)
            ->where('player_id', $player->id)
            ->where('score_type', 'weekly_score')
            ->first();
    }

    public function save()
    {
        $this->score->hole_1 = $this->hole_1;
        $this->score->hole_2 = $this->hole_2;
        $this->score->hole_3 = $this->hole_3;
        $this->score->hole_4 = $this->hole_4;
        $this->score->hole_5 = $this->hole_5;
        $this->score->hole_6 = $this->hole_6;
        $this->score->hole_7 = $this->hole_7;
        $this->score->hole_8 = $this->hole_8;
        $this->score->hole_9 = $this->hole_9;
        $this->score->points = $this->points;
        $this->score->weekly_winner = $this->weekly_winner;
        $this->score->absent = $this->absent;
        $this->score->substitute_id = $this->substitute_id;
        $this->score->substitute_handicap = $this->substitute_id && filled($this->substitute_handicap) ? (int) $this->substitute_handicap : null;

        $this->score->save();

        $player = Player::find($this->score->player_id);

        UpdateRoundStats::withChain([
            new UpdatePlayerStats($this->score->player),
            new UpdateHandicaps($this->score->player),
        ])->dispatch($this->score);

        Flux::toast(
            heading: 'Score updated.',
            text: $player->user->name.' score has been updated.',
            variant: 'success',
        );
    }

    public function with(): array
    {
        $against = null;
        $status = null;

        if ($this->absent) {
            $status = 'absent';
        } elseif (! $this->opponent) {
            $status = 'no-opponent';
        } elseif (! $this->opponent['absent']) {
            $against = $this->opponent;
        } elseif ($this->standIn && ! $this->standIn['absent']) {
            $against = $this->standIn;
            $status = 'stand-in';
        } else {
            $status = 'opponents-absent';
        }

        $results = $against
            ? Score::holeResults($this->holes(), $against['holes'], $this->handicap(), $against['handicap'])
            : null;

        $tally = collect($results ?? [])->countBy('result');

        return [
            'score' => $this->score,
            'gross' => $this->gross,
            'handicap' => $this->handicap(),
            'against' => $against,
            'status' => $status,
            'results' => $results,
            'won' => $tally->get('won', 0),
            'lost' => $tally->get('lost', 0),
            'played' => $tally->except('')->sum(),
            'overMaxHoles' => collect($results ?? [])->filter(fn ($hole) => $hole['overMax'])->keys()->map(fn ($i) => $i + 1),
        ];
    }
}; ?>

<tr wire:key="score-row-{{ $score->id }}" @class(['group/row', 'opacity-60' => $absent])>
    <td class="sticky left-0 z-10 bg-white px-4 py-2 dark:bg-zinc-900">
        <div class="flex items-center gap-2" id="{{ $score->id }}">
            @if ($isOdd)
                <span class="w-6 shrink-0 rounded bg-zinc-100 py-0.5 text-center text-[11px] font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">#{{ $score->player->position }}</span>
            @else
                <span class="w-6 shrink-0 text-center text-[11px] font-medium text-zinc-400">vs</span>
            @endif
            <div class="min-w-0">
                <a href="{{ route('player-score', ['player' => $score->player_id]) }}" class="block truncate font-medium text-zinc-900 hover:text-green-700 dark:text-white">{{ $score->player->user->name }}</a>
                <div class="flex items-center gap-1.5 text-xs whitespace-nowrap text-zinc-500">
                    @if ($substitute_id)
                        <label class="flex items-center gap-1">
                            Sub HC
                            <input
                                type="number"
                                inputmode="numeric"
                                wire:model.live.debounce.400ms="substitute_handicap"
                                placeholder="{{ $memberHandicap }}"
                                aria-label="Substitute's handicap"
                                title="Handicap the substitute played with. Leave blank to use the member's ({{ $memberHandicap }})."
                                class="h-5 w-9 rounded border border-amber-300 bg-amber-50 text-center text-xs font-semibold text-zinc-900 tabular-nums placeholder:font-normal placeholder:text-amber-500/60 [appearance:textfield] focus:border-amber-500 focus:outline-none dark:bg-amber-950 dark:text-white [&::-webkit-inner-spin-button]:appearance-none"
                            />
                        </label>
                    @else
                        <span>HC {{ $handicap }}</span>
                        <span class="text-zinc-300">·</span>
                        <span>Team {{ $score->player->team?->name }}</span>
                    @endif
                </div>
            </div>
        </div>
    </td>

    <td class="px-1 py-2 text-center"><flux:checkbox class="mx-auto!" wire:model.live="absent" aria-label="Absent" /></td>
    <td class="px-1 py-2 text-center"><flux:checkbox class="mx-auto!" wire:model="weekly_winner" aria-label="Won the side game" /></td>
    <td class="px-1 py-2 text-center"><flux:checkbox class="mx-auto!" wire:model.live="substitute_id" aria-label="Substitute played" /></td>

    @for ($i = 1; $i <= 9; $i++)
        @php($hole = $results[$i - 1] ?? null)
        <td class="px-0.5 py-2">
            <div class="relative mx-auto w-10">
                <input
                    type="number"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    min="0"
                    aria-label="Hole {{ $i }}"
                    wire:model.live="hole_{{ $i }}"
                    @disabled($absent)
                    onfocus="this.select()"
                    @if ($hole && $hole['overMax']) title="Max is {{ $hole['max'] }}, two over {{ $against['name'] }}. Counts as {{ $hole['max'] }}." @endif
                    @class([
                        'block h-10 w-10 rounded-md border text-center text-base font-semibold tabular-nums [appearance:textfield] focus:ring-2 focus:ring-green-500/30 focus:outline-none disabled:cursor-not-allowed disabled:bg-zinc-50 disabled:text-zinc-300 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none',
                        'border-zinc-200 bg-white text-zinc-900 focus:border-green-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white' => ! $hole || ! $hole['result'],
                        'border-green-300 bg-green-100 text-green-900 focus:border-green-500' => $hole && $hole['result'] === 'won',
                        'border-red-200 bg-red-50 text-red-900 focus:border-red-400' => $hole && $hole['result'] === 'lost',
                        'border-amber-200 bg-amber-50 text-amber-900 focus:border-amber-400' => $hole && $hole['result'] === 'halved',
                        'ring-2 ring-red-500 ring-offset-1' => $hole && $hole['overMax'],
                    ])
                />
                @if ($hole && $hole['strokes'] > 0)
                    <span class="pointer-events-none absolute top-1 right-1 flex gap-0.5" title="Gets {{ $hole['strokes'] }} {{ Str::plural('stroke', $hole['strokes']) }}">
                        @for ($s = 0; $s < $hole['strokes']; $s++)
                            <span class="size-1 rounded-full bg-zinc-500"></span>
                        @endfor
                    </span>
                @endif
                @if ($hole && $hole['overMax'])
                    <span class="pointer-events-none absolute -bottom-1.5 left-1/2 -translate-x-1/2 rounded bg-red-600 px-1 text-[9px] leading-tight font-bold whitespace-nowrap text-white">max {{ $hole['max'] }}</span>
                @endif
            </div>
        </td>
    @endfor

    <td class="px-2 py-2 text-center">
        <span @class([
            'inline-block min-w-10 rounded-md px-2 py-1 text-base font-semibold tabular-nums',
            'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-white' => $gross > 0,
            'text-zinc-300' => ! $gross,
        ])>{{ $absent ? 'ABS' : number_format($gross, 0) }}</span>
    </td>

    <td class="px-2 py-2 text-xs leading-snug">
        @if ($status === 'absent')
            <span class="text-zinc-400">Absent</span>
        @elseif ($status === 'no-opponent')
            <span class="text-zinc-400">No opponent</span>
        @elseif ($status === 'opponents-absent')
            <span class="font-medium text-zinc-700 dark:text-zinc-200">Both opponents absent</span>
            <div class="text-zinc-500">2 pts if he finishes</div>
        @else
            @if ($played > 0)
                <span @class([
                    'font-semibold tabular-nums',
                    'text-green-700' => $won > $lost,
                    'text-red-700' => $won < $lost,
                    'text-amber-700' => $won === $lost,
                ])>
                    {{ $won > $lost ? 'Up' : ($won < $lost ? 'Down' : 'All square') }}
                    @if ($won !== $lost) {{ abs($won - $lost) }} @endif
                </span>
                <span class="text-zinc-400">{{ $played === 9 ? 'final' : 'thru '.$played }}</span>
            @else
                <span class="text-zinc-400">Not started</span>
            @endif
            @if ($status === 'stand-in')
                <div class="text-amber-700" title="His opponent is absent, so he plays his opponent's partner.">vs {{ $against['name'] }} (partner)</div>
            @endif
            @if ($overMaxHoles->isNotEmpty())
                <div class="flex items-center gap-1.5 font-medium whitespace-nowrap text-red-600">
                    Over max on {{ $overMaxHoles->join(', ') }}
                    <button type="button" wire:click="capToMax" class="rounded border border-red-200 px-1 text-[11px] hover:bg-red-50">Cap</button>
                </div>
            @endif
        @endif
    </td>

    <td class="px-2 py-2">
        <flux:select wire:model="points" wire:blur="save" size="sm" class="w-16!" aria-label="Points">
            <flux:select.option value="">–</flux:select.option>
            <flux:select.option value="0">0</flux:select.option>
            <flux:select.option value="1">1</flux:select.option>
            <flux:select.option value="2">2</flux:select.option>
        </flux:select>
    </td>

    <td class="px-4 py-2 text-right">
        <div class="flex items-center justify-end gap-2">
            <span wire:dirty class="flex items-center gap-1 text-xs font-medium text-amber-600"><span class="size-1.5 rounded-full bg-amber-500"></span>Unsaved</span>
            <flux:button size="sm" wire:click="save" icon="check" variant="primary">Save</flux:button>
        </div>
    </td>
</tr>
