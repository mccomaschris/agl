<?php

use App\Models\Year;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.admin')]
#[Title('All Years')]
class extends Component
{
    use WithPagination;

    public $name = '';

    public $start_date = '';

    public $skip_date = '';

    public $active = '';

    public function rules()
    {
        return [
            'name' => [
                'required',
                'string',
                Rule::unique('years'),
            ],
            'start_date' => 'nullable|date',
            'skip_date' => 'nullable|date',
            'active' => 'nullable|boolean',
        ];
    }

    public function remove($id)
    {
        $year = Year::findOrFail($id);

        Flux::modal('year-remove-'.$year->id)->close();

        if ($year->weeks()->exists() || $year->players()->exists()) {
            Flux::toast(variant: 'danger', text: 'This year has weeks or players, so it cannot be deleted.');

            return;
        }

        $year->teams()->delete();
        $year->delete();

        $this->resetPage();

        Flux::toast('Year deleted successfully.');
    }

    public function save()
    {
        $this->validate();

        $year = Year::create([
            'name' => $this->name,
            'active' => $this->active ? 1 : 0,
            'start_date' => $this->start_date,
            'skip_date' => $this->skip_date,
        ]);

        $others = Year::where('active', 1)->where('id', '!=', $year->id)->get();

        foreach ($others as $other) {
            $other->update(['active' => 0]);
        }

        $this->reset(['name', 'active', 'start_date', 'skip_date']);

        $this->modal('year-add')->close();

        Flux::toast('Year created successfully.');
    }

    public function with(): array
    {
        return [
            'years' => Year::orderby('name', 'desc')->paginate(25),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Seasons" description="Each league year. Only one season is active at a time.">
        <x-slot:actions>
            <flux:modal.trigger name="year-add">
                <flux:button variant="primary" icon="plus">Add season</flux:button>
            </flux:modal.trigger>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.panel :padded="false">

        <div class="px-4 pb-2">

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Season</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column>First week</flux:table.column>
                    <flux:table.column>Skipped week</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
        
                <flux:table.rows>
                    @foreach ($years as $year)
                        <livewire:admin.years.year :$year :key="$year->id" />
                    @endforeach
                </flux:table.rows>
            </flux:table>

        </div>

    </x-admin.panel>
    <flux:modal name="year-add" class="md:w-96" variant="flyout">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">Add season</flux:heading>
                <flux:subheading>To create the teams and schedule too, use <flux:link href="{{ route('admin.seasons.create') }}" wire:navigate>Set up a new season</flux:link> instead.</flux:subheading>
            </div>

            <flux:input wire:model="name" label="Season" placeholder="{{ now()->year + 1 }}" />

            <flux:date-picker wire:model="start_date" label="First week" />

            <flux:date-picker wire:model="skip_date" label="Skipped week" description="Optional. A Thursday with no match, like July 4th." />

            <flux:switch wire:model="active" label="Make this the current season" align="left" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Add season</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
