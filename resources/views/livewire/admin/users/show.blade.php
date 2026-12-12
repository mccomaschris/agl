<?php

use App\Models\Note;
use App\Models\Player;
use App\Models\Score;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Show User')]
class extends Component
{
    public User $user;

    public function remove($id)
    {
        $player = Player::where('user_id', $this->user->id)->findOrFail($id);

        Flux::modal('player-remove')->close();

        if (Score::where('player_id', $player->id)->played()->exists()) {
            Flux::toast(variant: 'danger', text: 'This player has scores entered, so they cannot be deleted.');

            return;
        }

        Score::where('player_id', $player->id)->delete();
        Note::where('player_id', $player->id)->delete();
        $player->delete();

        Flux::toast('Player deleted successfully.');
    }

    public function with(): array
    {
        return [
            'players' => Player::with('year', 'team')
                ->join('years', 'years.id', '=', 'players.year_id')
                ->where('players.user_id', $this->user->id)
                ->orderBy('years.name', 'desc')
                ->select('players.*')
                ->get(),
        ];
    }
}; ?>

<div class="space-y-6">
    <flux:breadcrumbs>
        <flux:breadcrumbs.item href="{{ route('admin.users.index') }}" wire:navigate>Members</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $user->name }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>

    <div class="flex flex-col gap-4 border-b border-zinc-200 pb-6 sm:flex-row sm:items-center dark:border-zinc-700">
        <flux:avatar size="lg" :initials="collect(explode(' ', $user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('')" class="bg-green-100! text-green-800!" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <flux:heading size="xl" level="1">{{ $user->name }}</flux:heading>
                <flux:badge :color="$user->active ? 'green' : 'zinc'" size="sm">{{ $user->active ? 'Active' : 'Inactive' }}</flux:badge>
                @if ($user->admin)
                    <flux:badge color="green" size="sm" icon="shield-check">Admin</flux:badge>
                @endif
            </div>
            <flux:text class="mt-1">
                {{ collect([$user->email, $user->phone])->filter()->join(' · ') ?: 'No contact details on file' }}
            </flux:text>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat icon="calendar" label="Seasons played" :value="$players->count()" :hint="$players->isNotEmpty() ? $players->last()->year->name.' to '.$players->first()->year->name : 'Never played'" />
        <x-admin.stat icon="trophy" label="Career record" :value="$players->sum('won').'-'.$players->sum('lost').'-'.$players->sum('tied')" hint="Won, lost, tied" />
        <x-admin.stat icon="star" label="Career points" :value="$players->sum('points')" :hint="($players->sum('won') + $players->sum('lost') + $players->sum('tied')) ? round($players->sum('won') / ($players->sum('won') + $players->sum('lost') + $players->sum('tied')) * 100).'% matches won' : null" />
        <x-admin.stat icon="sparkles" label="Championships" :value="$players->where('champion', 1)->count()" hint="Individual titles" />
    </div>

    <x-admin.panel heading="Seasons" description="Edit a season to change team, position, tees, or starting handicap." :padded="false">
        <div class="px-4 pb-2">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Season</flux:table.column>
                    <flux:table.column>Team</flux:table.column>
                    <flux:table.column>Record</flux:table.column>
                    <flux:table.column align="end">Points</flux:table.column>
                    <flux:table.column align="end">Handicap</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($players as $player)
                        <livewire:admin.players.player :$player :key="$player->id" />
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-10 text-center">{{ $user->name }} hasn't played a season yet.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </x-admin.panel>
</div>
