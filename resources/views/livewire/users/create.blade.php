<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public User $user;
    public ?string $password = null;
    public ?string $password_confirmation = null;
    public bool $modal = false;

    public function mount(): void
    {
        $this->user = new User();
    }

    public function rules(): array
    {
        return [
            'user.name' => [
                'required',
                'string',
                'max:255',
            ],
            'user.email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    public function save(): void
    {
        $this->validate();

        $this->user->password = bcrypt($this->password);
        $this->user->email_verified_at = now();
        $this->user->save();

        $this->dispatch('created');

        $this->reset();
        $this->user = new User();

        $this->success();
    }
}; ?>

<div>
    <x-button :text="__('Create New User')" wire:click="$toggle('modal')" round />

    <x-modal :title="__('Create New User')" wire x-on:open="$tsui.focus('name')">
        <form id="user-create" wire:submit="save" class="space-y-4">
            <div>
                <x-input label="{{ __('Name') }} *"
                         x-ref="name"
                         wire:model="user.name"
                         required />
            </div>

            <div>
                <x-input label="{{ __('Email') }} *"
                         wire:model="user.email"
                         required />
            </div>

            <div>
                <x-password label="{{ __('Password') }} *"
                            wire:model="password"
                            rules
                            generator="password_confirmation"
                            required />
            </div>

            <div>
                <x-password label="{{ __('Confirm Password') }} *"
                            wire:model="password_confirmation"
                            rules
                            required />
            </div>
        </form>
        <x-slot:footer>
            <x-button submit form="user-create" :text="__('Save')" loading="save" round />
        </x-slot:footer>
    </x-modal>
</div>
