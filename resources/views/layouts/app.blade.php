<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', ($profile->full_name ?? 'Anis Awadi').' — '.($profile->headline ?? 'Laravel Full Stack Developer'))</title>
    <meta name="description" content="@yield('description', $profile->bio ?? 'Laravel Full Stack Developer specialised in health IT, eHealth and secure SaaS platforms.')">
    <meta name="theme-color" content="#0f766e">

    <meta property="og:type" content="@yield('og:type', 'website')">
    <meta property="og:title" content="@yield('og:title', $profile->full_name ?? 'Anis Awadi')">
    <meta property="og:description" content="@yield('og:description', $profile->headline ?? 'Laravel Full Stack Developer')">
    <meta property="og:url" content="@yield('og:url', url()->current())">
    <meta property="og:image" content="@yield('og:image', asset('images/og-cover.svg'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og:title', $profile->full_name ?? 'Anis Awadi')">
    <meta name="twitter:description" content="@yield('og:description', $profile->headline ?? 'Laravel Full Stack Developer')">

    <link rel="canonical" href="@yield('canonical', url()->current())">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    <script>
        (() => {
            const stored = localStorage.getItem('portfolio-theme');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', stored ? stored === 'dark' : prefersDark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-zinc-50 font-sans text-zinc-800 antialiased selection:bg-teal-200 selection:text-teal-950 dark:bg-zinc-950 dark:text-zinc-200 dark:selection:bg-teal-500/40">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-teal-600 focus:px-4 focus:py-2 focus:text-white focus:shadow-lg">Skip to content</a>

    <div x-data="{ dark: document.documentElement.classList.contains('dark') }"
         x-init="$watch('dark', value => {
             document.documentElement.classList.toggle('dark', value);
             localStorage.setItem('portfolio-theme', value ? 'dark' : 'light');
         })">
        <header class="sticky top-0 z-40 border-b border-zinc-200/80 bg-white/80 backdrop-blur dark:border-zinc-800 dark:bg-zinc-950/80">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-4 sm:px-8">
                <a href="{{ route('home') }}" class="group inline-flex items-center gap-3 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-gradient-to-br from-teal-600 to-emerald-500 text-sm font-bold tracking-tight text-white shadow-sm">AA</span>
                    <span class="text-sm font-semibold tracking-tight text-zinc-900 dark:text-zinc-100 sm:text-base">Anis Awadi<span class="block text-xs font-normal text-zinc-500 dark:text-zinc-400">Laravel &amp; Health IT</span></span>
                </a>

                <nav aria-label="Primary" class="hidden items-center gap-7 text-sm font-medium text-zinc-600 dark:text-zinc-300 md:flex">
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ route('home') }}#projects">Projects</a>
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ route('home') }}#experience">Experience</a>
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ route('home') }}#skills">Skills</a>
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ route('home') }}#contact">Contact</a>
                </nav>

                <div class="flex items-center gap-2">
                    <a href="{{ route('login') }}" class="hidden rounded-lg border border-teal-600 px-3.5 py-2 text-sm font-semibold text-teal-700 transition hover:bg-teal-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-teal-500 dark:text-teal-300 dark:hover:bg-teal-500/10 sm:inline-block">Admin Demo</a>

                    <button type="button"
                            @click="dark = !dark"
                            :aria-label="dark ? 'Switch to light mode' : 'Switch to dark mode'"
                            class="grid h-9 w-9 place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 transition hover:border-teal-400 hover:text-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300 dark:hover:border-teal-500">
                        <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.36-6.36-1.42 1.42M7.05 16.95l-1.42 1.42m12.73 0-1.42-1.42M7.05 7.05 5.63 5.63M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/></svg>
                        <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.5 14.4A8.5 8.5 0 0 1 9.6 3.5 8.5 8.5 0 1 0 20.5 14.4Z"/></svg>
                    </button>

                    @unless ($isStaticExport ?? false)
                        @auth
                            <a href="{{ route('admin.dashboard') }}" class="hidden rounded-lg bg-teal-700 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 sm:inline-block">Dashboard</a>
                        @else
                            <a href="{{ route('login') }}" class="hidden rounded-lg border border-zinc-300 px-3.5 py-2 text-sm font-semibold text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-zinc-700 dark:text-zinc-200 sm:inline-block">Admin</a>
                        @endauth
                    @endunless

                    <details class="relative md:hidden">
                        <summary class="grid h-9 w-9 cursor-pointer list-none place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300" aria-label="Open navigation">☰</summary>
                        <div class="absolute right-0 mt-2 w-44 rounded-xl border border-zinc-200 bg-white p-2 text-sm shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                            <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('home') }}#projects">Projects</a>
                            <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('home') }}#experience">Experience</a>
                            <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('home') }}#skills">Skills</a>
                            <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('home') }}#contact">Contact</a>
                            <a class="block rounded-lg px-3 py-2 font-semibold text-teal-700 hover:bg-teal-50 dark:text-teal-300 dark:hover:bg-teal-500/10" href="{{ route('login') }}">Admin Demo</a>
                            @unless ($isStaticExport ?? false)
                                @auth
                                    <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('admin.dashboard') }}">Dashboard</a>
                                @else
                                    <a class="block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800" href="{{ route('login') }}">Admin</a>
                                @endauth
                            @endunless
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main id="main" class="flex-1">
            {{ $slot ?? '' }}
            @yield('content')
        </main>

        <footer class="border-t border-zinc-200 bg-white py-10 dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-5 sm:px-8 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Anis Awadi</p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Laravel Full Stack Developer · Health IT &amp; eHealth Specialist · Jendouba, Tunisia</p>
                </div>
                <div class="flex flex-wrap gap-5 text-sm text-zinc-600 dark:text-zinc-300">
                    @if ($githubUrl = $profile->github_url ?? null)
                        <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer">GitHub ↗</a>
                    @endif
                    @if ($linkedinUrl = $profile->linkedin_url ?? null)
                        <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ $linkedinUrl }}" target="_blank" rel="noopener noreferrer">LinkedIn ↗</a>
                    @endif
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="mailto:{{ $profile->email ?? 'anis.aw0096@gmail.com' }}">Email ↗</a>
                    <a class="rounded transition hover:text-teal-700 dark:hover:text-teal-300" href="{{ route('login') }}">Admin Demo ↗</a>
                    <span class="text-zinc-400 dark:text-zinc-500">© {{ now()->year }}</span>
                </div>
            </div>
        </footer>
    </div>

    @livewireScripts
</body>
</html>
