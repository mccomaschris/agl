<?php

use App\Models\Alert;
use App\Models\Player;
use App\Models\Score;
use App\Models\Team;
use App\Models\Waitlist;
use App\Models\Week;
use App\Models\Year;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class extends Component
{
    public ?int $editingId = null;

    public string $icon = 'information-circle';

    public string $title = '';

    public string $message = '';

    public bool $active = true;

    public function editAlert(Alert $alert): void
    {
        $this->editingId = $alert->id;
        $this->icon = $alert->icon;
        $this->title = $alert->title;
        $this->message = $alert->message;
        $this->active = $alert->active;
    }

    public function saveAlert(): void
    {
        $this->validate([
            'icon' => 'required|string|max:100',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        if ($this->editingId) {
            Alert::find($this->editingId)->update([
                'icon' => $this->icon,
                'title' => $this->title,
                'message' => $this->message,
                'active' => $this->active,
            ]);
        } else {
            Alert::create([
                'icon' => $this->icon,
                'title' => $this->title,
                'message' => $this->message,
                'active' => $this->active,
            ]);
        }

        $this->reset(['editingId', 'icon', 'title', 'message', 'active']);
        $this->icon = 'information-circle';
        $this->active = true;
    }

    public function toggleAlert(Alert $alert): void
    {
        $alert->update(['active' => ! $alert->active]);
    }

    public function deleteAlert(Alert $alert): void
    {
        $alert->delete();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'title', 'message']);
        $this->icon = 'information-circle';
        $this->active = true;
    }

    public function with(): array
    {
        $season = Year::where('active', 1)->first();

        $weeks = $season ? Week::where('year_id', $season->id)->orderBy('week_order')->get() : collect();
        $playedWeeks = $weeks->filter(fn (Week $week) => $week->week_date->lt(Carbon::today()));
        $lastWeek = $playedWeeks->last();
        $nextWeek = $weeks->first(fn (Week $week) => $week->week_date->gte(Carbon::today()));

        $lastWeekScores = $lastWeek
            ? Score::where('score_type', 'weekly_score')->where('foreign_key', $lastWeek->id)
            : null;

        $players = $season ? Player::where('year_id', $season->id)->get() : collect();

        return [
            'alerts' => Alert::latest()->get(),
            'season' => $season,
            'weekCount' => $weeks->count(),
            'playedCount' => $playedWeeks->count(),
            'lastWeek' => $lastWeek,
            'nextWeek' => $nextWeek,
            'lastWeekEntered' => $lastWeekScores ? (clone $lastWeekScores)->played()->count() : 0,
            'lastWeekTotal' => $lastWeekScores ? $lastWeekScores->count() : 0,
            'duesPaidCount' => $players->where('dues_paid', '>', 0)->count(),
            'playerCount' => $players->count(),
            'waitlistCount' => Waitlist::where('active', true)->count(),
            'standings' => $season ? Team::with('onePlayer')->where('year_id', $season->id)->standings()->take(6)->get() : collect(),
        ];
    }
}; ?>

