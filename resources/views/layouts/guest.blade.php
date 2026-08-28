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
        <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'LYR Pickleball Club') }}</title>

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
    <body
        x-cloak
        class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen selection:bg-lime-500 selection:text-slate-950 transition-colors duration-200"
    >
        <div class="min-h-screen flex flex-col justify-between items-center py-4 sm:py-8 px-3 sm:px-6 relative">
            <div class="w-full max-w-4xl flex items-center justify-between pb-4">
                <a href="{{ route('welcome') }}" class="flex items-center gap-2.5 group">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-lime-400 to-emerald-500 text-slate-950 flex items-center justify-center font-black text-lg sm:text-xl shadow-md group-hover:scale-105 transition">
                        🎾
                    </div>
                    <div>
                        <span class="text-base sm:text-lg font-black tracking-tight uppercase text-slate-900 dark:text-white group-hover:text-lime-500 dark:group-hover:text-lime-400 transition">
                            LYR Pickleball
                        </span>
                        <span class="hidden sm:inline-block px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-lime-500/15 text-lime-700 dark:text-lime-400 border border-lime-500/30 ml-1">
                            Club
                        </span>
                    </div>
                </a>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-on:click="toggleTheme()"
                        class="p-2 sm:px-3 sm:py-2 rounded-xl bg-white hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition flex items-center gap-1.5 text-xs font-bold shadow-xs cursor-pointer"
                        :title="darkTheme ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                    >
                        <template x-if="darkTheme">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <span class="hidden sm:inline text-xs font-semibold">Light</span>
                            </div>
                        </template>
                        <template x-if="!darkTheme">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                                <span class="hidden sm:inline text-xs font-semibold">Dark</span>
                            </div>
                        </template>
                    </button>
                </div>
            </div>

            <div class="w-full max-w-4xl flex-1 flex flex-col justify-center">
                {{ $slot }}
            </div>

            <footer class="w-full max-w-4xl pt-6 pb-2 text-center text-xs text-slate-500 dark:text-slate-500 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-200 dark:border-slate-900 mt-6">
                <span>© {{ date('Y') }} LYR Pickleball Club • Tagum City</span>
                <div class="flex items-center gap-3">
                    <a href="{{ route('welcome') }}" class="hover:text-lime-600 dark:hover:text-lime-400 transition">Court Schedule</a>
                    <a href="{{ route('find-booking') }}" class="hover:text-lime-600 dark:hover:text-lime-400 transition">Find Booking</a>
                </div>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
