<?php

use App\Jobs\ResetPassword;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public $username;

    #[Validate('string|required')]
    public $name = '';

    #[Validate('string|nullable|email')]
    public $email = '';

    #[Validate('string|nullable')]
    public $phone = '';

    #[Validate('boolean|nullable')]
    public $admin = false;

    #[Validate('boolean|nullable')]
    public $active = false;

    public $newPassword = '';

    public function mount()
    {
        $this->username = $this->user->username;
        $this->name = $this->user->name;
        $this->email = $this->user->email;
        $this->phone = $this->user->phone;
        $this->admin = $this->user->admin;
        $this->active = $this->user->active;
    }

    protected function rules()
    {
        return [
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($this->user),
            ],
        ];
    }

    public function update()
    {
        $this->validate();

        $this->user->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'admin' => $this->admin ? 1 : 0,
            'active' => $this->active ? 1 : 0,
        ]);

        $this->modal('user-edit-'.$this->user->id)->close();

        Flux::toast('User has been saved.');
    }

    public function toggleActive()
    {
        $this->user->update(['active' => ! $this->user->active]);

        $this->active = $this->user->active;

        Flux::toast($this->user->active ? 'User marked active.' : 'User marked inactive.');
    }

    public function resetPassword()
    {
        ResetPassword::dispatch($this->user);

        Flux::toast(
            heading: 'Password reset',
            text: 'The user\'s password has been reset and emailed.',
            variant: 'success',
        );
    }

    public function remove()
    {
        $this->modal('user-remove')->show();
    }
}
?>

<flux:table.row data-user-id="{{ $user->id }}">
    <flux:table.cell>
        <div class="flex items-center gap-3">
            <flux:avatar size="sm" :initials="collect(explode(' ', $user->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('')" @class(['bg-green-100! text-green-800!' => $user->active]) />
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <flux:link href="{{ route('admin.users.show', $user) }}" wire:navigate variant="ghost" class="font-medium text-zinc-900! dark:text-white!">{{ $user->name }}</flux:link>
                    @if ($user->admin)
                        <flux:badge size="sm" color="green" icon="shield-check" inset="top bottom">Admin</flux:badge>
                    @endif
                </div>
                <p class="truncate text-xs text-zinc-500">{{ $user->email ?: 'No email on file' }}</p>
            </div>
        </div>
    </flux:table.cell>

    <flux:table.cell class="tabular-nums max-md:hidden">{{ $user->phone ?: '—' }}</flux:table.cell>

    <flux:table.cell>
        @if ($user->active)
            <flux:badge color="green" size="sm" inset="top bottom">Active</flux:badge>
        @else
            <flux:badge color="zinc" size="sm" inset="top bottom">Inactive</flux:badge>
        @endif
    </flux:table.cell>

    <flux:table.cell>
        <flux:dropdown align="end" offset="-15">
            <flux:button icon="ellipsis-horizontal" size="sm" variant="ghost" inset="top bottom" />

            <flux:menu class="min-w-32">
				<flux:modal.trigger :name="'user-edit-'.$user->id">
					<flux:menu.item icon="pencil-square">Edit</flux:menu.item>
				</flux:modal.trigger>
				<flux:menu.item wire:click="toggleActive" icon="arrow-path">Mark {{ $user->active ? 'Inactive' : 'Active' }}</flux:menu.item>
				<flux:menu.item wire:click="resetPassword" icon="lock-closed">Reset Password</flux:menu.item>
				<flux:modal.trigger :name="'user-remove-'.$user->id">
					<flux:menu.item icon="trash" variant="danger">Remove</flux:menu.item>
				</flux:modal.trigger>
            </flux:menu>
        </flux:dropdown>

        <flux:modal :name="'user-remove-'.$user->id" class="min-w-[22rem]">
            <form class="space-y-6" wire:submit="$parent.remove({{ $user->id }})">
                <div>
                    <flux:heading size="lg">Remove user?</flux:heading>

                    <flux:subheading>
                        <p>You're about to delete this user.</p>
                        <p>This action cannot be reversed.</p>
                    </flux:subheading>
                </div>

                <div class="flex space-x-2">
                    <flux:spacer />

                    <flux:modal.close>
                        <flux:button variant="ghost">Cancel</flux:button>
                    </flux:modal.close>

                    <flux:button type="submit" variant="danger">Remove user</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal :name="'user-edit-'.$user->id" class="md:w-96" variant="flyout">
            <form wire:submit="update" class="space-y-6">
                <div>
                    <flux:heading size="lg">Edit member</flux:heading>
                    <flux:subheading>Update a user on the site.</flux:subheading>
                </div>

                <flux:input disabled wire:model="username" label="Username" />

                <flux:input wire:model="name" label="Name" />

                <flux:input type="email" wire:model="email" label="Email" />

                <flux:input type="phone" wire:model="phone" label="Phone" />

                <flux:checkbox wire:model="admin" label="Site Admin" />

				<flux:checkbox wire:model="active" label="Active User" />

                <div class="flex">
                    <flux:spacer />

                    <flux:button type="submit" variant="primary">Update user</flux:button>
                </div>
            </form>
        </flux:modal>
    </flux:table.cell>
</flux:table.row>
