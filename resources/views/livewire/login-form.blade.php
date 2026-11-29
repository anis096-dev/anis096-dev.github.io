<div class="rounded-3xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
    <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Portfolio CMS</p>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Admin sign in</h1>
    <p class="mt-2 text-sm text-zinc-500">Manage case studies, skills and incoming messages.</p>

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
</div>
