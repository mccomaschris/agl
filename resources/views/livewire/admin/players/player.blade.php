<?php

use App\Jobs\UpdateHandicaps;
use App\Models\Note;
use App\Models\Player;
use App\Models\Team;
use App\Models\User;
use App\Models\Week;
use Carbon\Carbon;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public int $playerId;

    public Player $player;

    #[Validate('integer|required')]
    public $user_id = '';

    #[Validate('boolean|nullable')]
    public $on_leave = '';

    #[Validate('boolean|nullable')]
    public $champion = '';

    #[Validate('integer|required')]
    public $team_id = null;

    #[Validate('integer|required')]
    public $year_id = null;

    #[Validate('integer|required')]
    public $position = '';

    #[Validate('string|nullable')]
    public $tee_selection = null;

    #[Validate('integer|nullable')]
    public $substitute = null;

    #[Validate('integer|required')]
    public $hc_first = 0;

    public string $newNote = '';

    public function addNote(): void
    {
        $this->validate(['newNote' => 'required|string|max:2000']);

        Note::create(['player_id' => $this->player->id, 'note' => $this->newNote, 'active' => true]);

        $this->reset('newNote');
    }

    public function toggleNote(int $noteId): void
    {
        $note = Note::where('player_id', $this->player->id)->findOrFail($noteId);

        $note->update(['active' => ! $note->active]);
    }

    public function deleteNote(int $noteId): void
    {
        Note::where('player_id', $this->player->id)->findOrFail($noteId)->delete();
    }

    public function mount()
    {
        $this->user_id = $this->player->user_id;
        $this->on_leave = $this->player->on_leave;
        $this->team_id = $this->player->team_id;
        $this->year_id = $this->player->year_id;
        $this->position = $this->player->position;
        $this->tee_selection = $this->player->tee_selection;
        $this->champion = $this->player->champion;
        $this->substitute = $this->player->substitute;
        $this->hc_first = $this->player->hc_first;
    }

    public function edit()
    {
        $this->modal('player-edit')->show();
    }

    public function update()
    {
        $this->validate();

        $this->player->update([
            'user_id' => $this->user_id,
            'team_id' => $this->team_id,
            'year_id' => $this->year_id,
            'position' => $this->position,
            'tee_selection' => $this->tee_selection,
            'on_leave' => $this->on_leave ? 1 : 0,
            'champion' => $this->champion ? 1 : 0,
            'substitute' => $this->substitute,
        ]);

        if ((int) $this->hc_first !== (int) $this->player->hc_first) {
            $this->updateStartingHandicap((int) $this->hc_first);
        }

        $this->modal('player-edit')->close();
    }

    /**
     * Change the handicap a player starts the season with, and recompute the quarters that carry it forward.
     */
    protected function updateStartingHandicap(int $handicap): void
    {
        $this->player->update(['hc_first' => $handicap]);

        $seasonStarted = $this->player->year->active
            && Week::where('year_id', $this->player->year_id)->where('week_date', '<=', Carbon::yesterday())->exists();

        if ($seasonStarted) {
            UpdateHandicaps::dispatchSync($this->player->fresh());
        } else {
            $this->player->update(['hc_current' => $handicap]);
        }
    }

    public function remove()
    {
        $this->modal('player-remove')->show();
    }

    public function with(): array
    {
        return [
            'teams' => Team::where('year_id', $this->year_id)->orderBy('name', 'asc')->get(),
            'users' => User::orderBy('name', 'asc')->get(),
            'notes' => Note::where('player_id', $this->player->id)->latest()->get(),
        ];
    }
}
?>

