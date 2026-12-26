<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-zinc-500">Organise the skills displayed on the public homepage.</p>
        <button type="button" wire:click="create" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">+ New skill</button>
    </div>

    @if ($showForm)
        <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-base font-semibold">{{ $editingId ? 'Edit skill' : 'New skill' }}</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="s-name" class="block text-sm font-medium">Name</label>
                    <input id="s-name" type="text" wire:model="name" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="s-category" class="block text-sm font-medium">Category</label>
                    <input id="s-category" type="text" list="s-category-options" wire:model="category" autocomplete="off" placeholder="Choose or type a new category" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    <datalist id="s-category-options">
                        @foreach ($categories as $option)
                            <option value="{{ $option }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-zinc-500">Pick an existing category or type a new one to create it on save.</p>
                    @error('category') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="s-prof" class="block text-sm font-medium">Proficiency <span class="font-normal text-zinc-400">(optional)</span></label>
                    <input id="s-prof" type="text" wire:model="proficiency" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                </div>
                <div>
                    <label for="s-order" class="block text-sm font-medium">Sort order</label>
                    <input id="s-order" type="number" min="0" wire:model="sortOrder" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('sortOrder') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-7 flex gap-3">
                <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save skill</button>
                <button type="button" wire:click="cancel" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium dark:border-zinc-700">Cancel</button>
            </div>
        </form>
    @endif

    @foreach ($skills as $category => $group)
        <section class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $category }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($group as $skill)
                    <div class="flex items-center gap-2 rounded-lg bg-zinc-100 px-3 py-2 text-sm dark:bg-zinc-800">
                        <span>{{ $skill->name }}</span>
                        <span class="text-xs text-zinc-400">#{{ $skill->sort_order }}</span>
                        <button type="button" wire:click="edit({{ $skill->id }})" class="text-xs font-medium text-teal-700 hover:underline dark:text-teal-300">Edit</button>
                        <button type="button" wire:click="delete({{ $skill->id }})" wire:confirm="Delete this skill?" class="text-xs font-medium text-red-600 hover:underline">Delete</button>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
