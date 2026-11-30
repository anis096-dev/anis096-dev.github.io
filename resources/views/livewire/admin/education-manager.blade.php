<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-zinc-500">Manage the degrees and certifications displayed on the public homepage.</p>
        <button type="button" wire:click="create" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">+ New education</button>
    </div>

    @if ($successMessage)
        <div role="status" aria-live="polite" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ $successMessage }}
        </div>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-base font-semibold">{{ $editingId ? 'Edit education' : 'New education' }}</h2>
            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div>
                    <label for="ed-degree" class="block text-sm font-medium">Degree or certification title</label>
                    <input id="ed-degree" type="text" wire:model="degree" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('degree') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ed-institution" class="block text-sm font-medium">Institution or issuing organization</label>
                    <input id="ed-institution" type="text" wire:model="institution" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('institution') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ed-period" class="block text-sm font-medium">Period label</label>
                    <input id="ed-period" type="text" wire:model="periodLabel" placeholder="Sep 2019 – Dec 2021 or 2022" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('periodLabel') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ed-type" class="block text-sm font-medium">Type</label>
                    <select id="ed-type" wire:model="type" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach ($types as $option)
                            <option value="{{ $option['value'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="ed-details" class="block text-sm font-medium">Details <span class="font-normal text-zinc-400">(optional)</span></label>
                    <textarea id="ed-details" rows="4" wire:model="details" placeholder="Coursework, specialization or notes" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                    @error('details') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ed-order" class="block text-sm font-medium">Sort order</label>
                    <input id="ed-order" type="number" min="0" wire:model="sortOrder" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('sortOrder') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-7 flex gap-3">
                <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save education</button>
                <button type="button" wire:click="cancel" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium dark:border-zinc-700">Cancel</button>
            </div>
        </form>
    @endif

    @if ($educations->isEmpty())
        <section class="rounded-2xl border border-dashed border-zinc-300 bg-white p-6 text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-900">
            No education or certification records yet.
        </section>
    @endif

    @foreach ($educations as $education)
        <article class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start gap-3">
                <span @class([
                    'inline-flex shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
                    'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-500/10 dark:text-teal-300' => $education->type->value === 'degree',
                    'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300' => $education->type->value === 'certification',
                ])>{{ $education->type->label() }}</span>
                <div>
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $education->degree }}</h2>
                    <p class="mt-1 text-sm text-teal-700 dark:text-teal-300">{{ $education->institution }} · {{ $education->period_label }}</p>
                    @if ($education->details)
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $education->details }}</p>
                    @endif
                    <p class="mt-2 text-xs text-zinc-400">Sort order #{{ $education->sort_order }}</p>
                </div>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="edit({{ $education->id }})" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-sm font-medium dark:border-zinc-700">Edit</button>
                <button type="button" wire:click="delete({{ $education->id }})" wire:confirm="Delete this education entry?" class="rounded-lg border border-red-200 px-3 py-1.5 text-sm font-medium text-red-600 dark:border-red-900">Delete</button>
            </div>
        </article>
    @endforeach
</div>
