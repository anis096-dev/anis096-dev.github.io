{{-- Static, client-side replacement for the Livewire showcase on GitHub Pages. --}}
@php
    $searchableProjects = $projects->map(fn ($project): array => [
        'id' => $project->id,
        'category' => $project->category ?? 'Uncategorized',
        'search' => mb_strtolower(implode(' ', array_filter([
            $project->title,
            $project->short_summary,
            ...($project->tech_stack ?? []),
        ]))),
    ])->all();
@endphp

<div x-data="{
    category: 'All',
    search: '',
    projects: @js($searchableProjects),
    get visibleIds() {
        const term = this.search.trim().toLowerCase();

        return this.projects
            .filter((project) => this.category === 'All' || project.category === this.category)
            .filter((project) => ! term || project.search.includes(term))
            .map((project) => project.id);
    },
    clearFilters() {
        this.category = 'All';
        this.search = '';
    }
}">
    <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter projects by category">
            @foreach ($categories as $option)
                <button type="button"
                        @click="category = @js($option)"
                        :aria-pressed="category === @js($option) ? 'true' : 'false'"
                        class="rounded-lg px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                        :class="category === @js($option)
                            ? 'bg-teal-700 text-white shadow-sm'
                            : 'border border-zinc-200 bg-white text-zinc-600 hover:border-teal-400 hover:text-teal-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'">
                    {{ $option }}
                </button>
            @endforeach
        </div>

        <div class="relative w-full sm:w-72">
            <label for="project-search" class="sr-only">Search projects</label>
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-zinc-400" aria-hidden="true">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
            </span>
            <input id="project-search"
                   type="search"
                   x-model.debounce.300ms="search"
                   placeholder="Search projects or stack…"
                   class="w-full rounded-lg border border-zinc-200 bg-white py-2.5 pl-9 pr-3 text-sm text-zinc-800 placeholder-zinc-400 transition focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
        </div>
    </div>

    <div class="transition-opacity">
        <div x-show="visibleIds.length === 0"
             class="rounded-2xl border border-dashed border-zinc-300 bg-white/60 px-6 py-14 text-center dark:border-zinc-700 dark:bg-zinc-900/50">
            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">No matching projects</p>
            <p class="mt-2 text-sm text-zinc-500">Try another search term or category.</p>
            <button type="button" @click="clearFilters()" class="mt-4 rounded-lg text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">Clear filters</button>
        </div>

        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <article x-show="visibleIds.includes(@js($project->id))"
                         class="group flex flex-col rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-teal-300 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-teal-700/60">
                    @include('portfolio.partials.project-cover', ['project' => $project])

                    <div class="mt-5 flex items-center justify-between gap-3">
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
                            $project->categoryBadgeClass(),
                        ])>{{ $project->category ?? 'Uncategorized' }}</span>
                        @if ($project->is_featured)
                            <span class="text-xs font-medium text-zinc-400">Featured</span>
                        @endif
                    </div>

                    <h3 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">
                        <a href="{{ route('projects.show', $project) }}" class="rounded transition group-hover:text-teal-700 dark:group-hover:text-teal-300">{{ $project->title }}</a>
                    </h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $project->short_summary }}</p>

                    <ul class="mt-5 flex flex-wrap gap-1.5">
                        @foreach (array_slice($project->tech_stack ?? [], 0, 4) as $tech)
                            <li class="rounded bg-zinc-100 px-2 py-1 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $tech }}</li>
                        @endforeach
                        @if (count($project->tech_stack ?? []) > 4)
                            <li class="px-1 py-1 text-xs text-zinc-400">+{{ count($project->tech_stack) - 4 }}</li>
                        @endif
                    </ul>

                    <div class="mt-6 flex items-center gap-4 border-t border-zinc-100 pt-4 text-sm dark:border-zinc-800">
                        <a href="{{ route('projects.show', $project) }}" class="font-semibold text-teal-700 hover:underline dark:text-teal-300">Read case study →</a>
                        @if ($project->github_url)
                            <a href="{{ $project->github_url }}" target="_blank" rel="noopener noreferrer" class="text-zinc-500 hover:text-teal-700 dark:hover:text-teal-300">Code ↗</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</div>
