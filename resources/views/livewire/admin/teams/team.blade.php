<?php

use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public Team $team;

    public int $rank = 0;

    public $additional_points;

    public $name;

    public $champions = false;

    public bool $addingSubstitute = false;

    public $sub_position = '';

    public $sub_user_id = '';

    public $sub_handicap = '';

    public $sub_first_week_id = '';

    public $sub_last_week_id = '';

    public function startSubstitute(): void
    {
        $this->addingSubstitute = true;

        $this->modal('team-sub-'.$this->team->id)->show();
    }

    public function addSubstitute(): void
    {
        $weekIds = Week::where('year_id', $this->team->year_id)->pluck('id');

        $this->validate([
            'sub_position' => ['required', 'integer', 'between:1,4'],
            'sub_user_id' => [
                'required',
                'exists:users,id',
                Rule::unique('players', 'user_id')->where('year_id', $this->team->year_id),
            ],
            'sub_handicap' => ['required', 'integer'],
            'sub_first_week_id' => ['required', Rule::in($weekIds)],
            'sub_last_week_id' => ['nullable', Rule::in($weekIds)],
        ], [
            'sub_user_id.unique' => 'This person already plays in this season.',
        ]);

        $firstWeek = Week::find($this->sub_first_week_id);
        $lastWeekOrder = $this->sub_last_week_id
            ? Week::find($this->sub_last_week_id)->week_order
            : Week::where('year_id', $this->team->year_id)->max('week_order');

        if ($lastWeekOrder < $firstWeek->week_order) {
            $this->addError('sub_last_week_id', 'The last week must come after the first week.');

            return;
        }

        $slotPlayers = Player::where('team_id', $this->team->id)->where('position', $this->sub_position)->orderBy('id')->get();

        $slotScores = Score::where('score_type', 'weekly_score')
            ->whereIn('player_id', $slotPlayers->pluck('id'))
            ->whereIn('foreign_key', Week::where('year_id', $this->team->year_id)
                ->whereBetween('week_order', [$firstWeek->week_order, $lastWeekOrder])
                ->select('id'));

        if ((clone $slotScores)->played()->exists()) {
            $this->addError('sub_first_week_id', 'A week in this range already has a score entered for this position.');

            return;
        }

        DB::transaction(function () use ($slotPlayers, $slotScores) {
            $handicap = (int) $this->sub_handicap;

            $substitute = Player::create([
                'team_id' => $this->team->id,
                'user_id' => $this->sub_user_id,
                'year_id' => $this->team->year_id,
                'position' => $this->sub_position,
                'tee_selection' => $slotPlayers->first()?->tee_selection ?? 'White',
                'on_leave' => false,
                'substitute' => false,
                'hc_current' => $handicap,
                'hc_first' => $handicap,
                'hc_second' => $handicap,
                'hc_third' => $handicap,
                'hc_fourth' => $handicap,
                'hc_playoff' => 0,
                'hc_next_year' => 0,
                'hc_18' => 0,
                'hc_full' => 0,
                'hc_full_rank' => 0,
                'won' => 0,
                'lost' => 0,
                'tied' => 0,
                'win_pct' => 0,
                'points' => 0,
                'points_rank' => 0,
                'wins_rank' => 0,
                'gross_average' => 0,
                'gross_par' => 0,
                'net_average' => 0,
                'net_par' => 0,
                'low_gross' => 0,
                'low_net' => 0,
                'high_gross' => 0,
                'high_net' => 0,
                'position_net_rank' => 0,
                'overall_net_rank' => 0,
                'champion' => false,
                'make_ups' => 0,
            ]);

            $slotScores->update(['player_id' => $substitute->id]);

            foreach (['qtr_1_avg', 'qtr_2_avg', 'qtr_3_avg', 'qtr_4_avg', 'season_avg'] as $scoreType) {
                Score::firstOrCreate(['player_id' => $substitute->id, 'score_type' => $scoreType, 'foreign_key' => $this->team->year_id]);
            }
        });

        $this->reset('addingSubstitute', 'sub_position', 'sub_user_id', 'sub_handicap', 'sub_first_week_id', 'sub_last_week_id');

        $this->modal('team-sub-'.$this->team->id)->close();

        Flux::toast('Substitute added.');
    }

    public function with(): array
    {
        if (! $this->addingSubstitute) {
            return [];
        }

        return [
            'slotPlayers' => Player::with('user')->where('team_id', $this->team->id)->orderBy('position')->orderBy('id')->get()->groupBy('position'),
            'weeks' => Week::where('year_id', $this->team->year_id)->orderBy('week_order')->get(),
            'users' => User::whereDoesntHave('players', fn ($query) => $query->where('year_id', $this->team->year_id))
                ->orderBy('name')
                ->get(),
        ];
    }

    public function rules()
    {
        return [
            'additional_points' => 'nullable|integer',
            'name' => ['required', 'string', 'max:191', Rule::unique('teams', 'name')->where('year_id', $this->team->year_id)->ignore($this->team->id)],
            'champions' => 'boolean',
        ];
    }

    public function mount(Team $team, int $rank = 0)
    {
        $this->team = $team;
        $this->rank = $rank;
        $this->additional_points = $team->additional_points;
        $this->name = $team->name;
        $this->champions = (bool) $team->champions;
    }

    public function update()
    {
        $this->validate();

        $this->team->update([
            'additional_points' => $this->additional_points,
            'name' => $this->name,
            'champions' => $this->champions ? 1 : 0,
        ]);

        Cache::forget('team_champions');

        $this->modal('team-edit-'.$this->team->id)->close();

        Flux::toast('Team updated successfully.');
    }
}; ?>

