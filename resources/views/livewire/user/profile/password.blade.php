<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Illuminate\Validation\Rules;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public User $user;
    public ?string $current_password = null;
    public ?string $password = null;
    public ?string $password_confirmation = null;

    protected array $validationAttributes = [
        'current_password' => 'current password',
        'password'         => 'password',
    ];

    #[On('mount')]
    public function mount(): void
    {
        $this->user = user();
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
                'current_password',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Rules\Password::default(),
            ],
        ];
    }

    public function save(): void
    {
        $this->validate();

        try {
            $this->user->update(['password' => $this->password]);

            $this->reset('current_password', 'password', 'password_confirmation');
            $this->dispatch('mount')->self();
            $this->success();

            return;
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }
}; ?>

<div>
    <form id="update-password" wire:submit="save" class="space-y-2">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-password label="{{ __('Current Password') }} *"
                        wire:model="current_password"
                        autocomplete="current-password"
                        required />

            <x-password label="{{ __('New Password') }} *"
                        wire:model="password"
                        rules
                        generator="password_confirmation"
                        autocomplete="new-password"
                        required />

            <x-password label="{{ __('Confirm Password') }} *"
                        wire:model="password_confirmation"
                        autocomplete="new-password"
                        required />
        </div>
    </form>

    <div class="mt-6 flex justify-end">
        <x-button submit form="update-password" :text="__('Save')" loading="save" round />
    </div>
</div>
