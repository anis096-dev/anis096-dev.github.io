@php
    $isStaticExport = (bool) ($demoConfig['isStatic'] ?? false);
@endphp

<div class="rounded-3xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
     @if ($isStaticExport) x-data="demoLoginForm(@js($demoConfig))" @endif>
    {{-- The static page is exported once, so the query flag must be read at runtime too. --}}
    <div id="demo-expired-banner" role="alert" class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-700/60 dark:bg-amber-500/10 dark:text-amber-200 {{ request()->query('expired') === '1' ? '' : 'hidden' }}">
        Demo session expired after 10 minutes. All sandbox changes have been reset.
    </div>
    <script>
        if (new URLSearchParams(window.location.search).get('expired') === '1') {
            document.getElementById('demo-expired-banner').classList.remove('hidden');
        }
    </script>

    <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Portfolio CMS</p>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Admin sign in</h1>
    <p class="mt-2 text-sm text-zinc-500">Manage case studies, skills and incoming messages.</p>

    @if ($isStaticExport)
        <form x-on:submit.prevent="submit()" class="mt-8 space-y-5">
            <div>
                <label for="static-email" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Email address</label>
                <input id="static-email" type="email" x-model="email" autocomplete="username" autofocus class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            </div>
            <div>
                <label for="static-password" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Password</label>
                <input id="static-password" type="password" x-model="password" autocomplete="current-password" class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
            </div>
            <p x-show="error" x-text="error" x-cloak class="text-xs text-red-600 dark:text-red-400"></p>
            <label class="flex items-center gap-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" class="rounded border-zinc-300 text-teal-700 focus:ring-teal-500">
                Remember me
            </label>
            <button type="submit" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800">
                Sign in
            </button>
        </form>
    @else
        <form wire:submit="authenticate" class="mt-8 space-y-5">
            <div>
                <label for="email" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Email address</label>
                <input id="email" type="email" wire:model="email" autocomplete="username" autofocus class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('email') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Password</label>
                <input id="password" type="password" wire:model="password" autocomplete="current-password" class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                @error('password') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2.5 text-sm text-zinc-600 dark:text-zinc-300">
                <input type="checkbox" wire:model="remember" class="rounded border-zinc-300 text-teal-700 focus:ring-teal-500">
                Remember me
            </label>
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 disabled:opacity-70">
                <span wire:loading.remove>Sign in</span>
                <span wire:loading>Signing in…</span>
            </button>
        </form>
    @endif

    <section class="mt-8 rounded-2xl border border-teal-200 bg-teal-50/70 p-5 dark:border-teal-800/60 dark:bg-teal-500/5">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-800 dark:text-teal-300">Recruiter Demo Access</p>
        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">Try the full admin sandbox with these credentials. All changes stay in your browser.</p>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex items-center justify-between gap-3">
                <dt class="font-medium text-zinc-700 dark:text-zinc-200">Email</dt>
                <dd><code class="rounded bg-white px-2 py-1 text-xs text-zinc-800 dark:bg-zinc-950 dark:text-zinc-100">demo@anis096.dev</code></dd>
            </div>
            <div class="flex items-center justify-between gap-3">
                <dt class="font-medium text-zinc-700 dark:text-zinc-200">Password</dt>
                <dd><code class="rounded bg-white px-2 py-1 text-xs text-zinc-800 dark:bg-zinc-950 dark:text-zinc-100">demo1234</code></dd>
            </div>
        </dl>
        @if ($isStaticExport)
            <button type="button" x-on:click="fillAndEnter()" class="mt-5 w-full rounded-xl border border-teal-700 px-4 py-2.5 text-sm font-semibold text-teal-800 transition hover:bg-teal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:text-teal-200 dark:hover:bg-teal-500/10">
                Fill &amp; Enter Demo
            </button>
        @else
            <button type="button" wire:click="fillDemo" onclick="beginDemoSession()" class="mt-5 w-full rounded-xl border border-teal-700 px-4 py-2.5 text-sm font-semibold text-teal-800 transition hover:bg-teal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:text-teal-200 dark:hover:bg-teal-500/10">
                Fill &amp; Enter Demo
            </button>
        @endif
        <p class="mt-3 text-center text-xs text-zinc-500">The sandbox resets automatically after 10 minutes.</p>
    </section>
</div>
