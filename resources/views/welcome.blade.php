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
        }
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

        <title>{{ config('app.name', 'LYR Pickleball Club') }} — Court Schedule & Booking</title>

        <script>
            if (localStorage.theme === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <tallstackui:script />
        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body
        x-cloak
        class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen selection:bg-lime-500 selection:text-slate-950 flex flex-col justify-between transition-colors duration-200"
    >

        <!-- TOP NOTIFICATION BANNER -->
        <div class="bg-gradient-to-r from-lime-600 via-emerald-600 to-lime-500 text-slate-950 dark:from-emerald-950 dark:via-slate-900 dark:to-lime-950 dark:text-lime-300 dark:border-b dark:border-emerald-900/60 text-xs font-black py-2 px-4 text-center tracking-wide flex items-center justify-center gap-2 shadow-md transition-colors duration-200">
            <span>Agro Inland Resort Pickle Ball Club.</span>
            <span class="hidden sm:inline font-normal">| All skill levels welcome</span>
        </div>

        <!-- MAIN NAVIGATION HEADER -->
        <header class="sticky top-0 z-40 bg-white/90 dark:bg-slate-950/90 backdrop-blur-xl border-b border-slate-200 dark:border-slate-800/80 transition-colors duration-200 shadow-xs">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-2">
                <!-- LOGO & VENUE NAME -->
                <a href="{{ route('welcome') }}" class="flex items-center gap-2 sm:gap-3 group min-w-0">
                    {{-- <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-2xl bg-gradient-to-br from-lime-400 to-emerald-500 text-slate-950 flex items-center justify-center font-black text-lg sm:text-2xl shadow-md group-hover:scale-105 transition flex-shrink-0"> --}}
                        <img src="{{ asset('/assets/images/LYR-PickleClub.png') }}" width="50" height="50" />
                    {{-- </div> --}}
                    <div class="truncate">
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="text-base sm:text-xl font-black tracking-tight text-slate-900 dark:text-white uppercase group-hover:text-lime-500 dark:group-hover:text-lime-400 transition truncate">
                                LYR Pickleball Club
                            </span>
                        </div>
                        <p class="hidden sm:block text-[11px] text-slate-500 dark:text-slate-400 font-medium">Tagum City • Agro Inland Resort</p>
                    </div>
                </a>

                <!-- QUICK ACTIONS & THEME SWITCH -->
                <div class="flex items-center gap-1.5 sm:gap-3 flex-shrink-0">
                    <!-- LIGHT / DARK THEME SWITCH TOGGLE -->
                    <button
                        type="button"
                        x-on:click="toggleTheme()"
                        class="p-2 sm:p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition flex items-center gap-1.5 text-xs font-bold cursor-pointer"
                        :title="darkTheme ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                        aria-label="Toggle theme"
                    >
                        <template x-if="darkTheme">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <span class="hidden md:inline text-xs font-semibold">Light</span>
                            </div>
                        </template>
                        <template x-if="!darkTheme">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                                <span class="hidden md:inline text-xs font-semibold">Dark</span>
                            </div>
                        </template>
                    </button>

                    <a
                        href="{{ route('find-booking') }}"
                        class="px-2.5 sm:px-3 py-2 sm:py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 hover:text-slate-950 dark:text-slate-200 dark:hover:text-white border border-slate-200 dark:border-slate-800 text-xs font-bold transition flex items-center gap-1.5"
                        title="Find Booking">
                        <svg class="w-4 h-4 text-lime-600 dark:text-lime-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span class="hidden sm:inline">Find Booking</span>
                    </a>

                    @auth
                        <div class="flex items-center gap-2">
                            <a
                                href="{{ auth()->user()->isCustomer() ? route('customer.dashboard') : route('dashboard') }}"
                                class="px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 text-xs font-black uppercase tracking-wider transition flex items-center gap-1.5 shadow-xs"
                            >
                                <span>{{ auth()->user()->isCustomer() ? 'My Bookings' : 'Admin Panel' }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="px-3 py-2 sm:py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold transition">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    @else
                        <!-- <a
                            href="{{ route('login') }}"
                            class="px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-lime-500 hover:bg-lime-400 text-slate-950 text-xs font-black uppercase tracking-wider transition shadow-xs flex items-center gap-1.5"
                        >
                            <span>Sign In</span>
                        </a> -->
                    @endauth
                </div>
            </div>
        </header>

        <!-- HERO INTRO STRIP -->
        <section class="relative pt-4 sm:pt-8 pb-2 sm:pb-4 max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 w-full">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 sm:gap-6">
                <div class="w-full">
                    <div class="-z-40">
                        <img src="{{ asset('/assets/images/carousel/1.png') }}" alt="">
                    </div>
                    {{-- <div class="z-40">
                        <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold mb-2 sm:mb-3">
                            <span class="w-2 h-2 rounded-full bg-lime-500 dark:bg-lime-400 animate-pulse"></span>
                            Open Daily: <strong>6:00 AM – 12:00 AM Midnight</strong>
                        </div>
                        <h1 class="text-2xl sm:text-4xl lg:text-5xl font-black uppercase tracking-tight text-slate-900 dark:text-white leading-tight">
                            Book Your Pickleball Court
                        </h1>
                        <p class="text-xs sm:text-base text-slate-600 dark:text-slate-400 mt-1.5 sm:mt-2 max-w-2xl">
                            Experience Tagum’s premium tournament-grade acrylic courts. Pick your date, select your preferred time slots, and complete your reservation instantly.
                        </p>
                    </div> --}}
                </div>

                <!-- KEY SPECS PILLS -->
                {{-- <div class="flex flex-wrap items-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs">
                    <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 shadow-xs font-medium">
                        ⚡ 4 Tournament Courts
                    </span>
                    <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 shadow-xs font-medium">
                        ❄️ Air-Conditioned VIP
                    </span>
                    <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 shadow-xs font-medium">
                        💡 LED Stadium Lights
                    </span>
                </div> --}}
            </div>
        </section>

        <!-- INTERACTIVE LIVEWIRE COURT MATRIX SCHEDULE -->
        <main class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8 w-full py-2 sm:py-4 flex-1">
            <livewire:booking.court-matrix />
        </main>

        <!-- VENUE HIGHLIGHTS -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full py-12 border-t border-slate-200 dark:border-slate-900">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs">
                    <div class="text-3xl mb-3">🏆</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">Pro Cushion Acrylic Surface</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Engineered shock absorption to protect player joints, deliver consistent ball bounce, and provide maximum athletic traction.
                    </p>
                </div>

                <div class="bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs">
                    <div class="text-3xl mb-3">⚡</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">Open Play & Paddle Stack</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Join our organized open play sessions. Stack your paddle, rotate into doubles matches, and meet the vibrant Tagum pickleball community.
                    </p>
                </div>

                <div class="bg-white dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs">
                    <div class="text-3xl mb-3">📱</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">Zero-Friction Checkout</h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Reserve multiple hours in seconds with GCash, Maya, Bank Transfer, or Cash. Instantly download or print your official booking voucher.
                    </p>
                </div>
            </div>
        </section>

        <!-- FOOTER -->
        <footer class="bg-slate-100 dark:bg-slate-950 border-t border-slate-200 dark:border-slate-900 py-8 text-center text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-700 dark:text-slate-400">LYR Pickleball Club</span>
                    <span>•</span>
                    <span>Tagum City, Davao del Norte</span>
                </div>
                <div class="flex items-center gap-4 text-slate-600 dark:text-slate-400 font-medium">
                    <a href="{{ route('find-booking') }}" class="hover:text-lime-600 dark:hover:text-lime-400 transition">Find Booking</a>
                    {{-- <a href="{{ route('login') }}" class="hover:text-lime-600 dark:hover:text-lime-400 transition">Manager Portal</a> --}}
                </div>
                <div>
                    © {{ date('Y') }} LYR Pickleball Club. All rights reserved.
                </div>
            </div>
        </footer>

        @livewireScripts
    </body>
</html>
