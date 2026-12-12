<?php

use App\Models\EventResult;
use App\Models\Player;
use App\Models\Team;
use App\Models\Year;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Results')]
class extends Component
{
    public $yearId;

    public $event = 'individual_championship';

    public $place = '';

    public $user_id = '';

    public $team_id = '';

    public $score = '';

    public $payout = '';

    public $notes = '';

    public function mount(): void
    {
        $this->yearId = Year::where('active', 1)->value('id') ?? Year::orderBy('name', 'desc')->value('id');
    }

    public function save(): void
    {
        $this->validate([
            'event' => ['required', Rule::in(array_keys(EventResult::EVENTS))],
            'place' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'required_without:team_id', Rule::exists('players', 'user_id')->where('year_id', $this->yearId)],
            'team_id' => ['nullable', Rule::exists('teams', 'id')->where('year_id', $this->yearId)],
            'score' => ['nullable', 'numeric'],
            'payout' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required_without' => 'Choose a player or a team.',
        ]);

        EventResult::create([
            'year_id' => $this->yearId,
            'event' => $this->event,
            'place' => $this->place ?: null,
            'user_id' => $this->user_id ?: null,
            'team_id' => $this->team_id ?: null,
            'score' => $this->score === '' ? null : $this->score,
            'payout' => $this->payout === '' ? null : $this->payout,
            'notes' => $this->notes ?: null,
        ]);

        $this->reset('place', 'user_id', 'team_id', 'score', 'payout', 'notes');

        Flux::toast('Result added.');
    }

    public function remove(int $id): void
    {
        EventResult::where('year_id', $this->yearId)->findOrFail($id)->delete();

        Flux::toast('Result deleted.');
    }

    public function with(): array
    {
        return [
            'years' => Year::orderBy('name', 'desc')->get(),
            'players' => Player::with('user')->where('year_id', $this->yearId)->get()->sortBy('user.name'),
            'teams' => Team::with('onePlayer')->where('year_id', $this->yearId)->orderBy('name')->get(),
            'results' => EventResult::with('user', 'team')->where('year_id', $this->yearId)
                ->orderBy('event')->orderBy('place')->get()->groupBy('event'),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Results" description="Snowball, team playoffs, and Individual Championship finishes and payouts." />

    <div class="w-full sm:w-64">
        <flux:select wire:model.live="yearId" label="Season">
            @foreach ($years as $year)
                <flux:select.option :value="$year->id">{{ $year->name }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-admin.panel heading="Record a result">
    <form wire:submit="save" class="grid items-start gap-4 md:grid-cols-4">
        <flux:select wire:model="event" label="Event">
            @foreach (EventResult::EVENTS as $value => $label)
                <flux:select.option :value="$value">{{ $label }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="place" type="number" min="1" label="Place" />

        <flux:select wire:model="user_id" label="Player">
            <flux:select.option value="">None</flux:select.option>
            @foreach ($players as $player)
                <flux:select.option :value="$player->user_id">{{ $player->user->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="team_id" label="Team">
            <flux:select.option value="">None</flux:select.option>
            @foreach ($teams as $team)
                <flux:select.option :value="$team->id">Team {{ $team->name }} ({{ $team->onePlayer?->user->name }})</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="score" type="number" step="0.1" label="Score" />

        <flux:input wire:model="payout" type="number" step="0.01" min="0" label="Payout ($)" />

        <flux:input wire:model="notes" label="Notes" class="md:col-span-2" />

        <div class="md:col-span-4">
            <flux:button type="submit" variant="primary" icon="plus">Add result</flux:button>
        </div>
    </form>
    </x-admin.panel>

    @forelse ($results as $event => $eventResults)
        <x-admin.panel :heading="EventResult::EVENTS[$event] ?? $event" :padded="false" wire:key="event-{{ $event }}">
        <div class="px-4 pb-2">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>Place</flux:table.column>
                <flux:table.column>Winner</flux:table.column>
                <flux:table.column>Score</flux:table.column>
                <flux:table.column>Payout</flux:table.column>
                <flux:table.column>Notes</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($eventResults as $result)
                    <flux:table.row :key="$result->id">
                        <flux:table.cell>{{ $result->place }}</flux:table.cell>
                        <flux:table.cell variant="strong">
                            {{ collect([$result->user?->name, $result->team ? 'Team '.$result->team->name : null])->filter()->join(', ') }}
                        </flux:table.cell>
                        <flux:table.cell>{{ $result->score !== null ? (float) $result->score : '' }}</flux:table.cell>
                        <flux:table.cell>{{ $result->payout !== null ? '$'.number_format($result->payout, 2) : '' }}</flux:table.cell>
                        <flux:table.cell>{{ $result->notes }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="remove({{ $result->id }})" wire:confirm="Delete this result?" />
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
        </div>
        </x-admin.panel>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:icon.trophy class="mx-auto size-8 text-zinc-300" />
            <flux:text class="mt-2">No results recorded for this season yet.</flux:text>
        </div>
    @endforelse
</div>
