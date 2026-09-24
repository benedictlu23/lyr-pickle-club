<?php

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Register Phone Number')] class extends Component {
    public string $phone_number = '';
    public ?string $errorMessage = null;

    public function mount(): void
    {
        // If not logged in, redirect to login
        if (! auth()->check()) {
            $this->redirectRoute('login');
            return;
        }

        $user = auth()->user();
        if (! empty($user->phone_number)) {
            $this->redirectIntended(
                $user->isCustomer() ? route('customer.dashboard') : route('dashboard')
            );
            return;
        }

        $this->phone_number = old('phone_number', '');
    }

    public function savePhone(): void
    {
        $this->errorMessage = null;
        $user = auth()->user();

        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($this->phone_number));

        if (strlen($cleanPhone) < 10) {
            $this->addError('phone_number', 'Please enter a valid phone number (at least 10 digits).');
            return;
        }

        $this->validate([
            'phone_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone_number')->ignore($user->id),
            ],
        ], [
            'phone_number.unique' => 'This mobile number is already registered to another account.',
        ]);

        $user->update([
            'phone_number' => $cleanPhone,
        ]);

        session()->flash('status', 'Phone number registered successfully!');

        $this->redirectIntended(
            $user->isCustomer() ? route('customer.dashboard') : route('dashboard')
        );
    }

    public function skip(): void
    {
        $user = auth()->user();
        $this->redirectIntended(
            $user->isCustomer() ? route('customer.dashboard') : route('dashboard')
        );
    }
}; ?>

<div class="w-full max-w-md mx-auto">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
        <!-- HEADER -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-lime-500/10 text-lime-500 mb-3 text-2xl font-black">
                📱
            </div>
            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900 dark:text-white">
                Add Mobile Number
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                Welcome, <strong>{{ auth()->user()->name ?? 'Player' }}</strong>! Register your mobile number so your contact details auto-fill instantly every time you book a court.
            </p>
        </div>

        @if (session('status'))
            <div class="mb-4 p-3 rounded-xl bg-lime-500/10 border border-lime-500/30 text-lime-700 dark:text-lime-400 text-xs font-semibold">
                {{ session('status') }}
            </div>
        @endif

        <form wire:submit="savePhone" class="space-y-4">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Mobile Phone Number *
                </label>
                <div class="relative">
                    <input
                        type="tel"
                        wire:model="phone_number"
                        placeholder="e.g. 09171234567"
                        required
                        autofocus
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500 transition"
                    />
                </div>
                @error('phone_number')
                    <p class="text-xs text-red-500 mt-1 font-semibold">{{ $message }}</p>
                @enderror
                <p class="text-[11px] text-slate-400 mt-1">
                    No OTP verification required. This will be automatically populated when reserving court slots.
                </p>
            </div>

            <div class="space-y-2 pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3 px-4 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="savePhone">Save & Continue</span>
                    <span wire:loading wire:target="savePhone">Saving...</span>
                </button>

                <button
                    type="button"
                    wire:click="skip"
                    class="w-full py-2.5 px-4 rounded-xl bg-transparent hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs font-semibold transition"
                >
                    Skip for now
                </button>
            </div>
        </form>
    </div>
</div>
