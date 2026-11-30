<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin Login') — Anis Awadi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @unless (\App\Support\StaticExport::active())
        @livewireStyles
    @endunless
</head>
<body class="min-h-screen bg-zinc-100 font-sans text-zinc-800 antialiased dark:bg-zinc-950 dark:text-zinc-200">
    <div class="flex min-h-screen items-center justify-center px-5 py-12">
        <div class="w-full max-w-md">
            <a href="{{ route('home') }}" class="mb-8 inline-flex items-center gap-2 rounded text-sm font-semibold text-zinc-600 transition hover:text-teal-700 dark:text-zinc-300">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-gradient-to-br from-teal-600 to-emerald-500 text-xs font-bold text-white">AA</span>
                Back to portfolio
            </a>

            {{ $slot ?? '' }}
            @yield('content')

            <p class="mt-6 text-center text-xs text-zinc-500">Protected area · Authorised administrators only</p>
        </div>
    </div>
    @unless (\App\Support\StaticExport::active())
        @livewireScripts
    @endunless
</body>
</html>
