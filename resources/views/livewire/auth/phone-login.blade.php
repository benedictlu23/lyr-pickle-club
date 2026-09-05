<?php

use App\Contracts\SmsServiceInterface;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Sign in with Phone')] class extends Component {
    public string $phone = '';
    public string $name = '';
    public string $otp = '';
    public int $step = 1; // 1: enter phone, 2: enter otp
    public ?string $errorMessage = null;
    public ?string $successMessage = null;
    public ?string $debugOtpCode = null;
    public bool $isNewAccount = false;

    public function requestOtp(SmsServiceInterface $smsService): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $this->phone = trim($this->phone);

        // Basic phone validation (supports Philippine mobile numbers e.g. 09171234567, +639171234567, or general 10-15 digit phones)
        $cleanPhone = preg_replace('/[^0-9+]/', '', $this->phone);
        if (strlen($cleanPhone) < 10) {
            $this->errorMessage = 'Please enter a valid phone number (at least 10 digits).';
            return;
        }

        $this->phone = $cleanPhone;

        // Check if user already exists
        $user = User::where('phone_number', $this->phone)->first();

        $this->isNewAccount = ($user === null);

        if (OtpVerification::isRateLimited($this->phone, 180)) {
            $this->errorMessage = 'Please wait 3 minutes before requesting another verification code.';
            return;
        }

        $otpRecord = OtpVerification::generateFor($this->phone, 10);
        $sent = $smsService->sendOtp($this->phone, $otpRecord->otp_code);

        if (! $sent && config('services.sms.driver') !== 'local') {
            $this->errorMessage = 'Unable to send SMS code. Please verify your phone number and SMS provider.';
            return;
        }

        // Only surface the debug OTP code banner if using the local test driver
        if (config('services.sms.driver') === 'local') {
            $this->debugOtpCode = $otpRecord->otp_code;
        }

        $this->step = 2;
        $this->successMessage = "We sent a 6-digit verification code to {$this->phone}.";
    }

    public function verifyOtp(): void
    {
        $this->errorMessage = null;
        $this->otp = trim($this->otp);

        if (empty($this->otp) || strlen($this->otp) !== 6) {
            $this->errorMessage = 'Please enter the complete 6-digit OTP code.';
            return;
        }

        $isValid = OtpVerification::verify($this->phone, $this->otp);

        if (! $isValid) {
            $this->errorMessage = 'Invalid or expired verification code. Please request a new code.';
            return;
        }

        // Find or create customer
        $user = User::where('phone_number', $this->phone)->first();

        if (! $user) {
            $accountName = trim($this->name);
            if (empty($accountName)) {
                $accountName = 'Player ' . substr($this->phone, -4);
            }

            // Create customer user
            $user = User::create([
                'name'              => $accountName,
                'email'             => 'phone_' . preg_replace('/[^0-9]/', '', $this->phone) . '@phone.lyrpickle.com',
                'phone_number'      => $this->phone,
                'phone_verified_at' => now(),
                'role'              => 'customer',
                'password'          => Hash::make(Str::random(32)),
            ]);
        } else {
            if (! $user->phone_verified_at) {
                $user->update(['phone_verified_at' => now()]);
            }
            if (! $user->phone_number) {
                $user->update(['phone_number' => $this->phone]);
            }
        }

        Auth::login($user, remember: true);

        $this->redirectIntended(
            $user->isCustomer() ? route('customer.dashboard') : route('dashboard')
        );
    }

    public function resendOtp(SmsServiceInterface $smsService): void
    {
        $this->requestOtp($smsService);
    }

    public function changePhone(): void
    {
        $this->step = 1;
        $this->otp = '';
        $this->errorMessage = null;
        $this->successMessage = null;
        $this->debugOtpCode = null;
    }
}; ?>

