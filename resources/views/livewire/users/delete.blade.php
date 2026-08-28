<?php

use App\Livewire\Traits\Alert;
use App\Models\User;
use Livewire\Attributes\Renderless;
use Livewire\Volt\Component;

new class extends Component {
    use Alert;

    public User $user;

    #[Renderless]
    public function confirm(): void
    {
        $this->question()
            ->confirm(method: 'delete')
            ->cancel()
            ->send();
    }

    public function delete(): void
    {
        $this->user->delete();

        $this->dispatch('deleted');

        $this->success();
    }
}; ?>

<div>
    <x-button.circle icon="trash" color="red" wire:click="confirm" />
</div>
