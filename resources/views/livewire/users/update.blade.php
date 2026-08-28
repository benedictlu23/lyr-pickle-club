<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public ?User $user = null;
    public ?string $password = null;
    public ?string $password_confirmation = null;
    public bool $modal = false;

    #[On('load::user')]
    public function load(User $user): void
    {
        $this->user  = $user;
        $this->modal = true;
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
                Rule::unique('users', 'email')->ignore($this->user?->id),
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

        $this->user->password = when($this->password !== null, bcrypt($this->password), $this->user->password);
        $this->user->save();

        $this->dispatch('updated');

        $this->reset();

        $this->success();
    }
}; ?>

<div>
    <x-modal :title="__('Update User: #:id', ['id' => $user?->id])" wire>
        <form id="user-update-{{ $user?->id }}" wire:submit="save" class="space-y-4">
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
                            hint="The password will only be updated if you set the value of this field"
                            wire:model="password"
                            rules
                            generator="confirm-password-{{ $user?->id }}" />
            </div>

            <div>
                <x-password label="{{ __('Confirm Password') }} *"
                            id="confirm-password-{{ $user?->id }}"
                            wire:model="password_confirmation"
                            rules />
            </div>
        </form>
        <x-slot:footer>
            <x-button submit form="user-update-{{ $user?->id }}" :text="__('Save')" loading="save" round />
        </x-slot:footer>
    </x-modal>
</div>
