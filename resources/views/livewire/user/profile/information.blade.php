<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public User $user;

    protected array $validationAttributes = [
        'user.name' => 'Name',
    ];

    #[On('mount')]
    public function mount(): void
    {
        $this->user = user();
    }

    public function rules(): array
    {
        return [
            'user.name' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function save(): void
    {
        $this->validate();

        try {
            $this->user->save();

            $this->dispatch('updated', name: $this->user->name);
            $this->success();

            return;
        } catch (\Exception $e) {
            report($e);
        }

        $this->error();
    }
}; ?>

<div>
    <form id="update-profile" wire:submit="save" class="space-y-2">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-input label="{{ __('Name') }} *" wire:model="user.name" required />

            <x-input label="{{ __('Email') }}" :value="$user->email" disabled />
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between">
        <livewire:user.profile.delete />

        <x-button submit form="update-profile" :text="__('Save')" loading="save" round />
    </div>
</div>
