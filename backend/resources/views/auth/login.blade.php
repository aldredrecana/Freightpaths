<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'FreightPath') }} - Sign in</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

{{-- Soft mint page with one big rounded "screen": photo scene behind, white sign-in card on the right. --}}

<body class="font-sans text-gray-900 antialiased bg-[#D9F0EA]">
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-8">

        <div
            class="w-full max-w-6xl rounded-[2.75rem] bg-[#0E2F30] p-3 shadow-[0_30px_80px_-20px_rgba(7,59,60,0.45)] sm:p-4">
            <div class="relative overflow-hidden rounded-[2.1rem] bg-[#CFE9E2]">

                {{-- The scene (photo) fills the whole screen; hidden on phones. --}}
                <img src="{{ asset('images/login.webp') }}" alt="" aria-hidden="true"
                    class="absolute inset-0 hidden h-full w-full object-cover object-[center_85%] lg:block"
                    onerror="this.remove()">
                <div
                    class="absolute inset-0 hidden bg-gradient-to-r from-[#0B6E6E]/25 via-transparent to-transparent lg:block">
                </div>

                <div class="relative grid min-h-[640px] lg:grid-cols-[1fr_minmax(0,440px)]">

                    {{-- Left: a small caption over the photo. --}}
                    <div class="hidden flex-col justify-between p-10 lg:flex">
                        <span
                            class="inline-flex w-fit items-center gap-2 rounded-full bg-white/80 px-4 py-2 text-xs font-semibold text-[#0E2F30] shadow-sm backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-accent-400"></span> Connected fleets. Clearer roads.
                        </span>
                        <p
                            class="max-w-xs rounded-2xl bg-[#0E2F30]/55 px-5 py-4 text-sm leading-relaxed text-white backdrop-blur">
                            <span class="block text-lg font-bold">Every mile. Under control.</span>
                            Trips, drivers and GPS in one place.
                        </p>
                    </div>

                    {{-- Right: the white sign-in card. --}}
                    <div class="flex items-stretch p-3 sm:p-5">
                        <div class="flex w-full flex-col rounded-[1.75rem] bg-white px-7 py-10 shadow-xl sm:px-10">

                            <div class="flex justify-center"><x-brand-logo /></div>

                            <h1
                                class="mt-8 text-center text-4xl font-semibold leading-tight tracking-tight text-[#0E2F30]">
                                Welcome<br>back
                            </h1>
                            <p class="mt-3 text-center text-sm text-gray-500">Sign in to your FreightPath account.</p>

                            <x-auth-session-status class="mt-5 text-center" :status="session('status')" />

                            <form method="POST" action="{{ route('login') }}"
                                class="mx-auto mt-8 w-full max-w-xs space-y-4">
                                @csrf

                                {{-- Sign in as: pill switch --}}
                                <div class="grid grid-cols-2 gap-1 rounded-full bg-[#EEF6F4] p-1">
                                    @foreach (['admin' => 'Admin', 'dispatcher' => 'Dispatcher'] as $value => $text)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="login_as" value="{{ $value }}"
                                                class="peer sr-only"
                                                {{ old('login_as', 'dispatcher') === $value ? 'checked' : '' }}>
                                            <span
                                                class="flex items-center justify-center rounded-full px-4 py-2 text-sm font-medium text-gray-500 transition peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                                {{ $text }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>

                                <div>
                                    <label for="email" class="sr-only">Email address</label>
                                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                                        required autofocus autocomplete="username" placeholder="Email address"
                                        class="block w-full rounded-full border border-gray-200 bg-white px-5 py-3 text-sm placeholder-gray-400 focus:border-brand-500 focus:ring-brand-500">
                                    <x-input-error :messages="$errors->get('email')" class="mt-2 px-2" />
                                </div>

                                <div x-data="{ show: false }">
                                    <label for="password" class="sr-only">Password</label>
                                    <div class="relative">
                                        <input id="password" name="password" :type="show ? 'text' : 'password'"
                                            type="password" required autocomplete="current-password"
                                            placeholder="Password"
                                            class="block w-full rounded-full border border-gray-200 bg-white px-5 py-3 pr-12 text-sm placeholder-gray-400 focus:border-brand-500 focus:ring-brand-500">
                                        <button type="button" @click="show = ! show"
                                            :aria-label="show ? 'Hide password' : 'Show password'"
                                            class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 hover:text-brand-700">
                                            <svg x-show="! show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                                class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor"
                                                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                                                aria-hidden="true">
                                                <path
                                                    d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.2A10.5 10.5 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7c1.8 0 3.4-.5 4.8-1.3" />
                                            </svg>
                                        </button>
                                    </div>
                                    <x-input-error :messages="$errors->get('password')" class="mt-2 px-2" />
                                </div>

                                <label class="flex items-center gap-2 px-2 text-sm text-gray-600">
                                    <input type="checkbox" name="remember" checked
                                        class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500">
                                    Keep me signed in
                                </label>

                                <button type="submit"
                                    class="w-full rounded-full bg-brand-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                    Sign in
                                </button>
                            </form>

                            <p class="mx-auto mt-6 max-w-xs text-center text-xs leading-relaxed text-gray-500">
                                Drivers sign in on the <span class="font-semibold text-brand-700">FreightPath mobile
                                    app</span>.
                            </p>

                            <p class="mt-auto pt-8 text-center text-sm text-gray-500">
                                @if (Route::has('register'))
                                    No account? <a href="{{ route('register') }}"
                                        class="font-semibold text-brand-700 hover:underline">Register</a>
                                @else
                                    Need an account? <span class="font-semibold text-brand-700">Ask your
                                        administrator.</span>
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
