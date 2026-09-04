<?php

use App\Contracts\SmsServiceInterface;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Reset Password via SMS')] class extends Component {
    public string $phone = '';
    public string $otp = '';
    public string $password = '';
    public string $password_confirmation = '';
    public int $step = 1; // 1: enter phone, 2: enter otp & new password
    public ?string $errorMessage = null;
    public ?string $successMessage = null;
    public ?string $debugOtpCode = null;

    public function requestResetOtp(SmsServiceInterface $smsService): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($this->phone));
        if (strlen($cleanPhone) < 10) {
            $this->errorMessage = 'Please enter a valid mobile phone number.';
            return;
        }

        $this->phone = $cleanPhone;

        $user = User::where('phone_number', $this->phone)->first();

        if (! $user) {
            $this->errorMessage = 'We could not find an account associated with that phone number.';
            return;
        }

        if (OtpVerification::isRateLimited($this->phone, 60)) {
            $this->errorMessage = 'Please wait 60 seconds before requesting another reset code.';
            return;
        }

        $otpRecord = OtpVerification::generateFor($this->phone, 10);
        $smsService->sendOtp($this->phone, $otpRecord->otp_code);

        if (app()->environment('local', 'testing')) {
            $this->debugOtpCode = $otpRecord->otp_code;
        }

        $this->step = 2;
        $this->successMessage = "We sent a 6-digit password reset code to {$this->phone}.";
    }

    public function resetPassword(): void
    {
        $this->errorMessage = null;

        $this->validate([
            'otp'      => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $isValid = OtpVerification::verify($this->phone, $this->otp);

        if (! $isValid) {
            $this->errorMessage = 'Invalid or expired verification code. Please request a new code.';
            return;
        }

        $user = User::where('phone_number', $this->phone)->first();

        if (! $user) {
            $this->errorMessage = 'Account not found.';
            return;
        }

        $user->forceFill([
            'password' => Hash::make($this->password),
        ])->save();

        session()->flash('status', 'Your password has been successfully reset! Please log in.');
        $this->redirect(route('login'));
    }

    public function resendOtp(SmsServiceInterface $smsService): void
    {
        $this->requestResetOtp($smsService);
    }
}; ?>

<div class="w-full max-w-md mx-auto">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 mb-3 text-2xl font-black">
                🔑
            </div>
            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900 dark:text-white">
                SMS Password Reset
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Recover your account using a one-time SMS verification code.
            </p>
        </div>

        @if ($errorMessage)
            <div class="mb-4 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-600 dark:text-red-400 text-xs font-semibold">
                {{ $errorMessage }}
            </div>
        @endif

        @if ($successMessage)
            <div class="mb-4 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 text-xs font-semibold">
                {{ $successMessage }}
            </div>
        @endif

        @if ($debugOtpCode)
            <div class="mb-4 p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400 text-xs flex items-center justify-between">
                <div>
                    <span class="font-bold uppercase tracking-wider text-[10px] block text-amber-500">Local Testing Driver Active</span>
                    <span>Reset OTP: <strong class="text-base font-mono text-amber-500 dark:text-amber-300 ml-1">{{ $debugOtpCode }}</strong></span>
                </div>
                <button
                    type="button"
                    x-on:click="$wire.set('otp', '{{ $debugOtpCode }}')"
                    class="px-2.5 py-1 rounded-lg bg-amber-500 text-slate-950 font-bold text-[11px]"
                >
                    Auto-Fill
                </button>
            </div>
        @endif

        @if ($step === 1)
            <form wire:submit="requestResetOtp" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Registered Mobile Phone *
                    </label>
                    <input
                        type="tel"
                        wire:model="phone"
                        placeholder="e.g. 09171234567"
                        required
                        autofocus
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500"
                    />
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="requestResetOtp">Send Reset Code</span>
                    <span wire:loading wire:target="requestResetOtp">Sending...</span>
                </button>
            </form>
        @else
            <form wire:submit="resetPassword" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        6-Digit Reset Code *
                    </label>
                    <input
                        type="text"
                        wire:model="otp"
                        maxlength="6"
                        placeholder="••••••"
                        required
                        autofocus
                        class="w-full px-4 py-3 text-center tracking-[0.5em] text-2xl font-black font-mono rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-500"
                    />
                    @error('otp') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        New Password *
                    </label>
                    <input
                        type="password"
                        wire:model="password"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"
                    />
                    @error('password') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Confirm New Password *
                    </label>
                    <input
                        type="password"
                        wire:model="password_confirmation"
                        required
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"
                    />
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="resetPassword">Save New Password</span>
                    <span wire:loading wire:target="resetPassword">Updating Password...</span>
                </button>

                <div class="flex items-center justify-between pt-2 text-xs">
                    <button
                        type="button"
                        wire:click="resendOtp"
                        class="text-slate-500 hover:text-slate-900 dark:hover:text-white font-semibold"
                    >
                        Resend Code
                    </button>
                    <button
                        type="button"
                        wire:click="$set('step', 1)"
                        class="text-amber-600 dark:text-amber-400 hover:underline font-semibold"
                    >
                        Change Number
                    </button>
                </div>
            </form>
        @endif

        <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-800 text-center space-y-2">
            <div class="text-xs text-slate-500">
                Remember your credentials?
                <a href="{{ route('login') }}" class="font-bold text-lime-600 dark:text-lime-400 hover:underline ml-1">
                    Log in
                </a>
            </div>
            <div>
                <a href="{{ route('password.request') }}" class="text-[11px] text-slate-400 hover:underline">
                    Reset via Email Signed Link instead
                </a>
            </div>
        </div>
    </div>
</div>