<div class="w-full max-w-md mx-auto">
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
        <!-- HEADER -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-lime-500/10 text-lime-500 mb-3 text-2xl font-black">
                📱
            </div>
            <h2 class="text-xl font-black uppercase tracking-tight text-slate-900 dark:text-white">
                Phone Number Auth
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Fast, secure sign in or registration with 1-time SMS passcode.
            </p>
        </div>

        <!-- ERROR / SUCCESS NOTICES -->
        @if ($errorMessage)
            <div class="mb-4 p-3.5 rounded-xl bg-red-500/10 border border-red-500/30 text-red-600 dark:text-red-400 text-xs font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ $errorMessage }}</span>
            </div>
        @endif

        @if ($successMessage)
            <div class="mb-4 p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 text-xs font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ $successMessage }}</span>
            </div>
        @endif

        <!-- DEBUG OTP HELPER BADGE (LOCAL DRIVER) -->
        @if ($debugOtpCode)
             <div class="mb-4 p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-600 dark:text-amber-400 text-xs flex items-center justify-between">
                <div>
                    <span class="font-bold uppercase tracking-wider text-[10px] block text-amber-500">Local Testing Driver Active</span>
                    <span>Your OTP is: <strong class="text-base font-mono text-amber-500 dark:text-amber-300 ml-1">{{ $debugOtpCode }}</strong></span>
                </div>
                <button
                    type="button"
                    x-on:click="$wire.set('otp', '{{ $debugOtpCode }}')"
                    class="px-2.5 py-1 rounded-lg bg-amber-500 text-slate-950 font-bold text-[11px] hover:bg-amber-400 transition"
                >
                    Auto-Fill
                </button>
            </div> 
        @endif

        <!-- STEP 1: ENTER PHONE NUMBER -->
        @if ($step === 1)
            <form wire:submit="requestOtp" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Mobile Phone Number *
                    </label>
                    <div class="relative">
                        <input
                            type="tel"
                            wire:model="phone"
                            placeholder="e.g. 09171234567 or +639171234567"
                            required
                            autofocus
                            class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500 transition"
                        />
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        We will send a 6-digit verification code via SMS.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Your Full Name <span class="text-slate-400 normal-case font-normal">(optional if registering)</span>
                    </label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="e.g. Benedict Lu"
                        class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-lime-500 transition"
                    />
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3 px-4 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="requestOtp">Send Verification Code</span>
                    <span wire:loading wire:target="requestOtp">Sending Code...</span>
                </button>
            </form>
        @else
            <!-- STEP 2: ENTER OTP -->
            <form wire:submit="verifyOtp" class="space-y-4">
                <div class="text-center">
                    <span class="text-xs text-slate-500">Sent code to</span>
                    <div class="text-sm font-black text-slate-900 dark:text-white flex items-center justify-center gap-2 mt-0.5">
                        <span>{{ $phone }}</span>
                        <button
                            type="button"
                            wire:click="changePhone"
                            class="text-lime-500 hover:underline text-xs font-semibold"
                        >
                            Edit
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5 text-center">
                        Enter 6-Digit OTP Code
                    </label>
                    <input
                        type="text"
                        wire:model="otp"
                        maxlength="6"
                        placeholder="••••••"
                        required
                        autofocus
                        class="w-full px-4 py-3 text-center tracking-[0.5em] text-2xl font-black font-mono rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-lime-500 transition"
                    />
                </div>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="w-full py-3 px-4 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="verifyOtp">Verify & Sign In</span>
                    <span wire:loading wire:target="verifyOtp">Verifying...</span>
                </button>

                <div class="flex items-center justify-between pt-2 text-xs" x-data="{ timer: 180 }" x-init="setInterval(() => { if (timer > 0) timer--; }, 1000)">
                    <button
                        type="button"
                        wire:click="resendOtp"
                        x-bind:disabled="timer > 0"
                        x-on:click="timer = 180"
                        class="font-semibold transition disabled:opacity-50"
                        :class="timer > 0 ? 'text-slate-400 cursor-not-allowed' : 'text-slate-500 hover:text-slate-900 dark:hover:text-white'"
                    >
                        <span x-show="timer === 0">Resend Code</span>
                        <span x-show="timer > 0" x-cloak>Resend Code in <span x-text="Math.floor(timer / 60) + ':' + String(timer % 60).padStart(2, '0')"></span></span>
                    </button>
                    <button
                        type="button"
                        wire:click="changePhone"
                        class="text-lime-600 dark:text-lime-400 hover:underline font-semibold"
                    >
                        Use different number
                    </button>
                </div>
            </form>
        @endif

        <!-- FOOTER LINKS -->
        <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-800 text-center space-y-2">
            <div class="text-xs text-slate-500">
                Prefer email sign in?
                <a href="{{ route('login') }}" class="font-bold text-lime-600 dark:text-lime-400 hover:underline ml-1">
                    Sign in with Email
                </a>
            </div>
            <div>
                <a href="{{ route('welcome') }}" class="text-[11px] text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                    ← Back to Court Matrix
                </a>
            </div>
        </div>
    </div>
</div>
