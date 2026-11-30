<a href="{{ route('projects.show', $project) }}"
   class="relative block aspect-video overflow-hidden rounded-xl bg-zinc-100 ring-1 ring-zinc-200/70 dark:bg-zinc-800 dark:ring-zinc-700"
   aria-label="Open case study: {{ $project->title }}">
    @if ($project->thumbnailUrl())
        <img src="{{ $project->thumbnailUrl() }}"
             alt="{{ $project->title }} cover image"
             loading="lazy"
             class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-105">
    @else
        <span class="grid h-full place-items-center text-xs font-medium uppercase tracking-widest text-zinc-400">No cover image</span>
    @endif

    @if ($project->galleryImageCount() > 0)
        <span class="absolute bottom-3 right-3 rounded-full bg-zinc-950/70 px-2.5 py-1 text-xs font-medium text-white shadow-sm backdrop-blur">
            {{ $project->galleryImageCount() }} {{ $project->galleryImageCount() === 1 ? 'Screenshot' : 'Screenshots' }}
        </span>
    @endif
</a>
