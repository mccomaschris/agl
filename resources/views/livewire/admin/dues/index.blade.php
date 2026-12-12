<?php

use App\Models\Player;
use App\Models\Score;
use App\Models\Year;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Dues')]
class extends Component
{
    public const FULL_DUES = 70;

    public const WEEKLY_DUES = 3.5;

    public const WEEKS_FOR_PAYOUT = 10;

    public $yearId;

    /** @var array<int, string> */
    public array $paid = [];

    public function mount(): void
    {
        $this->yearId = Year::where('active', 1)->value('id') ?? Year::orderBy('name', 'desc')->value('id');
    }

    public function savePaid(int $playerId): void
    {
        $this->validate(["paid.{$playerId}" => 'nullable|numeric|min:0']);

        Player::where('year_id', $this->yearId)->findOrFail($playerId)
            ->update(['dues_paid' => $this->paid[$playerId] ?: 0]);

        Flux::toast('Dues saved.');
    }

    public function with(): array
    {
        $players = Player::with('user', 'team')
            ->where('year_id', $this->yearId)
            ->orderBy('team_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $originalIds = Player::where('year_id', $this->yearId)->firstInPosition()->pluck('id');

        $weeksCovered = Score::where('score_type', 'weekly_score')->whereIn('player_id', $players->pluck('id'))
            ->selectRaw('player_id, count(*) as total')->groupBy('player_id')->pluck('total', 'player_id');

        $weeksPlayed = Score::where('score_type', 'weekly_score')->whereIn('player_id', $players->pluck('id'))
            ->where('gross', '>', 0)->where('absent', false)
            ->selectRaw('player_id, count(*) as total')->groupBy('player_id')->pluck('total', 'player_id');

        $rows = $players->map(function (Player $player) use ($originalIds, $weeksCovered, $weeksPlayed) {
            $this->paid[$player->id] ??= (string) (float) $player->dues_paid;

            $owed = $originalIds->contains($player->id)
                ? self::FULL_DUES
                : self::WEEKLY_DUES * ($weeksCovered[$player->id] ?? 0);

            return [
                'player' => $player,
                'substitute' => ! $originalIds->contains($player->id),
                'owed' => $owed,
                'balance' => $owed - (float) $player->dues_paid,
                'played' => (int) ($weeksPlayed[$player->id] ?? 0),
            ];
        });

        return [
            'rows' => $rows,
            'years' => Year::orderBy('name', 'desc')->get(),
            'totalPaid' => $players->sum('dues_paid'),
            'totalOwed' => $rows->sum('owed'),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Dues" :description="'Members owe $'.$this::FULL_DUES.'. Substitutes owe $'.number_format($this::WEEKLY_DUES, 2).' for each week they cover. Payouts need '.$this::WEEKS_FOR_PAYOUT.' weeks played.'" />

    <div class="grid gap-4 sm:grid-cols-[16rem_1fr_1fr] sm:items-end">
        <flux:select wire:model.live="yearId" label="Season">
            @foreach ($years as $year)
                <flux:select.option :value="$year->id">{{ $year->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <x-admin.stat icon="banknotes" label="Collected" :value="'$'.number_format($totalPaid, 2)" :hint="'of $'.number_format($totalOwed, 2).' owed'" />
        <x-admin.stat icon="exclamation-circle" label="Still owed" :value="$rows->where('balance', '>', 0)->count().' players'" :hint="'$'.number_format(max(0, $totalOwed - $totalPaid), 2).' outstanding'" />
    </div>

    <x-admin.panel :padded="false">
        <div class="px-4 pb-2">
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Player</flux:table.column>
            <flux:table.column>Team</flux:table.column>
            <flux:table.column>Owed</flux:table.column>
            <flux:table.column>Paid</flux:table.column>
            <flux:table.column>Balance</flux:table.column>
            <flux:table.column>Weeks played</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($rows as $row)
                <flux:table.row :key="$row['player']->id">
                    <flux:table.cell variant="strong">
                        {{ $row['player']->user->name }}
                        @if ($row['substitute'])
                            <flux:badge size="sm" inset="top bottom">Sub</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>Team {{ $row['player']->team?->name }} #{{ $row['player']->position }}</flux:table.cell>
                    <flux:table.cell>${{ number_format($row['owed'], 2) }}</flux:table.cell>
                    <flux:table.cell>
                        <div class="w-24"><flux:input size="sm" type="number" step="0.01" min="0" wire:model="paid.{{ $row['player']->id }}" wire:change="savePaid({{ $row['player']->id }})" /></div>
                    </flux:table.cell>
                    <flux:table.cell>
                        @if ($row['balance'] <= 0)
                            <flux:badge color="emerald" size="sm" inset="top bottom">Paid</flux:badge>
                        @else
                            <flux:badge color="red" size="sm" inset="top bottom">${{ number_format($row['balance'], 2) }} due</flux:badge>
                        @endif
                    </flux:table.cell>
                    <flux:table.cell>
                        {{ $row['played'] }}
                        @if ($row['played'] < $this::WEEKS_FOR_PAYOUT)
                            <flux:text size="sm" class="inline">(not yet payout eligible)</flux:text>
                        @endif
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
        </div>
    </x-admin.panel>
</div>