<flux:table.row data-player-id="{{ $player->id }}">
    <flux:table.cell variant="strong">
        <div class="flex items-center gap-2">
            {{ $player->year->name }}
            @if ($player->year->active)
                <flux:badge color="green" size="sm" inset="top bottom">Current</flux:badge>
            @endif
            @if ($player->champion)
                <flux:icon.trophy variant="mini" class="size-4 text-amber-500" />
            @endif
        </div>
    </flux:table.cell>

    <flux:table.cell>
        Team {{ $player->team?->name }}
        <span class="ms-1 rounded bg-zinc-100 px-1.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">#{{ $player->position }}</span>
    </flux:table.cell>

    <flux:table.cell class="tabular-nums">{{ $player->won }}-{{ $player->lost }}-{{ $player->tied }}</flux:table.cell>

    <flux:table.cell align="end" class="tabular-nums font-medium text-zinc-900! dark:text-white!">{{ $player->points }}</flux:table.cell>

    <flux:table.cell align="end" class="tabular-nums">{{ format_handicap($player->hc_current) }}</flux:table.cell>

    <flux:table.cell>
        <flux:dropdown align="end" offset="-15">
            <flux:button icon="ellipsis-horizontal" size="sm" variant="ghost" inset="top bottom" />

            <flux:menu class="min-w-32">
                <flux:menu.item wire:click="edit" icon="pencil-square">Edit</flux:menu.item>
                <flux:modal.trigger :name="'player-notes-'.$player->id">
                    <flux:menu.item icon="chat-bubble-left-ellipsis">Notes ({{ $notes->count() }})</flux:menu.item>
                </flux:modal.trigger>
                <flux:menu.item wire:click="remove" icon="trash" variant="danger">Remove</flux:menu.item>
            </flux:menu>
        </flux:dropdown>

        <flux:modal name="player-remove" class="min-w-[22rem]">
            <form class="space-y-6" wire:submit="$parent.remove({{ $player->id }})">
                <div>
                    <flux:heading size="lg">Remove player?</flux:heading>

                    <flux:subheading>
                        <p>You're about to delete this player.</p>
                        <p>This action cannot be reversed.</p>
                    </flux:subheading>
                </div>

                <div class="flex space-x-2">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>

                    <flux:button type="submit" variant="danger">Remove player</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal :name="'player-notes-'.$player->id" class="md:w-96" variant="flyout">
            <div class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ $player->year->name }} notes</flux:heading>
                    <flux:subheading>Active notes show on {{ $player->user->name }}'s score page.</flux:subheading>
                </div>

                <form wire:submit="addNote" class="space-y-3">
                    <flux:textarea wire:model="newNote" label="New note" rows="3" />
                    <flux:button type="submit" size="sm" variant="primary">Add note</flux:button>
                </form>

                @foreach ($notes as $note)
                    <div wire:key="note-{{ $note->id }}" class="border-t border-zinc-200 pt-3 dark:border-zinc-700">
                        <flux:text class="{{ $note->active ? '' : 'line-through opacity-60' }}">{{ $note->note }}</flux:text>
                        <div class="mt-2 flex gap-2">
                            <flux:button size="xs" variant="ghost" wire:click="toggleNote({{ $note->id }})">{{ $note->active ? 'Hide' : 'Show' }}</flux:button>
                            <flux:button size="xs" variant="ghost" wire:click="deleteNote({{ $note->id }})" wire:confirm="Delete this note?">Delete</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        </flux:modal>

        <flux:modal name="player-edit" class="md:w-96" variant="flyout">
            <form wire:submit="update" class="space-y-6">
                <div>
                    <flux:heading size="lg">Edit player</flux:heading>
                    <flux:subheading>Update a player profile on the site.</flux:subheading>
                </div>

				<flux:heading>{{ $player->year->name }} Season</flux:heading>

				<flux:select wire:model="team_id" label="Team">
					<flux:select.option value="">Select a team</flux:select.option>
					@foreach ($teams as $team)
						<flux:select.option value="{{ $team->id }}">{{ $team->name }}</flux:select.option>
					@endforeach
				</flux:select>

				<flux:input wire:model="hc_first" type="number" label="Starting handicap" description="The handicap for weeks 1 to 5, or until a substitute's first handicap update." />

				<flux:select wire:model="tee_selection" label="Tee Selection">
					<flux:select.option value="">White Tees</flux:select.option>
					<flux:select.option value="yellow">Yellow Tees</flux:select.option>
				</flux:select>

				<flux:select wire:model="position" label="Position">
					<flux:select.option value="1">1</flux:select.option>
					<flux:select.option value="2">2</flux:select.option>
					<flux:select.option value="3">3</flux:select.option>
					<flux:select.option value="4">4</flux:select.option>
				</flux:select>

				<flux:select wire:model="substitute" label="Substitute">
					<flux:select.option value="">Select a sub</flux:select.option>
					@foreach ($users as $user)
						<flux:select.option value="{{ $user->id }}">{{ $user->name }}</flux:select.option>
					@endforeach
				</flux:select>

                <flux:checkbox wire:model="on_leave" label="On Leave" />

                <flux:checkbox wire:model="champion" label="Individual Champion" />

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">Update player</flux:button>
                </div>
            </form>
        </flux:modal>
    </flux:table.cell>
</flux:table.row>
