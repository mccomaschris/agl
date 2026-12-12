<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

new
#[Layout('components.layouts.admin')]
#[Title('All Users')]
class extends Component
{
    use WithPagination;

    #[Validate('string|required|unique:users,username')]
    public $username = '';

    #[Validate('string|required')]
    public $name = '';

    #[Validate('string|email|nullable')]
    public $email = '';

    #[Validate('string|nullable')]
    public $phone = '';

    #[Validate('boolean|nullable')]
    public $admin = '';

    #[Validate('boolean|nullable')]
    public $active = '';

    #[Validate('string|nullable')]
    public $search = '';

    public $filterActive = '';

    public $filterAdmin = '';

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterActive()
    {
        $this->resetPage();
    }

    public function updatedFilterAdmin()
    {
        $this->resetPage();
    }

    public function remove($id)
    {
        $user = User::findOrFail($id);

        Flux::modal('user-remove-'.$user->id)->close();

        if ($user->players()->exists()) {
            Flux::toast(variant: 'danger', text: 'This user has played in the league, so mark them inactive instead of deleting them.');

            return;
        }

        $user->delete();

        $this->resetPage();

        Flux::toast('User has been deleted.');
    }

    public function save()
    {
        $this->validate();

        User::create([
            'username' => $this->username,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'admin' => $this->admin ? 1 : 0,
            'active' => $this->active ? 1 : 0,
            'password' => bcrypt('password'),
        ]);

        $this->reset(['username', 'name', 'email', 'phone', 'admin', 'active']);

        $this->modal('user-add')->close();

        Flux::toast('User has been created.');
    }

    protected function applySearch($query)
    {
        return $this->search === ''
            ? $query
            : $query->where('name', 'like', '%'.$this->search.'%');
    }

    public function with(): array
    {
        $users = User::query();

        $users = $this->applySearch($users);

        if ($this->filterActive !== '') {
            $users->where('active', $this->filterActive);
        }

        if ($this->filterAdmin !== '') {
            $users->where('admin', $this->filterAdmin);
        }

        $users = $users->orderby('name', 'asc')->paginate(20);

        return [
            'users' => $users,
            'emails' => User::where('active', 1)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->pluck('email')
                ->toArray(),
        ];
    }
}; ?>

<div class="space-y-6">
    <x-admin.page-header title="Members" description="Everyone with an account, past and present. Inactive members stay for league history.">
        <x-slot:actions>
            <div x-data="{ copy(text) { navigator.clipboard.writeText(text).then(() => Flux.toast({ heading: 'Copied', text: 'Every email address is on your clipboard.', variant: 'success' })) } }">
                <flux:button icon="clipboard-document" @click="copy('{{ implode(', ', $emails) }}')">Copy emails</flux:button>
            </div>

            <flux:modal.trigger name="user-add">
                <flux:button variant="primary" icon="user-plus">Add member</flux:button>
            </flux:modal.trigger>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.panel :padded="false">
        <div class="grid gap-3 border-b border-zinc-100 p-4 sm:grid-cols-[1fr_auto_auto] dark:border-zinc-800">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Search by name" clearable />
            <flux:select wire:model.live="filterActive" class="sm:w-40">
                <flux:select.option value="">All statuses</flux:select.option>
                <flux:select.option value="1">Active</flux:select.option>
                <flux:select.option value="0">Inactive</flux:select.option>
            </flux:select>
            <flux:select wire:model.live="filterAdmin" class="sm:w-40">
                <flux:select.option value="">All roles</flux:select.option>
                <flux:select.option value="1">Admins</flux:select.option>
                <flux:select.option value="0">Members</flux:select.option>
            </flux:select>
        </div>

        <div class="px-4 pb-2">
            <flux:table :paginate="$users">
                <flux:table.columns>
                    <flux:table.column>Member</flux:table.column>
                    <flux:table.column class="max-md:hidden">Phone</flux:table.column>
                    <flux:table.column>Status</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($users as $user)
                        <livewire:admin.users.user :$user :key="$user->id" />
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="4" class="py-10 text-center">No members match those filters.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    </x-admin.panel>

    <flux:modal name="user-add" class="md:w-96" variant="flyout">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">Add user</flux:heading>
                <flux:subheading>Create a new user for the site</flux:subheading>
            </div>

			<flux:input wire:model="username" label="Username" />

			<flux:input wire:model="name" label="Name" />

			<flux:input type="email" wire:model="email" label="Email" />

			<flux:input type="phone" wire:model="phone" label="Phone" />

			<flux:checkbox wire:model="admin" label="Site Admin" />

			<flux:checkbox wire:model="active" label="Active User" />

            <div class="flex">
                <flux:spacer />
                <flux:button type="submit" variant="primary">Save changes</flux:button>
            </div>
        </form>
    </flux:modal>

</div>