<div class="space-y-8">
    <x-admin.page-header
        :eyebrow="$season ? $season->name.' season' : null"
        title="Dashboard"
        description="Where the season stands and what needs doing next."
    >
        <x-slot:actions>
            @if ($lastWeek)
                <flux:button variant="primary" icon="pencil-square" href="{{ route('week-score-edit', $lastWeek) }}" wire:navigate>Enter week {{ $lastWeek->week_order }} scores</flux:button>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if ($season)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-admin.stat
                icon="flag"
                label="Season progress"
                :value="$playedCount.' / '.$weekCount"
                :hint="$weekCount ? round($playedCount / $weekCount * 100).'% of weeks played' : 'No weeks scheduled'"
                :href="route('admin.weeks.index')"
            />
            <x-admin.stat
                icon="calendar-days"
                label="Next match"
                :value="$nextWeek ? $nextWeek->week_date->format('M j') : 'Done'"
                :hint="$nextWeek ? 'Week '.$nextWeek->week_order.' · '.$nextWeek->side_games : 'Regular season complete'"
            />
            <x-admin.stat
                icon="clipboard-document-check"
                label="Last week's scores"
                :value="$lastWeek ? $lastWeekEntered.' / '.$lastWeekTotal : '—'"
                :hint="$lastWeek ? 'Week '.$lastWeek->week_order.' rounds entered' : 'No weeks played yet'"
                :href="$lastWeek ? route('week-score-edit', $lastWeek) : null"
            />
            <x-admin.stat
                icon="banknotes"
                label="Dues"
                :value="$duesPaidCount.' / '.$playerCount"
                :hint="'Players with a payment · '.$waitlistCount.' on waitlist'"
                :href="route('admin.dues.index')"
            />
        </div>

        @if ($weekCount)
            <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-800" role="progressbar" aria-valuenow="{{ $playedCount }}" aria-valuemax="{{ $weekCount }}">
                <div class="h-full rounded-full bg-green-500" style="width: {{ $playedCount / $weekCount * 100 }}%"></div>
            </div>
        @endif
    @else
        <flux:callout icon="sparkles" color="green">
            <flux:callout.heading>No active season</flux:callout.heading>
            <flux:callout.text>Set up the next season to create its teams, schedule, and score sheets.</flux:callout.text>
            <x-slot name="actions">
                <flux:button size="sm" href="{{ route('admin.seasons.create') }}">Set up a season</flux:button>
            </x-slot>
        </flux:callout>
    @endif

    <div class="grid gap-6 lg:grid-cols-5">
        <x-admin.panel class="lg:col-span-2" heading="Team standings" :padded="false">
            <x-slot:actions>
                <flux:button size="sm" variant="ghost" href="{{ route('admin.teams.index') }}" wire:navigate icon:trailing="arrow-right">Teams</flux:button>
            </x-slot:actions>

            @forelse ($standings as $team)
                <div wire:key="standing-{{ $team->id }}" class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3 last:border-0 dark:border-zinc-800">
                    <span @class([
                        'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums',
                        'bg-green-500 text-white' => $loop->first,
                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $loop->first,
                    ])>{{ $loop->iteration }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">Team {{ $team->name }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ $team->onePlayer?->user->name }}</p>
                    </div>
                    <span class="text-sm font-semibold text-zinc-900 tabular-nums dark:text-white">{{ $team->points + $team->additional_points }} pts</span>
                </div>
            @empty
                <flux:text class="px-5 py-4">No teams this season.</flux:text>
            @endforelse
        </x-admin.panel>

        <x-admin.panel class="lg:col-span-3" heading="Homepage alerts" description="Short notices shown at the top of the public site, like rain-outs or banquet reminders.">
            <div class="space-y-3">
                @forelse ($alerts as $alert)
                    <div wire:key="alert-{{ $alert->id }}" @class([
                        'flex items-start gap-3 rounded-lg border p-3',
                        'border-green-200 bg-green-50/60 dark:border-green-900 dark:bg-green-900/20' => $alert->active,
                        'border-zinc-200 opacity-70 dark:border-zinc-700' => ! $alert->active,
                    ])>
                        <flux:icon :name="$alert->icon" class="mt-0.5 size-5 shrink-0 text-green-700 dark:text-green-400" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $alert->title }}</span>
                                <flux:badge :color="$alert->active ? 'green' : 'zinc'" size="sm">{{ $alert->active ? 'Live' : 'Hidden' }}</flux:badge>
                            </div>
                            <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $alert->message }}</p>
                        </div>
                        <flux:dropdown align="end">
                            <flux:button icon="ellipsis-horizontal" size="sm" variant="ghost" />
                            <flux:menu>
                                <flux:menu.item icon="pencil-square" wire:click="editAlert({{ $alert->id }})">Edit</flux:menu.item>
                                <flux:menu.item :icon="$alert->active ? 'eye-slash' : 'eye'" wire:click="toggleAlert({{ $alert->id }})">{{ $alert->active ? 'Hide from homepage' : 'Show on homepage' }}</flux:menu.item>
                                <flux:menu.separator />
                                <flux:menu.item icon="trash" variant="danger" wire:click="deleteAlert({{ $alert->id }})" wire:confirm="Delete this alert?">Delete</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-zinc-300 p-4 text-center dark:border-zinc-700">
                        <flux:text size="sm">No alerts yet. Anything you add below appears on the homepage.</flux:text>
                    </div>
                @endforelse
            </div>

            <flux:separator class="my-5" />

            <form wire:submit="saveAlert" class="space-y-4">
                <flux:heading>{{ $editingId ? 'Edit alert' : 'New alert' }}</flux:heading>

                <div class="grid gap-4 sm:grid-cols-[auto_1fr]">
                    <flux:field>
                        <flux:label>Icon</flux:label>
                        <div class="flex items-center gap-2">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 text-green-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-green-400">
                                <flux:icon :name="in_array($icon, ['information-circle', 'exclamation-triangle', 'cloud', 'calendar-days', 'trophy', 'megaphone']) ? $icon : 'information-circle'" class="size-5" />
                            </span>
                            <flux:select wire:model.live="icon" class="sm:w-44">
                                <flux:select.option value="information-circle">Information</flux:select.option>
                                <flux:select.option value="exclamation-triangle">Warning</flux:select.option>
                                <flux:select.option value="cloud">Weather</flux:select.option>
                                <flux:select.option value="calendar-days">Schedule</flux:select.option>
                                <flux:select.option value="trophy">Tournament</flux:select.option>
                                <flux:select.option value="megaphone">Announcement</flux:select.option>
                                @unless (in_array($icon, ['information-circle', 'exclamation-triangle', 'cloud', 'calendar-days', 'trophy', 'megaphone']))
                                    <flux:select.option :value="$icon">{{ $icon }}</flux:select.option>
                                @endunless
                            </flux:select>
                        </div>
                        <flux:error name="icon" />
                    </flux:field>

                    <flux:input wire:model="title" label="Title" placeholder="Rain-out tonight" />
                </div>

                <flux:textarea wire:model="message" label="Message" rows="2" placeholder="Course is closed. Week 12 moves to next Thursday." />

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <flux:switch wire:model="active" label="Show on homepage" align="left" />

                    <div class="flex gap-2">
                        @if ($editingId)
                            <flux:button type="button" variant="ghost" wire:click="cancelEdit">Cancel</flux:button>
                        @endif
                        <flux:button type="submit" variant="primary">{{ $editingId ? 'Save alert' : 'Add alert' }}</flux:button>
                    </div>
                </div>
            </form>
        </x-admin.panel>
    </div>
</div>
