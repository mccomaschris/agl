<?php

use App\Models\Team;
use App\Models\Year;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Teams')]
class extends Component
{
    public $yearId;

    public function mount(): void
    {
        $this->yearId = Year::where('active', 1)->value('id') ?? Year::orderBy('name', 'desc')->value('id');
    }

    public function with(): array
    {
        return [
            'years' => Year::orderBy('name', 'desc')->get(),
            'teams' => Team::with('year', 'players.user')->where('year_id', $this->yearId)->standings()->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Teams" description="Rename teams, adjust points, crown playoff champions, and bring in substitutes." />

    <div class="w-full sm:w-64">
        <flux:select wire:model.live="yearId" label="Season">
            @foreach ($years as $year)
                <flux:select.option :value="$year->id">{{ $year->name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-admin.panel :padded="false">
        <div class="px-4 pb-2">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column class="w-12">Rank</flux:table.column>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column class="max-lg:hidden">Roster</flux:table.column>
                    <flux:table.column>Record</flux:table.column>
                    <flux:table.column align="end">Points</flux:table.column>
                    <flux:table.column class="w-10"></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($teams as $team)
                        <livewire:admin.teams.team :$team :rank="$loop->iteration" :key="$team->id" />
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-10 text-center">No teams in this season.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </x-admin.panel>
</div>
