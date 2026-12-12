@props(['scores', 'group'])

@php
    $teams = $scores->pluck('team_name')->unique()->values();
    $par = [4, 3, 4, 4, 5, 3, 5, 4, 5];
    $strokeIndex = [8, 2, 6, 3, 4, 9, 5, 7, 1];
@endphp

<x-admin.panel :padded="false">
    <x-slot:actions>
        <div class="flex items-center gap-2 text-sm">
            <flux:badge size="sm" color="zinc">Group {{ $group }}</flux:badge>
            <span class="font-semibold text-zinc-900 dark:text-white">
                {{ $teams->map(fn ($name) => 'Team '.$name)->join(' vs ') }}
            </span>
        </div>
    </x-slot:actions>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[68.75rem] table-fixed border-separate border-spacing-0 text-sm">
            <colgroup>
                <col class="w-47">
                <col span="3" class="w-9">
                <col span="9" class="w-11">
                <col class="w-16">
                <col class="w-38">
                <col class="w-20">
                <col class="w-28">
            </colgroup>
            <thead>
                <tr class="text-xs font-semibold tracking-wide text-zinc-500 uppercase dark:text-zinc-400">
                    <th class="sticky left-0 z-10 bg-white px-4 pt-3 pb-1 text-left dark:bg-zinc-900">Player</th>
                    <th class="px-1 pt-3 pb-1 text-center" title="Absent">Abs</th>
                    <th class="px-1 pt-3 pb-1 text-center" title="Won the weekly side game">Side</th>
                    <th class="px-1 pt-3 pb-1 text-center" title="A substitute played this round">Sub</th>
                    @foreach ($par as $hole => $holePar)
                        <th class="px-0.5 pt-3 pb-1 text-center text-sm text-zinc-900 dark:text-white">{{ $hole + 1 }}</th>
                    @endforeach
                    <th class="px-2 pt-3 pb-1 text-center">Gross</th>
                    <th class="px-2 pt-3 pb-1 text-left">Match</th>
                    <th class="px-2 pt-3 pb-1 text-center">Pts</th>
                    <th class="px-4 pt-3 pb-1"></th>
                </tr>
                <tr class="text-[11px] text-zinc-400 tabular-nums">
                    <th class="sticky left-0 z-10 border-b border-zinc-200 bg-white px-4 pb-2 text-left font-normal dark:border-zinc-800 dark:bg-zinc-900">Par · stroke index</th>
                    <th colspan="3" class="border-b border-zinc-200 dark:border-zinc-800"></th>
                    @foreach ($par as $hole => $holePar)
                        <th class="border-b border-zinc-200 px-0.5 pb-2 text-center font-normal dark:border-zinc-800">{{ $holePar }} · {{ $strokeIndex[$hole] }}</th>
                    @endforeach
                    <th class="border-b border-zinc-200 pb-2 text-center font-normal dark:border-zinc-800">{{ array_sum($par) }}</th>
                    <th colspan="3" class="border-b border-zinc-200 dark:border-zinc-800"></th>
                </tr>
            </thead>

            @foreach ($scores->groupBy('player_position')->sortKeys()->values() as $pair)
                <tbody wire:key="group-{{ $group }}-pair-{{ $loop->index }}" class="[&:not(:last-child)>tr:last-child>td]:border-b-4 [&:not(:last-child)>tr:last-child>td]:border-zinc-100 dark:[&:not(:last-child)>tr:last-child>td]:border-zinc-800">
                    @foreach ($pair as $score)
                        <livewire:admin.scores.score :isOdd="$loop->first" :scoreId="$score->id" :key="'score-'.$score->id" />
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>
</x-admin.panel>
