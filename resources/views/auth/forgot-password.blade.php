<x-guest-layout>
    <x-card shadowless bordered :header="__('Recover your password')">
        @if (session('status'))
            <div class="mb-4">
                <x-alert :text="session('status')" color="green" />
            </div>
        @endif

        <p class="mb-4 text-xs text-gray-600 dark:text-gray-400">
            {{ __('Forgot your password? No problem. Choose your recovery method below:') }}
        </p>

        <!-- SMS OTP OPTION BANNER -->
        <div class="mb-5 p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-between">
            <div class="text-xs">
                <span class="font-bold text-amber-600 dark:text-amber-400 block">Registered with Phone?</span>
                <span class="text-slate-500 text-[11px]">Receive a 1-time SMS code to reset immediately.</span>
            </div>
            <a
                href="{{ route('auth.phone.reset') }}"
                class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs uppercase tracking-wider transition shrink-0"
            >
                Reset via SMS
            </a>
        </div>

        <div class="relative flex py-2 items-center mb-4">
            <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
            <span class="flex-shrink mx-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">or reset via email</span>
            <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
        </div>

        <form id="forgot-password" method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <x-input label="Email *"
                     type="email"
                     name="email"
                     :value="old('email')"
                     required
                     autofocus
                     autocomplete="username"/>
        </form>

        <x-slot:footer between>
            <div class="flex flex-col w-full gap-y-2">
                <x-button submit form="forgot-password" :text="__('Email Password Reset Link')" block round/>

                <span class="text-sm text-gray-600 dark:text-gray-400 text-center">
                    Remembered your password?
                    <x-link :href="route('login')" :text="__('Back to log in')" sm bold />
                </span>
            </div>
        </x-slot:footer>
    </x-card>
</x-guest-layout>
