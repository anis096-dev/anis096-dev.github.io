<div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-zinc-500">Manage portfolio projects, case studies and screenshots.</p>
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
                    <label for="p-category" class="block text-sm font-medium">Category <span class="font-normal text-zinc-400">(optional)</span></label>
                    <input id="p-category" type="text" list="p-category-options" wire:model="category" autocomplete="off" placeholder="Choose or type a new category" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    <datalist id="p-category-options">
                        @foreach ($categories as $option)
                            <option value="{{ $option }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-zinc-500">Pick an existing category or type a new one to create it on save.</p>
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

                <div class="md:col-span-2 rounded-xl border border-zinc-200 bg-zinc-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/40">
                    <div>
                        <label for="p-thumb" class="block text-sm font-medium">Main cover image <span class="font-normal text-zinc-400">(JPEG, PNG, WebP · max 4 MB · min 320×180)</span></label>
                        <input id="p-thumb" type="file" wire:model="thumbnail" accept="image/jpeg,image/png,image/webp" class="mt-1.5 w-full text-sm">
                        @error('thumbnail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                        @if ($thumbnail)
                            <div class="mt-3 flex items-center gap-3">
                                @if (method_exists($thumbnail, 'isPreviewable') && $thumbnail->isPreviewable())
                                    <img src="{{ $thumbnail->temporaryUrl() }}" alt="New cover preview" class="h-20 w-36 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                                @endif
                                <div>
                                    <p class="text-xs text-zinc-500">{{ $thumbnail->getClientOriginalName() }}</p>
                                    <button type="button" wire:click="removeThumbnail" class="mt-1 text-xs font-semibold text-red-600 hover:underline">Remove preview</button>
                                </div>
                            </div>
                        @elseif ($editingProject?->thumbnailUrl())
                            <div class="mt-3 flex items-center gap-3">
                                <img src="{{ $editingProject->thumbnailUrl() }}" alt="Current cover" class="h-20 w-36 rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                                <button type="button" wire:click="removeThumbnail" wire:confirm="Delete the current cover image?" class="text-xs font-semibold text-red-600 hover:underline">Remove cover</button>
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                        <label for="p-gallery" class="block text-sm font-medium">Gallery screenshots <span class="font-normal text-zinc-400">(multiple images · same limits)</span></label>
                        <input id="p-gallery" type="file" wire:model="gallery" multiple accept="image/jpeg,image/png,image/webp" class="mt-1.5 w-full text-sm">
                        @error('gallery') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('gallery.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                        <div class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
                            @foreach ($editingProject?->galleryUrls() ?? [] as $index => $url)
                                <div class="group relative aspect-video overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-700">
                                    <img src="{{ $url }}" alt="Existing screenshot {{ $index + 1 }}" class="h-full w-full object-cover">
                                    <button type="button" wire:click="removeGalleryImage({{ $index }})" wire:confirm="Delete this screenshot permanently?" aria-label="Delete screenshot {{ $index + 1 }}" class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-md bg-red-600 text-xs font-bold text-white opacity-90 transition hover:bg-red-700">×</button>
                                </div>
                            @endforeach

                            @foreach ($gallery as $index => $upload)
                                <div class="group relative aspect-video overflow-hidden rounded-lg border border-teal-300 bg-white dark:border-teal-700">
                                    @if (method_exists($upload, 'isPreviewable') && $upload->isPreviewable())
                                        <img src="{{ $upload->temporaryUrl() }}" alt="New screenshot {{ $index + 1 }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="grid h-full place-items-center px-2 text-center text-[10px] text-zinc-500">{{ $upload->getClientOriginalName() }}</span>
                                    @endif
                                    <button type="button" wire:click="removeGalleryUpload({{ $index }})" aria-label="Discard screenshot {{ $index + 1 }}" class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-md bg-red-600 text-xs font-bold text-white opacity-90 transition hover:bg-red-700">×</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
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
                <tr><th class="px-5 py-3">Project</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">Screenshots</th><th class="px-5 py-3">Order</th><th class="px-5 py-3 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @forelse ($projects as $project)
                    <tr>
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                @if ($project->thumbnailUrl())
                                    <img src="{{ $project->thumbnailUrl() }}" alt="" class="h-10 w-16 shrink-0 rounded-md object-cover">
                                @endif
                                <div>
                                    <p class="font-medium text-zinc-900 dark:text-zinc-100">{{ $project->title }}</p>
                                    <a href="{{ route('projects.show', $project) }}" target="_blank" rel="noopener noreferrer" class="text-xs text-teal-700 hover:underline dark:text-teal-300">/{{ $project->slug }} ↗</a>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $project->category ?? 'Uncategorized' }}</td>
                        <td class="px-5 py-4 text-zinc-600 dark:text-zinc-300">{{ $project->galleryImageCount() }}</td>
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
                    <tr><td colspan="5" class="px-5 py-10 text-center text-zinc-500">No projects yet. Create your first case study.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
