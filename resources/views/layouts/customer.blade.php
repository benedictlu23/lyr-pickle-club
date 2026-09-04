<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    x-data="{
        darkTheme: localStorage.theme !== 'light',
        toggleTheme() {
            this.darkTheme = !this.darkTheme;
            localStorage.theme = this.darkTheme ? 'dark' : 'light';
            if (this.darkTheme) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        },
        mobileMenuOpen: false
    }"
    x-init="
        if (darkTheme) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
        $watch('darkTheme', val => {
            localStorage.theme = val ? 'dark' : 'light';
            if (val) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });
    "
    class="dark"
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Customer Portal' }} — {{ config('app.name', 'LYR Pickleball Club') }}</title>

        <script>
            if (localStorage.theme === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <tallstackui:script />
        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen selection:bg-lime-500 selection:text-slate-950 transition-colors duration-200 flex flex-col justify-between"
          x-cloak>
        <x-dialog />
        <x-toast />

        <!-- CUSTOMER TOP NAVIGATION BAR -->
        <header class="sticky top-0 z-40 bg-white/90 dark:bg-slate-900/90 backdrop-blur-xl border-b border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
                <!-- BRAND / LOGO -->
                <div class="flex items-center gap-6">
                    <a href="{{ route('welcome') }}" class="flex items-center gap-3 group">
                        <img src="{{ asset('/assets/images/LYR-PickleClub.png') }}" width="46" height="46" alt="LYR Logo" />
                        <div>
                            <span class="text-base sm:text-lg font-black tracking-tight text-slate-900 dark:text-white uppercase group-hover:text-lime-500 transition">
                                LYR Pickleball Club
                            </span>
                            <span class="hidden sm:block text-[10px] uppercase font-bold tracking-widest text-lime-600 dark:text-lime-400">
                                Player Portal
                            </span>
                        </div>
                    </a>

                    <!-- DESKTOP NAV LINKS -->
                    <nav class="hidden md:flex items-center gap-1.5 ml-4">
                        <a
                            href="{{ route('customer.dashboard') }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ request()->routeIs('customer.dashboard') ? 'bg-lime-500/10 text-lime-600 dark:text-lime-400 border border-lime-500/20' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        >
                            <span>📅 My Bookings</span>
                        </a>

                        <a
                            href="{{ route('customer.profile') }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 {{ request()->routeIs('customer.profile') ? 'bg-lime-500/10 text-lime-600 dark:text-lime-400 border border-lime-500/20' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        >
                            <span>👤 Profile & Security</span>
                        </a>

                        <a
                            href="{{ route('welcome') }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center gap-2"
                        >
                            <span>🎾 Book a Court</span>
                        </a>

                        @if (auth()->check() && auth()->user()->isManager())
                            <a
                                href="{{ route('dashboard') }}"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold bg-purple-500/10 text-purple-600 dark:text-purple-400 border border-purple-500/20 hover:bg-purple-500/20 transition flex items-center gap-1.5"
                            >
                                <span>⚡ Admin Panel</span>
                            </a>
                        @endif
                    </nav>
                </div>

                <!-- RIGHT: THEME SWITCH & USER PROFILE DROPDOWN -->
                <div class="flex items-center gap-2.5">
                    <!-- THEME TOGGLE -->
                    <button
                        type="button"
                        x-on:click="toggleTheme()"
                        class="p-2 sm:p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition text-xs font-bold cursor-pointer"
                        :title="darkTheme ? 'Switch to Light' : 'Switch to Dark'"
                    >
                        <template x-if="darkTheme">
                            <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </template>
                        <template x-if="!darkTheme">
                            <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        </template>
                    </button>

                    <!-- USER AVATAR & DROPDOWN -->
                    @auth
                        <x-dropdown>
                            <x-slot:action>
                                <button class="flex items-center gap-2.5 p-1.5 rounded-2xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer border border-transparent hover:border-slate-200 dark:hover:border-slate-700">
                                    <img
                                        src="{{ auth()->user()->avatar_url }}"
                                        alt="{{ auth()->user()->name }}"
                                        class="w-8 h-8 rounded-xl object-cover ring-2 ring-lime-500/50"
                                    />
                                    <div class="hidden sm:block text-left">
                                        <div class="text-xs font-bold text-slate-900 dark:text-white leading-tight">
                                            {{ auth()->user()->name }}
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            {{ auth()->user()->phone_number ?? auth()->user()->email }}
                                        </div>
                                    </div>
                                </button>
                            </x-slot:action>

                            <x-dropdown.items :text="__('My Bookings')" :href="route('customer.dashboard')" />
                            <x-dropdown.items :text="__('Profile & Security')" :href="route('customer.profile')" />
                            @if (auth()->user()->isManager())
                                <x-dropdown.items :text="__('Admin Dashboard')" :href="route('dashboard')" />
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown.items :text="__('Sign Out')" onclick="event.preventDefault(); this.closest('form').submit();" separator />
                            </form>
                        </x-dropdown>
                    @endauth

                    <!-- MOBILE MENU TOGGLE BUTTON -->
                    <button
                        type="button"
                        x-on:click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden p-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- MOBILE SLIDE-DOWN NAV -->
            <div
                x-show="mobileMenuOpen"
                x-transition
                class="md:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 space-y-1.5"
            >
                <a
                    href="{{ route('customer.dashboard') }}"
                    class="block px-3 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('customer.dashboard') ? 'bg-lime-500/10 text-lime-500' : 'text-slate-700 dark:text-slate-300' }}"
                >
                    📅 My Bookings
                </a>
                <a
                    href="{{ route('customer.profile') }}"
                    class="block px-3 py-2 rounded-xl text-xs font-bold {{ request()->routeIs('customer.profile') ? 'bg-lime-500/10 text-lime-500' : 'text-slate-700 dark:text-slate-300' }}"
                >
                    👤 Profile & Security
                </a>
                <a
                    href="{{ route('welcome') }}"
                    class="block px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-300"
                >
                    🎾 Book a Court
                </a>
                @if (auth()->check() && auth()->user()->isManager())
                    <a
                        href="{{ route('dashboard') }}"
                        class="block px-3 py-2 rounded-xl text-xs font-bold text-purple-400"
                    >
                        ⚡ Admin Dashboard
                    </a>
                @endif
            </div>
        </header>

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
            {{ $slot }}
        </main>

        <!-- FOOTER -->
        <footer class="border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 py-6 text-center text-xs text-slate-500 transition-colors">
            <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2">
                <span>© {{ date('Y') }} LYR Pickleball Club • Agro Inland Resort, Tagum City</span>
                <div class="flex items-center gap-4 text-xs font-semibold">
                    <a href="{{ route('welcome') }}" class="hover:text-lime-500 transition">Booking Grid</a>
                    <a href="{{ route('find-booking') }}" class="hover:text-lime-500 transition">Find by Code</a>
                </div>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
