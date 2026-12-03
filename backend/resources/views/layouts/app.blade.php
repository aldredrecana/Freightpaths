<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        {{-- Used by the trip maps (resources/js/route-pins.js). --}}
        <meta name="route-preview-url" content="{{ route('route.preview') }}">
        <meta name="reverse-geocode-url" content="{{ route('geocode.reverse') }}">
    @endauth

    @auth
        {{-- Sign out when the site is opened in a new tab after every FreightPath tab was closed,
             so the next person on this computer lands on the login page, not the dashboard.
             sessionStorage is per tab (gone when the tab closes); open tabs write a heartbeat to
             localStorage so opening a second tab while one is still open keeps you signed in. --}}
        <script>
            (function() {
                var ALIVE = 'fp-alive',
                    TAB = 'fp-tab',
                    MAX_AGE = 90000;
                try {
                    var last = Number(localStorage.getItem(ALIVE)) || 0;
                    if (!sessionStorage.getItem(TAB) && Date.now() - last > MAX_AGE) {
                        document.documentElement.style.visibility = 'hidden';
                        fetch(@json(route('logout')), {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-CSRF-TOKEN': @json(csrf_token()),
                                'Accept': 'text/html'
                            },
                        }).finally(function() {
                            location.replace(@json(route('login')));
                        });
                        return;
                    }
                    sessionStorage.setItem(TAB, '1');
                    var beat = function() {
                        localStorage.setItem(ALIVE, String(Date.now()));
                    };
                    beat();
                    setInterval(beat, 5000);
                } catch (e) {
                    /* storage blocked: rely on the server's idle timeout */ }
            })
            ();
        </script>
    @endauth

    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />


    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-gray-900 antialiased">
    @php
        $user = auth()->user();
        $navItems = $user->hasRole('driver')
            ? [
                ['Dashboard', 'dashboard', 'dashboard', 'grid'],
                ['My Deliveries', 'schedules.mine', 'schedules.*', 'package'],
            ]
            : [
                ['Dashboard', 'dashboard', 'dashboard', 'grid'],
                ['Driver Management', 'drivers.index', 'drivers.*', 'users'],
                ['Truck Management', 'trucks.index', 'trucks.*', 'truck'],
                ['Schedule Management', 'schedules.index', 'schedules.*', 'calendar'],
                ['GPS Tracking', 'map.index', 'map.*', 'map'],
                ['Problem Reports', 'incidents.index', 'incidents.*', 'alert'],
                ['Transaction History', 'transactions.index', 'transactions.*', 'history'],
            ];

        $section = request()->routeIs('profile.*')
            ? 'Profile'
            : data_get(collect($navItems)->first(fn($item) => request()->routeIs($item[2])), 0, 'Dashboard');
    @endphp

    <div x-data="{ sidebar: false }" class="min-h-screen bg-[#F6F7FB]">
        @include('layouts.navigation', ['items' => $navItems])

        <div class="lg:pl-64">
            @include('layouts.topbar', ['section' => $section])

            <!-- Page Heading -->
            @isset($header)
                <header class="border-b border-gray-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </div>
</body>

</html>
