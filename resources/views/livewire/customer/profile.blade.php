<?php

use App\Contracts\SmsServiceInterface;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.customer')] #[Title('Profile & Settings')] class extends Component {
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public ?string $phone_number = '';
    public $avatar = null;

    // Password change
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    // Phone verification modal state
    public bool $showPhoneModal = false;
    public string $phoneOtpInput = '';
    public ?string $phoneVerifyError = null;
    public ?string $phoneVerifySuccess = null;
    public ?string $debugOtpCode = null;

    public function mount(): void
    {
        $user = auth()->user();
        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->phone_number = $user->phone_number ?? $user->phone ?? '';
    }

    public function updateProfile(): void
    {
        $user = auth()->user();

        $this->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user->id)],
            'avatar'       => ['nullable', 'image', 'mimes:jpeg,png,webp,jpg', 'max:2048'],
        ]);

        $updates = [
            'name'  => $this->name,
            'email' => $this->email,
        ];

        // If phone changed, reset verification
        $cleanPhone = $this->phone_number ? preg_replace('/[^0-9+]/', '', $this->phone_number) : null;
        if ($cleanPhone !== $user->phone_number) {
            $updates['phone_number'] = $cleanPhone;
            $updates['phone_verified_at'] = null;
        }

        // Handle Avatar upload
        if ($this->avatar) {
            // Delete old avatar if exists
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $path = $this->avatar->store('avatars', 'public');
            $updates['avatar_path'] = $path;
            $this->avatar = null;
        }

        $user->update($updates);

        $this->dispatch('tallstackui:toast', [
            'type'        => 'success',
            'description' => 'Profile updated successfully.',
        ]);
        
        $this->redirectRoute('customer.profile', navigate: true);
    }

    public function updatePassword(): void
    {
        $user = auth()->user();

        $this->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'The provided current password does not match our records.');
            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->new_password),
        ])->save();

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);

        $this->dispatch('tallstackui:toast', [
            'type'        => 'success',
            'description' => 'Password changed successfully.',
        ]);
    }

    public function openPhoneVerification(SmsServiceInterface $smsService): void
    {
        $this->phoneVerifyError = null;
        $this->phoneVerifySuccess = null;
        $this->phoneOtpInput = '';

        $phone = preg_replace('/[^0-9+]/', '', (string)$this->phone_number);
        if (strlen($phone) < 10) {
            $this->dispatch('tallstackui:toast', [
                'type'        => 'error',
                'description' => 'Please provide a valid 10-digit mobile number before verifying.',
            ]);
            return;
        }

        if (OtpVerification::isRateLimited($phone, 60)) {
            $this->phoneVerifyError = 'Please wait 60 seconds before requesting another code.';
            $this->showPhoneModal = true;
            return;
        }

        $otpRecord = OtpVerification::generateFor($phone, 10);
        $smsService->sendOtp($phone, $otpRecord->otp_code);

        if (app()->environment('local', 'testing')) {
            $this->debugOtpCode = $otpRecord->otp_code;
        }

        $this->phoneVerifySuccess = "OTP sent to {$phone}.";
        $this->showPhoneModal = true;
    }

    public function verifyPhoneOtp(): void
    {
        $this->phoneVerifyError = null;
        $phone = preg_replace('/[^0-9+]/', '', (string)$this->phone_number);

        if (strlen($this->phoneOtpInput) !== 6) {
            $this->phoneVerifyError = 'Please enter the complete 6-digit OTP code.';
            return;
        }

        $isValid = OtpVerification::verify($phone, $this->phoneOtpInput);

        if (! $isValid) {
            $this->phoneVerifyError = 'Invalid or expired code. Please request a new one.';
            return;
        }

        $user = auth()->user();
        $user->update([
            'phone_number'      => $phone,
            'phone_verified_at' => now(),
        ]);

        $this->showPhoneModal = false;
        $this->dispatch('tallstackui:toast', [
            'type'        => 'success',
            'description' => 'Phone number verified successfully!',
        ]);
    }
}; ?>

