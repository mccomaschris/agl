<?php

use App\Models\Score;
use App\Models\Team;
use App\Models\Week;
use App\Models\Year;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.admin')]
#[Title('All Weeks')]
class extends Component
{
    use WithPagination;

    public $year_id = '';

    public $week_order = '';

    public $week_date = '';

    public $side_games = 'Pin';

    public $a_first_id = '';

    public $a_second_id = '';

    public $b_first_id = '';

    public $b_second_id = '';

    public $c_first_id = '';

    public $c_second_id = '';

    public $ignore_scores = false;

    public $back_nine = false;

    public $selectedYear = null;

    public function mount(): void
    {
        $this->selectedYear = Year::where('active', 1)->value('id');
    }

    public function updatedSelectedYear()
    {
        $this->resetPage();
    }

    public function rules()
    {
        return [
            'year_id' => ['required'],
            'week_order' => ['required'],
            'week_date' => ['required', 'date'],
            'side_games' => ['required'],
            'a_first_id' => ['required'],
            'a_second_id' => ['required'],
            'b_first_id' => ['required'],
            'b_second_id' => ['required'],
            'c_first_id' => ['required'],
            'c_second_id' => ['required'],
            'ignore_scores' => ['nullable', 'boolean'],
            'back_nine' => ['nullable', 'boolean'],
        ];
    }

    public function remove($id)
    {
        $week = Week::findOrFail($id);

        Flux::modal('week-remove')->close();

        $weekScores = Score::where('score_type', 'weekly_score')->where('foreign_key', $week->id);

        if ((clone $weekScores)->played()->exists()) {
            Flux::toast(variant: 'danger', text: 'This week has scores entered, so it cannot be deleted.');

            return;
        }

        $weekScores->delete();
        $week->winners()->detach();
        $week->delete();

        $this->resetPage();

        Flux::toast('Week deleted successfully.');
    }

    /**
     * A rain-out: this week and every later week in the season move back seven days.
     */
    public function pushBack($id)
    {
        $week = Week::findOrFail($id);

        if (Score::where('foreign_key', $week->id)->played()->exists()) {
            Flux::toast(variant: 'danger', text: 'This week has scores entered. Clear them before pushing the schedule back.');

            return;
        }

        Week::where('year_id', $week->year_id)
            ->where('week_order', '>=', $week->week_order)
            ->get()
            ->each(fn (Week $later) => $later->update(['week_date' => $later->week_date->addWeek()]));

        Flux::toast('Week '.$week->week_order.' and every later week moved back one week.');
    }

    public function save()
    {
        $this->validate();

        $week = Week::create([
            'year_id' => $this->year_id,
            'week_order' => $this->week_order,
            'week_date' => $this->week_date,
            'side_games' => $this->side_games,
            'a_first_id' => $this->a_first_id,
            'a_second_id' => $this->a_second_id,
            'b_first_id' => $this->b_first_id,
            'b_second_id' => $this->b_second_id,
            'c_first_id' => $this->c_first_id,
            'c_second_id' => $this->c_second_id,
            'ignore_scores' => $this->ignore_scores ? 1 : 0,
            'back_nine' => $this->back_nine ? 1 : 0,
        ]);

        $week->createScoreRows();

        $this->reset([
            'year_id',
            'week_order',
            'week_date',
            'side_games',
            'a_first_id',
            'a_second_id',
            'b_first_id',
            'b_second_id',
            'c_first_id',
            'c_second_id',
            'ignore_scores',
            'back_nine',
        ]);

        $this->modal('week-add')->close();

        Flux::toast('Week created successfully.');
    }

    protected function applyFilter($query)
    {
        return $this->selectedYear === null
            ? $query
            : $query
                ->where('year_id', $this->selectedYear);
    }

    public function with(): array
    {
        $weeks = Week::query();

        $weeks = $this->applyFilter($weeks);

        $weeks = $weeks->orderby('week_date', 'desc')->paginate(25);

        return [
            'weeks' => $weeks,
            'years' => Year::orderby('name', 'desc')->get(),
            'teams' => $this->year_id ? Team::with('onePlayer')->where('year_id', $this->year_id)->orderBy('name')->get() : collect(),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Weeks & scores" description="The schedule for every season. Open a week to enter its scores, or mark a rain-out.">
        <x-slot:actions>
            <flux:modal.trigger name="week-add">
                <flux:button variant="primary" icon="plus">Add week</flux:button>
            </flux:modal.trigger>
        </x-slot:actions>
    </x-admin.page-header>

	<div class="w-full sm:w-64">
		<flux:select wire:model.live="selectedYear" label="Season">
			<flux:select.option :value="null">All seasons</flux:select.option>
			@foreach($years as $year)
				<flux:select.option :value="$year->id">{{ $year->name }}</flux:select.option>
			@endforeach
		</flux:select>
	</div>

    <x-admin.panel :padded="false">
        <div class="px-4 pb-2">
            <flux:table :paginate="$weeks">
                <flux:table.columns>
                    <flux:table.column class="w-16">Week</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Side game</flux:table.column>
                    <flux:table.column></flux:table.column>
                    <flux:table.column></flux:table.column>
                    <flux:table.column class="w-10"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($weeks as $week)
                        <livewire:admin.weeks.week :$week :key="$week->id" />
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    </x-admin.panel>
    <flux:modal name="week-add" class="md:w-[28rem]" variant="flyout">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">Add week</flux:heading>
                <flux:subheading>Use this for make-up weeks. Score sheets are created for every team position.</flux:subheading>
            </div>

            <flux:select wire:model.live="year_id" label="Season">
                <flux:select.option value="">Select a season</flux:select.option>
                @foreach ($years as $year)
                    <flux:select.option :value="$year->id">{{ $year->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="week_order" type="number" min="1" label="Week number" />
                <flux:date-picker wire:model="week_date" label="Date" />
            </div>

            <flux:radio.group wire:model="side_games" label="Side game" variant="segmented">
                <flux:radio value="Pin" label="Closest to pin" />
                <flux:radio value="Net" label="Low net" />
            </flux:radio.group>

            @if ($teams->isNotEmpty())
                @foreach (['a' => 'First group', 'b' => 'Second group', 'c' => 'Third group'] as $group => $groupLabel)
                    <flux:fieldset wire:key="matchup-{{ $group }}">
                        <flux:legend>{{ $groupLabel }}</flux:legend>
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                            @foreach (['first', 'second'] as $side)
                                <flux:select wire:model="{{ $group }}_{{ $side }}_id">
                                    <flux:select.option value="">Team</flux:select.option>
                                    @foreach ($teams as $team)
                                        <flux:select.option :value="$team->id">Team {{ $team->name }} ({{ $team->onePlayer?->user->last_name }})</flux:select.option>
                                    @endforeach
                                </flux:select>
                                @if ($loop->first)
                                    <span class="text-xs font-semibold text-zinc-400 uppercase">vs</span>
                                @endif
                            @endforeach
                        </div>
                        <flux:error name="{{ $group }}_first_id" />
                    </flux:fieldset>
                @endforeach
            @elseif ($year_id)
                <flux:callout icon="exclamation-triangle" color="amber" text="This season has no teams yet." />
            @endif

            <div class="space-y-3">
                <flux:checkbox wire:model="back_nine" label="Played on the back nine" />
                <flux:checkbox wire:model="ignore_scores" label="Don't count scores toward handicaps" />
            </div>

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Add week</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
