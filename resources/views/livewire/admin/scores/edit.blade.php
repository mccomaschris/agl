<?php

use App\Models\Week;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Edit Scores')]
class extends Component
{
    public Week $week;

    public function mount(Week $week)
    {
        $this->week = $week;
    }

    public function with(): array
    {
        return [
            'week' => $this->week,
            'matchup_1' => $this->week->matchup('a'),
            'matchup_2' => $this->week->matchup('b'),
            'matchup_3' => $this->week->matchup('c'),
            'weeks' => Week::where('year_id', $this->week->year_id)->where('week_date', '<',
                Carbon::today())->orderBy('week_order', 'desc')->get(),
        ];
    }
}; ?>

<div>
	<flux:breadcrumbs class="mb-4">
		<flux:breadcrumbs.item href="{{ route('admin.weeks.index') }}" wire:navigate>Weeks &amp; scores</flux:breadcrumbs.item>
		<flux:breadcrumbs.item>Week {{ $week->week_order }}</flux:breadcrumbs.item>
	</flux:breadcrumbs>

	<x-admin.page-header class="mb-8" :eyebrow="$week->year->name.' season · '.($week->side_games === 'Pin' ? 'Closest to pin' : ($week->side_games === 'Net' ? 'Low net' : $week->side_games))" :title="'Week '.$week->week_order.' scores'" :description="$week->week_date->format('l, F j, Y').($week->back_nine ? ' · Back nine' : '')">
		<x-slot:actions>
			<flux:dropdown position="bottom" align="end">
				<flux:button icon:trailing="chevron-down">Other weeks</flux:button>
				<flux:navmenu>
					@foreach ($weeks as $item)
						<flux:navmenu.item href="{{ route('week-score-edit', ['week' => $item]) }}" wire:navigate class="{{ $item->id === $week->id ? 'text-green-700! bg-green-50!' : '' }}">Week {{ $item->week_order }} · {{ $item->week_date->format('M j') }}</flux:navmenu.item>
					@endforeach
				</flux:navmenu>
			</flux:dropdown>
		</x-slot:actions>
	</x-admin.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-x-5 gap-y-2 rounded-lg border border-zinc-200 bg-white px-4 py-3 text-xs text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
        <span class="font-semibold text-zinc-900 dark:text-white">Hole result, after strokes</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-green-100 ring-1 ring-green-300"></span>Won</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-red-50 ring-1 ring-red-200"></span>Lost</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-amber-50 ring-1 ring-amber-200"></span>Halved</span>
        <span class="flex items-center gap-1.5"><span class="flex gap-0.5"><span class="size-1 rounded-full bg-zinc-500"></span></span>Gets a stroke</span>
        <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm ring-2 ring-red-500"></span>Over the max (2 over his opponent, counts as 2 over)</span>
        <span class="flex items-center gap-1.5"><span class="text-amber-700">vs … (partner)</span>Opponent absent, plays the opponent's partner</span>
        <span class="ms-auto text-zinc-500">Points save when you leave the Pts box. Use Save for everything else.</span>
    </div>

    <div class="space-y-6">
        @foreach ([1 => $matchup_1, 2 => $matchup_2, 3 => $matchup_3] as $group => $scores)
            <x-admin.score-grid :$scores :$group wire:key="score-group-{{ $group }}" />
        @endforeach
    </div>
</div>
