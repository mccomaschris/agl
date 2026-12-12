<?php

use App\Models\Week;
use App\Models\Year;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public Week $week;

    public $year_id = '';

    public $week_order = '';

    public $week_date = '';

    public $side_games = '';

    public $a_first_id = '';

    public $a_second_id = '';

    public $b_first_id = '';

    public $b_second_id = '';

    public $c_first_id = '';

    public $c_second_id = '';

    public $ignore_scores = false;

    public $back_nine = false;

    public $notes = '';

    #[Validate('integer|nullable')]
    public $absent;

    #[Validate('integer|nullable')]
    public $weekly_winner;

    #[Validate('integer|nullable')]
    public $substitute_id;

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
            'notes' => ['nullable', 'string'],
        ];
    }

    public function mount()
    {
        $this->year_id = $this->week->year_id;
        $this->week_order = $this->week->week_order;
        $this->week_date = $this->week->week_date;
        $this->side_games = $this->week->side_games;
        $this->a_first_id = $this->week->a_first_id;
        $this->a_second_id = $this->week->a_second_id;
        $this->b_first_id = $this->week->b_first_id;
        $this->b_second_id = $this->week->b_second_id;
        $this->c_first_id = $this->week->c_first_id;
        $this->c_second_id = $this->week->c_second_id;
        $this->ignore_scores = $this->week->ignore_scores;
        $this->back_nine = $this->week->back_nine;
        $this->notes = $this->week->notes;
    }

    public function edit()
    {
        $this->modal('week-edit')->show();
    }

    public function update()
    {
        $this->validate();

        $this->week->update([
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
            'notes' => $this->notes,
        ]);

        $this->modal('week-edit')->close();

        Flux::toast('Week updated successfully.');
    }

    public function remove()
    {
        $this->modal('week-remove')->show();
    }

    public function with(): array
    {
        return [
            'years' => Year::orderby('name', 'desc')->get(),
        ];
    }
}; ?>

<flux:table.row>
    <flux:table.cell>
        <span @class([
            'inline-flex size-8 items-center justify-center rounded-lg text-sm font-semibold tabular-nums',
            'bg-green-50 text-green-800 dark:bg-green-900/40 dark:text-green-300' => $week->week_date->isPast(),
            'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $week->week_date->isPast(),
        ])>{{ $week->week_order }}</span>
    </flux:table.cell>

    <flux:table.cell>
        <div class="font-medium text-zinc-900 dark:text-white">{{ $week->week_date->format('D, M j') }}</div>
        <div class="text-xs text-zinc-500">{{ $week->year->name }} season</div>
    </flux:table.cell>

    <flux:table.cell>
        @php($sideGame = ['Pin' => ['Closest to pin', 'sky'], 'Net' => ['Low net', 'violet'], 'Putts' => ['Fewest putts', 'amber']][$week->side_games] ?? [$week->side_games, 'zinc'])
        <flux:badge size="sm" :color="$sideGame[1]" inset="top bottom">{{ $sideGame[0] }}</flux:badge>
    </flux:table.cell>

    <flux:table.cell>
        <div class="flex flex-wrap gap-1">
            @if ($week->back_nine)
                <flux:badge size="sm" color="orange" inset="top bottom">Back nine</flux:badge>
            @endif
            @if ($week->ignore_scores)
                <flux:badge size="sm" color="zinc" inset="top bottom">Not counted</flux:badge>
            @endif
        </div>
    </flux:table.cell>

    <flux:table.cell align="end">
        <flux:button size="sm" variant="ghost" icon="pencil-square" href="{{ route('week-score-edit', [$week]) }}" wire:navigate>Scores</flux:button>
    </flux:table.cell>

    <flux:table.cell>
        <flux:dropdown align="end" offset="-15">
            <flux:button icon="ellipsis-horizontal" size="sm" variant="ghost" inset="top bottom" />

            <flux:menu class="min-w-32">
                <flux:menu.item href="{{ route('week-score-edit', [$week]) }}" icon="cursor-arrow-ripple">Edit Week Scores</flux:menu.item>
                <flux:menu.item wire:click="edit" icon="pencil-square">Edit</flux:menu.item>
                <flux:menu.item wire:click="$parent.pushBack({{ $week->id }})" wire:confirm="Rain out: move week {{ $week->week_order }} and every later week back one week?" icon="cloud">Rain out</flux:menu.item>
                <flux:menu.item wire:click="remove" icon="trash" variant="danger">Remove</flux:menu.item>
            </flux:menu>
        </flux:dropdown>

        <flux:modal name="week-remove" class="min-w-[22rem]">
            <form class="space-y-6" wire:submit="$parent.remove({{ $week->id }})">
                <div>
                    <flux:heading size="lg">Remove week?</flux:heading>

                    <flux:subheading>
                        <p>You're about to delete this week.</p>
                        <p>This action cannot be reversed.</p>
                    </flux:subheading>
                </div>

                <div class="flex space-x-2">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>

                    <flux:button type="submit" variant="danger">Remove week</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="week-edit" class="md:w-96" variant="flyout">
            <form wire:submit="update" class="space-y-6">
                <div>
                    <flux:heading size="lg">Edit week</flux:heading>
                    <flux:subheading>Update a week on the site.</flux:subheading>
                </div>

				<flux:select wire:model="year_id" label="Year">
					<flux:select.option value="">Select a year</flux:select.option>
					@foreach($years as $year)
						<flux:select.option value="{{ $year->id }}">{{ $year->name }}</flux:select.option>
					@endforeach
				</flux:select>

				<flux:input wire:model="week_order" label="Week Order" />

				<flux:date-picker wire:model="week_date" label="Week Date" />

				<flux:select wire:model="side_games" label="Side Games">
					<flux:select.option>Pin</flux:select.option>
					<flux:select.option value="Net">Low Net</flux:select.option>
				</flux:select>

				<flux:checkbox wire:model="ignore_scores" label="Ignore Week" />

				<flux:checkbox wire:model="back_nine" label="Back Nine" />

				<flux:textarea wire:model="notes" label="Week notes" />

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">Update week</flux:button>
                </div>
            </form>
        </flux:modal>
    </flux:table.cell>
</flux:table.row>
