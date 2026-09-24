<x-guest-layout>
    <x-card shadowless bordered :header="__('Create your account')">
        <!-- 1-CLICK SOCIAL & PHONE AUTH BUTTONS -->
        <div class="space-y-2.5 mb-5">
            <!-- GOOGLE SIGN UP -->
            <a
                href="{{ route('auth.social.redirect', 'google') }}"
                class="w-full py-2.5 px-4 rounded-xl bg-white hover:bg-slate-50 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-100 border border-slate-200 dark:border-slate-800 text-xs font-bold transition flex items-center justify-center gap-3 shadow-xs"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.34 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.34 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                </svg>
                <span>Register with Google</span>
            </a>

            <!-- FACEBOOK SIGN UP -->
            <!-- <a
                href="{{ route('auth.social.redirect', 'facebook') }}"
                class="w-full py-2.5 px-4 rounded-xl bg-[#1877F2] hover:bg-[#166fe5] text-white text-xs font-bold transition flex items-center justify-center gap-3 shadow-xs"
            >
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
                <span>Register with Facebook</span>
            </a> -->

            <!-- PHONE REGISTRATION -->
            <!-- <a
                href="{{ route('auth.phone') }}"
                class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition flex items-center justify-center gap-2"
            >
                <span>📱 Register with Phone Number (SMS OTP)</span>
            </a> -->
        </div>

        <!-- DIVIDER -->
        <div class="relative flex py-2 items-center mb-4">
            <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
            <span class="flex-shrink mx-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">or register with email</span>
            <div class="flex-grow border-t border-slate-200 dark:border-slate-800"></div>
        </div>

        <form id="register" method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf

            <x-input label="Name *"
                     name="name"
                     :value="old('name')"
                     required
                     autofocus
                     autocomplete="name" />

            <x-input label="Email *"
                     type="email"
                     name="email"
                     :value="old('email')"
                     required
                     autocomplete="username" />

            <x-input label="Mobile Phone (Optional)"
                     name="phone_number"
                     placeholder="e.g. 09171234567"
                     :value="old('phone_number')" />

            <x-password label="Password *"
                        name="password"
                        required
                        rules
                        generator="password_confirmation"
                        autocomplete="new-password" />

            <x-password label="Confirm Password *"
                        name="password_confirmation"
                        required
                        autocomplete="new-password" />
        </form>

        <x-slot:footer>
            <div class="flex w-full flex-col gap-y-2">
                <x-button submit form="register" :text="__('Register')" block round />

                <span class="text-center text-sm text-gray-600 dark:text-gray-400">
                    Already have an account?
                    <x-link :href="route('login')" :text="__('Log in!')" sm bold />
                </span>
            </div>
        </x-slot:footer>
    </x-card>
</x-guest-layout>
