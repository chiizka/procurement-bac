<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in &middot; {{ config('app.name', 'Procurement System') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-900">
<div class="min-h-screen grid lg:grid-cols-2">

    {{-- Brand panel (desktop only) --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-gradient-to-br from-indigo-900 via-indigo-800 to-gray-900 p-12 text-white">
        <div class="pointer-events-none absolute -top-24 -right-24 h-96 w-96 rounded-full bg-indigo-500/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-sky-400/10 blur-3xl"></div>

        <div class="relative flex items-center gap-4">
            <img src="{{ asset('images/dole_bicol_logo.png') }}" alt="DOLE Bicol" class="h-14 w-14 rounded-full bg-white/95 p-1 object-contain">
            <img src="{{ asset('images/bagong_pilipinas_logo.png') }}" alt="Bagong Pilipinas" class="h-14 w-14 object-contain">
            <div class="leading-tight">
                <p class="text-xs uppercase tracking-widest text-indigo-200">Department of Labor and Employment</p>
                <p class="text-lg font-semibold">Regional Office No. 5</p>
            </div>
        </div>

        <div class="relative max-w-md">
            <h1 class="text-4xl font-bold leading-tight">Procurement Management System</h1>
            <p class="mt-4 text-indigo-100">
                One place for the Bids and Awards Committee to prepare and track every procurement document.
            </p>

            <ol class="mt-8 space-y-3 text-sm">
                @foreach ([
                    ['Purchase Request', 'Encode items and group PRs into lots'],
                    ['Request for Quotation', 'Pick PR items and send out for quotes'],
                    ['TWG Evaluation Report', 'Record supplier quotations and findings'],
                    ['Abstract of Quotations', 'Rank bidders and recommend the award'],
                    ['Purchase Order', 'Issue orders to awarded suppliers for goods'],
                    ['Job Order', 'Issue orders to awarded suppliers for services'],
                ] as $i => [$title, $desc])
                    <li class="flex items-start gap-4">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold ring-1 ring-white/20">{{ $i + 1 }}</span>
                        <span><span class="block font-medium">{{ $title }}</span><span class="text-indigo-200">{{ $desc }}</span></span>
                    </li>
                @endforeach
            </ol>
        </div>

        <p class="relative text-xs text-indigo-200">&copy; {{ date('Y') }} DOLE RO5 &middot; Authorized personnel only</p>
    </aside>

    {{-- Form panel --}}
    <main class="flex items-center justify-center bg-gray-50 px-6 py-12 sm:px-10">
        <div class="w-full max-w-md">

            {{-- Mobile brand --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <img src="{{ asset('images/dole_bicol_logo.png') }}" alt="DOLE Bicol" class="h-12 w-12 object-contain">
                <div class="leading-tight">
                    <p class="text-xs uppercase tracking-wider text-gray-500">DOLE Regional Office No. 5</p>
                    <p class="font-semibold text-gray-900">Procurement System</p>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10">
                <h2 class="text-2xl font-bold text-gray-900">Welcome back</h2>
                <p class="mt-1 text-sm text-gray-500">Sign in to continue to your workspace.</p>

                <x-auth-session-status class="mt-4" :status="session('status')" />

                @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
                    <div role="alert" class="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5"
                      x-data="{ show: false, loading: false }" @submit="loading = true">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
                        <div class="relative mt-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2.003 5.884 10 9.882l7.997-3.998A2 2 0 0 0 16 4H4a2 2 0 0 0-1.997 1.884Z"/><path d="m18 8.118-8 4-8-4V14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8.118Z"/></svg>
                            </span>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                                   autocomplete="username" placeholder="you@dole.gov.ph"
                                   @class([
                                       'block w-full rounded-lg py-2.5 pl-10 pr-3 text-sm shadow-sm focus:ring-indigo-500',
                                       'border-gray-300 focus:border-indigo-500' => ! $errors->has('email'),
                                       'border-red-400 focus:border-red-500 focus:ring-red-500' => $errors->has('email'),
                                   ])
                                   @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                        </div>
                        <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    {{-- Password --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 focus:outline-none focus-visible:underline">Forgot password?</a>
                            @endif
                        </div>
                        <div class="relative mt-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg>
                            </span>
                            <input id="password" :type="show ? 'text' : 'password'" name="password" required
                                   autocomplete="current-password" placeholder="Enter your password"
                                   @class([
                                       'block w-full rounded-lg py-2.5 pl-10 pr-11 text-sm shadow-sm focus:ring-indigo-500',
                                       'border-gray-300 focus:border-indigo-500' => ! $errors->has('password'),
                                       'border-red-400 focus:border-red-500 focus:ring-red-500' => $errors->has('password'),
                                   ])
                                   @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                            <button type="button" @click="show = ! show"
                                    class="absolute inset-y-0 right-0 flex items-center rounded-r-lg px-3 text-gray-400 hover:text-gray-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                    :aria-label="show ? 'Hide password' : 'Show password'" :aria-pressed="show.toString()">
                                <svg x-show="! show" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>
                                <svg x-show="show" x-cloak class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd"/><path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z"/></svg>
                            </button>
                        </div>
                        <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    {{-- Remember me --}}
                    <label for="remember_me" class="inline-flex cursor-pointer items-center">
                        <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))
                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span class="ms-2 text-sm text-gray-600">Keep me signed in on this device</span>
                    </label>

                    {{-- Submit --}}
                    <button type="submit" :disabled="loading"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">
                        <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"/></svg>
                        <span x-text="loading ? 'Signing in…' : 'Sign in'">Sign in</span>
                    </button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-gray-500">
                Trouble signing in? Contact your system administrator.
            </p>
        </div>
    </main>
</div>
</body>
</html>