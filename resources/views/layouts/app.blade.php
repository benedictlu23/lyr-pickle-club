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

        <title>{{ config('app.name', 'HHRL') }}</title>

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
    <body class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen transition-colors duration-200"
          x-cloak
          x-data="{ name: @js(auth()->user()->name) }"
          x-on:name-updated.window="name = $event.detail.name">
    <x-layout>
        <x-slot:top>
            <x-dialog />
            <x-toast />
        </x-slot:top>
        <x-slot:header>
            <x-layout.header>
                <x-slot:right>
                    <x-dropdown>
                        <x-slot:action>
                            <div>
                                <button class="cursor-pointer" x-on:click="show = !show">
                                    <span class="text-base font-semibold text-primary-500" x-text="`Hello, ${name}!`"></span>
                                </button>
                            </div>
                        </x-slot:action>
                        <x-slot:header>
                            <button
                                type="button"
                                x-on:click="toggleTheme()"
                                :aria-label="darkTheme ? 'Switch to light theme' : 'Switch to dark theme'"
                                :title="darkTheme ? 'Switch to light theme' : 'Switch to dark theme'"
                                class="p-2 sm:px-3 sm:py-2 rounded-xl bg-white hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 transition flex items-center gap-1.5 text-xs font-bold shadow-xs cursor-pointer w-full align-center justify-center"
                            >
                                <template x-if="darkTheme">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                        </svg>
                                        <span class="hidden sm:inline">Switch to Light</span>
                                    </div>
                                </template>
                                <template x-if="!darkTheme">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                                        </svg>
                                        <span class="hidden sm:inline">Switch to Dark</span>
                                    </div>
                                </template>
                            </button>
                        </x-slot:header>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown.items :text="__('Profile')" :href="route('user.profile')" />
                            <x-dropdown.items :text="__('Logout')" onclick="event.preventDefault(); this.closest('form').submit();" separator />
                        </form>
                    </x-dropdown>
                </x-slot:right>
            </x-layout.header>
        </x-slot:header>
        <x-slot:menu>
            <x-side-bar smart collapsible>
                <x-slot:brand>
                    <div class="my-4 flex items-center justify-center">
                        <img src="{{ asset('/assets/images/LYR-PickleClub.png') }}" width="150" height="150" />
                    </div>
                </x-slot:brand>
                <x-slot:brand-collapsed>
                    <div class="my-4 flex items-center justify-center">
                        <img src="{{ asset('/assets/images/LYR-PickleClub.png') }}" width="80" height="80" />
                    </div>
                </x-slot:brand-collapsed>
                <x-side-bar.item text="Overview" icon="home" :route="route('dashboard')"  />
                <x-side-bar.item text="Courts" icon="squares-2x2" :route="route('admin.courts')" />
                <x-side-bar.item text="Hours & Overrides" icon="clock" :route="route('admin.operating-hours')" />
                <x-side-bar.item text="Pricing Engine" icon="currency-dollar" :route="route('admin.pricing-rules')" />
                <x-side-bar.item text="Bookings" icon="calendar" :route="route('admin.bookings')" />
                <x-side-bar.item text="Hero Carousel" icon="photo" :route="route('admin.carousel')" />
                <x-side-bar.item text="Users" icon="users" :route="route('users.index')" />
                @if(auth()->user()->isManager())
                    <x-side-bar.item text="AI Assistant" icon="sparkles" :route="route('admin.ai-assistant')" />
                @endif
                <x-side-bar.item text="Public Booking Grid" icon="arrow-uturn-left" :route="route('welcome')" />

            </x-side-bar>
        </x-slot:menu>
        {{ $slot }}
    </x-layout>



    @livewireScripts
    </body>
</html>