<flux:table.row>
    <flux:table.cell>
        <span @class([
            'flex size-7 items-center justify-center rounded-full text-xs font-semibold tabular-nums',
            'bg-green-500 text-white' => $rank === 1,
            'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => $rank !== 1,
        ])>{{ $rank ?: '–' }}</span>
    </flux:table.cell>

    <flux:table.cell>
        <div class="flex items-center gap-2">
            <span class="font-medium text-zinc-900 dark:text-white">Team {{ $team->name }}</span>
            @if ($team->champions)
                <flux:badge size="sm" color="amber" icon="trophy" inset="top bottom">Champions</flux:badge>
            @endif
        </div>
        <div class="text-xs text-zinc-500">Captain {{ $team->onePlayer?->user->name ?? 'not set' }}</div>
    </flux:table.cell>

    <flux:table.cell class="max-lg:hidden">
        <div class="flex flex-wrap gap-x-3 gap-y-1 text-sm">
            @php($originalIds = $team->players->groupBy('position')->map(fn ($group) => $group->min('id')))
            @foreach ($team->players->sortBy([['position', 'asc'], ['id', 'asc']]) as $member)
                <span class="whitespace-nowrap">
                    <span class="text-xs font-semibold text-zinc-400">#{{ $member->position }}</span>
                    {{ $member->user->last_name }}@if ($originalIds[$member->position] !== $member->id)<span class="text-xs text-zinc-400"> (sub)</span>@endif
                </span>
            @endforeach
        </div>
    </flux:table.cell>

    <flux:table.cell class="tabular-nums">{{ $team->won }}-{{ $team->lost }}-{{ $team->tied }}</flux:table.cell>

    <flux:table.cell align="end">
        <span class="font-semibold text-zinc-900 tabular-nums dark:text-white">{{ $team->points + $team->additional_points }}</span>
        @if ($team->additional_points)
            <div class="text-xs text-zinc-500">incl. {{ $team->additional_points > 0 ? '+' : '' }}{{ $team->additional_points }} adjusted</div>
        @endif
    </flux:table.cell>

    <flux:table.cell>
        <flux:dropdown align="end" offset="-15">
            <flux:button icon="ellipsis-horizontal" size="sm" variant="ghost" inset="top bottom" />

            <flux:menu class="min-w-32">
				<flux:modal.trigger :name="'team-edit-'.$team->id">
					<flux:menu.item icon="pencil-square">Edit</flux:menu.item>
				</flux:modal.trigger>
				<flux:menu.item wire:click="startSubstitute" icon="user-plus">Add substitute</flux:menu.item>
            </flux:menu>
        </flux:dropdown>

        <flux:modal :name="'team-sub-'.$team->id" class="md:w-96" variant="flyout">
            @if ($addingSubstitute)
                <form wire:submit="addSubstitute" class="space-y-6">
                    <div>
                        <flux:heading size="lg">Add substitute</flux:heading>
                        <flux:subheading>The substitute takes over this position's unplayed weeks in the range, with his own handicap and record.</flux:subheading>
                    </div>

                    <flux:select wire:model="sub_position" label="Position">
                        <flux:select.option value="">Select a position</flux:select.option>
                        @foreach ($slotPlayers as $position => $players)
                            <flux:select.option value="{{ $position }}">#{{ $position }} ({{ $players->map(fn ($player) => $player->user->name)->join(', ') }})</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="sub_user_id" label="Substitute">
                        <flux:select.option value="">Select a user</flux:select.option>
                        @foreach ($users as $user)
                            <flux:select.option value="{{ $user->id }}">{{ $user->name }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="sub_handicap" type="number" label="Starting handicap" />

                    <flux:select wire:model="sub_first_week_id" label="First week">
                        <flux:select.option value="">Select a week</flux:select.option>
                        @foreach ($weeks as $week)
                            <flux:select.option value="{{ $week->id }}">Week {{ $week->week_order }} ({{ $week->week_date->format('M j') }})</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:select wire:model="sub_last_week_id" label="Last week" description="Leave empty to cover the rest of the season.">
                        <flux:select.option value="">Rest of season</flux:select.option>
                        @foreach ($weeks as $week)
                            <flux:select.option value="{{ $week->id }}">Week {{ $week->week_order }} ({{ $week->week_date->format('M j') }})</flux:select.option>
                        @endforeach
                    </flux:select>

                    <div class="flex">
                        <flux:spacer />

                        <flux:button type="submit" variant="primary">Add substitute</flux:button>
                    </div>
                </form>
            @endif
        </flux:modal>

        <flux:modal :name="'team-edit-'.$team->id" class="md:w-96" variant="flyout">
            <form wire:submit="update" class="space-y-6">
                <div>
                    <flux:heading size="lg">Edit team</flux:heading>
                    <flux:subheading>Update a team on the site.</flux:subheading>
                </div>

                <flux:input wire:model="name" label="Team name" />

                <flux:input wire:model="additional_points" label="Additional Points" />

                <flux:checkbox wire:model="champions" label="Team playoff champions" />

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">Update team</flux:button>
                </div>
            </form>
        </flux:modal>
    </flux:table.cell>
</flux:table.row>
