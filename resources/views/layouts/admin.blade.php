<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') — Portfolio CMS</title>
    <script>
        (() => {
            const stored = localStorage.getItem('portfolio-theme');
            document.documentElement.classList.toggle('dark', stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-zinc-100 font-sans text-zinc-800 antialiased dark:bg-zinc-950 dark:text-zinc-200">
    <div class="flex min-h-screen">
        <aside class="hidden w-64 shrink-0 border-r border-zinc-200 bg-white px-4 py-6 dark:border-zinc-800 dark:bg-zinc-900 lg:block">
            <div class="mb-8 flex items-center gap-3 px-2">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-gradient-to-br from-teal-600 to-emerald-500 text-sm font-bold text-white">AA</span>
                <div>
                    <p class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Portfolio CMS</p>
                    <p class="text-xs text-zinc-500">Admin dashboard</p>
                </div>
            </div>

            <nav aria-label="Admin" class="space-y-1 text-sm">
                @php
                    $links = [
                        ['route' => 'admin.dashboard', 'label' => 'Overview', 'icon' => '▦'],
                        ['route' => 'admin.projects', 'label' => 'Projects & Case Studies', 'icon' => '◈'],
                        ['route' => 'admin.skills', 'label' => 'Skills', 'icon' => '◇'],
                        ['route' => 'admin.experience', 'label' => 'Experience', 'icon' => '▤'],
                        ['route' => 'admin.educations', 'label' => 'Education', 'icon' => '▧'],
                        ['route' => 'admin.profile', 'label' => 'Profile Settings', 'icon' => '⚙'],
                        ['route' => 'admin.messages', 'label' => 'Messages', 'icon' => '✉'],
                        ['route' => 'admin.job-applications', 'label' => 'AI Job Match & CV Builder', 'icon' => '✦'],
                    ];
                @endphp

                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}"
                       @class([
                           'flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition',
                           'bg-teal-50 text-teal-800 dark:bg-teal-500/10 dark:text-teal-200' => request()->routeIs($link['route']),
                           'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800' => ! request()->routeIs($link['route']),
                       ])>
                        <span aria-hidden="true" class="text-base">{{ $link['icon'] }}</span>
                        <span>{{ $link['label'] }}</span>
                        @if ($link['route'] === 'admin.messages')
                            <livewire:admin.unread-badge />
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="mt-8 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                <p class="px-3 text-xs font-semibold uppercase tracking-wide text-zinc-400">Signed in as</p>
                <p class="px-3 py-2 text-sm text-zinc-700 dark:text-zinc-200">{{ auth()->user()->email }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-600 transition hover:border-teal-500 hover:text-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-zinc-700 dark:text-zinc-300">Log out</button>
                </form>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-b border-zinc-200 bg-white px-5 py-4 dark:border-zinc-800 dark:bg-zinc-900 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">@yield('title', 'Admin')</h1>
                        <p class="text-xs text-zinc-500">Manage your public portfolio content</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-medium text-zinc-600 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-300">View site ↗</a>
                        <details class="relative lg:hidden">
                            <summary class="cursor-pointer rounded-lg border border-zinc-300 px-3 py-2 text-xs font-medium dark:border-zinc-700">Menu</summary>
                            <div class="absolute right-0 z-50 mt-2 w-52 rounded-xl border border-zinc-200 bg-white p-2 text-sm shadow-xl dark:border-zinc-700 dark:bg-zinc-900">
                                @foreach ($links as $link)
                                    <a @class([
                                        'block rounded-lg px-3 py-2 hover:bg-zinc-100 dark:hover:bg-zinc-800',
                                        'bg-teal-50 font-semibold text-teal-800 dark:bg-teal-500/10 dark:text-teal-200' => request()->routeIs($link['route']),
                                    ]) href="{{ route($link['route']) }}">{{ $link['label'] }}</a>
                                @endforeach
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-left hover:bg-zinc-100 dark:hover:bg-zinc-800">Log out</button>
                                </form>
                            </div>
                        </details>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-5 py-8 lg:px-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
