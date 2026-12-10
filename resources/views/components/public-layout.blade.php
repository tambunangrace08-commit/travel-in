@props(['title' => 'Travelin'])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} — {{ config('app.name', 'Travelin') }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="travel-theme min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <x-page-background />
        <header class="site-header">
            <nav class="site-container site-nav" x-data="{ open: false }">
                <a href="{{ route('home') }}" class="site-brand" aria-label="Travel-in, beranda">
                    <x-application-logo class="site-brand__logo" />
                </a>
                <button type="button" class="site-menu-toggle" @click="open = !open" :aria-expanded="open.toString()" :aria-label="open ? 'Tutup menu navigasi' : 'Buka menu navigasi'" aria-controls="public-navigation">
                    <svg x-show="!open" aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="open" x-cloak aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
                <div id="public-navigation" class="site-nav__links" :class="{ 'is-open': open }">
                    <a href="{{ route('trips.search') }}" class="site-nav__link">Cari perjalanan</a>
                    @auth
                        @php
                            $dashboardRoute = match (auth()->user()->role) {
                                'admin' => 'admin.dashboard',
                                'driver' => 'driver.dashboard',
                                default => 'dashboard',
                            };
                        @endphp
                        <a href="{{ route($dashboardRoute) }}" class="site-nav__link site-nav__link--button">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="site-nav__link">Masuk</a>
                        <a href="{{ route('register') }}" class="site-nav__link site-nav__link--button">Daftar</a>
                    @endauth
                </div>
            </nav>
        </header>

        @isset($header)
            <div class="site-page-header">
                <div class="site-container site-page-header__inner">{{ $header }}</div>
            </div>
        @endisset

        <main class="site-main">
            @if (session('status'))
                <div class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
                    <p class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</p>
                </div>
            @endif
            {{ $slot }}
        </main>
        <x-site-footer />
    </body>
</html>