<div class="space-y-8 max-w-4xl mx-auto">
    <!-- PAGE TITLE -->
    <div>
        <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-slate-900 dark:text-white">
            Account Profile & Settings
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
            Manage your personal player details, avatar photo, and authentication security.
        </p>
    </div>

    <!-- PROFILE INFORMATION CARD -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xs">
        <h2 class="text-base font-black uppercase tracking-wider text-slate-900 dark:text-white mb-6 flex items-center gap-2">
            <span>👤 Personal Information & Avatar</span>
        </h2>

        <form wire:submit="updateProfile" class="space-y-6">
            <!-- AVATAR UPLOAD SECTION -->
            <div class="flex flex-col sm:flex-row items-center gap-6 p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800"
                 x-data="{ previewUrl: null }">
                <!-- AVATAR PREVIEW -->
                <div class="relative group shrink-0">
                    @if ($avatar)
                        <img
                            src="{{ $avatar->temporaryUrl() }}"
                            alt="Preview"
                            class="w-24 h-24 rounded-2xl object-cover ring-4 ring-lime-500 shadow-md"
                        />
                    @else
                        <img
                            src="{{ auth()->user()->avatar_url }}"
                            alt="{{ auth()->user()->name }}"
                            class="w-24 h-24 rounded-2xl object-cover ring-4 ring-slate-200 dark:ring-slate-800 shadow-md"
                        />
                    @endif

                    <div wire:loading wire:target="avatar" class="absolute inset-0 bg-slate-950/60 rounded-2xl flex items-center justify-center text-xs text-lime-400 font-bold">
                        Uploading...
                    </div>
                </div>

                <div class="flex-1 text-center sm:text-left space-y-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-slate-900 dark:text-white">
                        Profile Avatar Photo
                    </label>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Supports JPEG, PNG, or WEBP up to 2MB. Your avatar appears on receipts and player rosters.
                    </p>

                    <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-3">
                        <label class="px-4 py-2 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition cursor-pointer shadow-sm">
                            <span>Choose Photo</span>
                            <input
                                type="file"
                                wire:model="avatar"
                                accept="image/png,image/jpeg,image/webp"
                                class="hidden"
                            />
                        </label>

                        @if ($avatar)
                            <button
                                type="button"
                                wire:click="$set('avatar', null)"
                                class="px-3 py-2 rounded-xl bg-slate-200 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-300 transition"
                            >
                                Remove Selection
                            </button>
                        @endif
                    </div>
                    @error('avatar') <span class="text-xs text-red-500 font-semibold block">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- NAME & EMAIL -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Full Name *
                    </label>
                    <input
                        type="text"
                        wire:model="name"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500"
                    />
                    @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Email Address *
                    </label>
                    <input
                        type="email"
                        wire:model="email"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500"
                    />
                    @error('email') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- PHONE NUMBER WITH VERIFICATION BADGE -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                        Mobile Phone Number
                    </label>

                    @if (auth()->user()->hasVerifiedPhone())
                        <span class="inline-flex items-center gap-1 text-[10px] font-black uppercase tracking-wider text-emerald-500 bg-emerald-500/10 px-2 py-0.5 rounded-md">
                            ✓ Verified Phone
                        </span>
                    @elseif (! empty($phone_number))
                        <button
                            type="button"
                            wire:click="openPhoneVerification"
                            class="text-[11px] font-bold text-amber-500 hover:text-amber-400 underline cursor-pointer"
                        >
                            Verify via SMS OTP →
                        </button>
                    @endif
                </div>

                <input
                    type="tel"
                    wire:model="phone_number"
                    placeholder="e.g. 09171234567"
                    class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500"
                />
                @error('phone_number') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
            </div>

            <!-- SUBMIT BUTTON -->
            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="px-6 py-3 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="updateProfile">Save Profile Changes</span>
                    <span wire:loading wire:target="updateProfile">Saving...</span>
                </button>
            </div>
        </form>
    </div>

    <!-- CHANGE PASSWORD CARD -->
    @if(! auth()->user()->google_id && ! auth()->user()->facebook_id)
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xs">
            <h2 class="text-base font-black uppercase tracking-wider text-slate-900 dark:text-white mb-2 flex items-center gap-2">
                <span>🔒 Security & Password</span>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">
                Ensure your account is using a long, random password to stay secure.
            </p>

            <form wire:submit="updatePassword" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Current Password *
                    </label>
                    <input
                        type="password"
                        wire:model="current_password"
                        required
                        autocomplete="current-password"
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-lime-500"
                    />
                    @error('current_password') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            New Password *
                        </label>
                        <input
                            type="password"
                            wire:model="new_password"
                            required
                            autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-lime-500"
                        />
                        @error('new_password') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Confirm New Password *
                        </label>
                        <input
                            type="password"
                            wire:model="new_password_confirmation"
                            required
                            autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-lime-500"
                        />
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="px-6 py-3 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white font-black text-xs uppercase tracking-wider transition shadow-md cursor-pointer disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="updatePassword">Update Password</span>
                        <span wire:loading wire:target="updatePassword">Updating...</span>
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xs">
            <h2 class="text-base font-black uppercase tracking-wider text-slate-900 dark:text-white mb-2 flex items-center gap-2">
                <span>🔒 Connected Accounts</span>
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                You signed in using a connected social account (Google or Facebook). Password changes are managed by your provider.
            </p>
        </div>
    @endif

    <!-- PHONE VERIFICATION MODAL -->
    @if ($showPhoneModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">
                        Verify Phone Number
                    </h3>
                    <button wire:click="$set('showPhoneModal', false)" class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1">
                        ✕
                    </button>
                </div>

                @if ($phoneVerifyError)
                    <div class="p-3 rounded-xl bg-red-500/10 text-red-500 text-xs font-semibold">
                        {{ $phoneVerifyError }}
                    </div>
                @endif

                @if ($debugOtpCode)
                    <div class="p-3 rounded-xl bg-amber-500/10 text-amber-500 text-xs flex items-center justify-between">
                        <span>Testing OTP: <strong class="font-mono text-sm">{{ $debugOtpCode }}</strong></span>
                        <button type="button" x-on:click="$wire.set('phoneOtpInput', '{{ $debugOtpCode }}')" class="px-2 py-0.5 bg-amber-500 text-slate-950 font-bold rounded text-[11px]">
                            Fill
                        </button>
                    </div>
                @endif

                <p class="text-xs text-slate-500">
                    Enter the 6-digit code sent to <strong>{{ $phone_number }}</strong>.
                </p>

                <div>
                    <input
                        type="text"
                        wire:model="phoneOtpInput"
                        maxlength="6"
                        placeholder="••••••"
                        class="w-full px-4 py-3 text-center tracking-[0.5em] text-2xl font-black font-mono rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-lime-500"
                    />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showPhoneModal', false)"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-400"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="verifyPhoneOtp"
                        class="px-4 py-2 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider shadow-sm"
                    >
                        Confirm & Verify
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
