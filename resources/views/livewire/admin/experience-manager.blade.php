<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-zinc-500">Manage the public career timeline.</p>
        <button type="button" wire:click="create" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">+ New role</button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-base font-semibold">{{ $editingId ? 'Edit experience' : 'New experience' }}</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div>
                    <label for="e-role" class="block text-sm font-medium">Role</label>
                    <input id="e-role" type="text" wire:model="role" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('role') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="e-company" class="block text-sm font-medium">Company</label>
                    <input id="e-company" type="text" wire:model="company" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('company') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="e-location" class="block text-sm font-medium">Location</label>
                    <input id="e-location" type="text" wire:model="location" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </div>
                <div>
                    <label for="e-order" class="block text-sm font-medium">Sort order</label>
                    <input id="e-order" type="number" min="0" wire:model="sortOrder" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </div>
                <div>
                    <label for="e-start" class="block text-sm font-medium">Start date</label>
                    <input id="e-start" type="date" wire:model="startDate" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('startDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="e-end" class="block text-sm font-medium">End date</label>
                    <input id="e-end" type="date" wire:model="endDate" @disabled($isCurrent) class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-950">
                    @error('endDate') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="e-highlights" class="block text-sm font-medium">Highlights <span class="font-normal text-zinc-400">(one per line)</span></label>
                    <textarea id="e-highlights" rows="5" wire:model="highlightsInput" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                    @error('highlightsInput') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isCurrent" class="rounded border-zinc-300 text-teal-700 focus:ring-teal-500">
                    This is my current role
                </label>
            </div>
            <div class="mt-7 flex gap-3">
                <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save experience</button>
                <button type="button" wire:click="cancel" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium dark:border-zinc-700">Cancel</button>
            </div>
        </form>
    @endif

    @foreach ($experiences as $experience)
        <article class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div>
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $experience->role }}</h2>
                <p class="mt-1 text-sm text-teal-700 dark:text-teal-300">{{ $experience->company }} · {{ $experience->periodLabel() }}</p>
                <ul class="mt-3 list-inside list-disc space-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                    @foreach ($experience->highlights as $highlight)
                        <li>{{ $highlight }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="edit({{ $experience->id }})" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-sm font-medium dark:border-zinc-700">Edit</button>
                <button type="button" wire:click="delete({{ $experience->id }})" wire:confirm="Delete this experience entry?" class="rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-600 dark:border-red-900">Delete</button>
            </div>
        </article>
    @endforeach
</div>
