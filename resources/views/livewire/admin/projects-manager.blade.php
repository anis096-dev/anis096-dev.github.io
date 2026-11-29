<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-zinc-500">Manage portfolio projects and full case studies.</p>
        <button type="button" wire:click="create" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">+ New project</button>
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:bg-teal-500/10 dark:text-teal-200">{{ session('message') }}</div>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $editingId ? 'Edit project' : 'New project' }}</h2>

            <div class="mt-6 grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="p-title" class="block text-sm font-medium">Title</label>
                    <input id="p-title" type="text" wire:model="title" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-slug" class="block text-sm font-medium">Slug <span class="font-normal text-zinc-400">(optional)</span></label>
                    <input id="p-slug" type="text" wire:model="slug" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-category" class="block text-sm font-medium">Category</label>
                    <select id="p-category" wire:model="category" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach ($categories as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    @error('category') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="p-summary" class="block text-sm font-medium">Short summary</label>
                    <input id="p-summary" type="text" wire:model="shortSummary" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('shortSummary') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="md:col-span-2">
                    <label for="p-case" class="block text-sm font-medium">Case study (Markdown)</label>
                    <textarea id="p-case" rows="10" wire:model="caseStudyMarkdown" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 font-mono text-xs leading-6 dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                    @error('caseStudyMarkdown') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-stack" class="block text-sm font-medium">Tech stack <span class="font-normal text-zinc-400">(comma separated)</span></label>
                    <input id="p-stack" type="text" wire:model="techStackInput" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('techStackInput') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-thumb" class="block text-sm font-medium">Thumbnail <span class="font-normal text-zinc-400">(JPEG, PNG, WebP · max 2 MB)</span></label>
                    <input id="p-thumb" type="file" wire:model="thumbnail" accept="image/jpeg,image/png,image/webp" class="mt-1.5 w-full text-sm">
                    @error('thumbnail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @if ($editingId && $projects->firstWhere('id', $editingId)?->thumbnail_path)
                        <img src="{{ $projects->firstWhere('id', $editingId)->thumbnailUrl() }}" alt="Current thumbnail" class="mt-2 h-16 rounded-lg object-cover">
                    @endif
                </div>
                <div>
                    <label for="p-github" class="block text-sm font-medium">GitHub URL</label>
                    <input id="p-github" type="url" wire:model="githubUrl" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('githubUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-demo" class="block text-sm font-medium">Live demo URL</label>
                    <input id="p-demo" type="url" wire:model="liveDemoUrl" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('liveDemoUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="p-order" class="block text-sm font-medium">Sort order</label>
                    <input id="p-order" type="number" min="0" wire:model="sortOrder" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('sortOrder') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isFeatured" class="rounded border-zinc-300 text-teal-700 focus:ring-teal-500">
                    Feature on homepage
                </label>
            </div>

            <div class="mt-7 flex gap-3">
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-70">Save project</button>
                <button type="button" wire:click="cancel" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Cancel</button>
            </div>
        </form>
    @endif

    <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <table class="w-full text-left text-sm">
            <thead class="bg-zinc-50 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/50">
                <tr><th class="px-5 py-3">Project</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Order</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($projects as $project)
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $project->title }}</p>
                            <a href="{{ route('projects.show', $project) }}" target="_blank" rel="noopener noreferrer" class="text-xs text-teal-700 hover:underline dark:text-teal-300">/{{ $project->slug }} ↗</a>
                        </td>
                        <td class="px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $project->category->label() }}</td>
                        <td class="px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $project->sort_order }}</td>
                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="move({{ $project->id }}, 'up')" title="Move up" class="rounded border border-zinc-300 px-2 py-1 text-xs dark:border-zinc-700">↑</button>
                                <button type="button" wire:click="move({{ $project->id }}, 'down')" title="Move down" class="rounded border border-zinc-300 px-2 py-1 text-xs dark:border-zinc-700">↓</button>
                                <button type="button" wire:click="edit({{ $project->id }})" class="rounded border border-zinc-300 px-2.5 py-1 text-xs font-medium dark:border-zinc-700">Edit</button>
                                <button type="button" wire:click="delete({{ $project->id }})" wire:confirm="Delete this project permanently?" class="rounded border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 dark:border-red-900 dark:hover:bg-red-950/40">Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-zinc-500">No projects yet. Create your first case study.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
