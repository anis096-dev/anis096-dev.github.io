@extends('layouts.app')

@section('title', $project->title.' — '.$profile->full_name)
@section('description', $project->short_summary)
@section('og:type', 'article')
@section('og:title', $project->title)
@section('og:description', $project->short_summary)
@section('og:url', route('projects.show', $project))
@if ($project->thumbnailUrl())
    @section('og:image', url($project->thumbnailUrl()))
@endif
@section('canonical', route('projects.show', $project))

@section('content')
    <article>
        <header class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900/40">
            <div class="mx-auto max-w-5xl px-5 py-14 sm:px-8 lg:py-20">
                <a href="{{ route('home') }}#projects" class="inline-flex items-center gap-1.5 rounded text-sm font-medium text-zinc-500 transition hover:text-teal-700 dark:hover:text-teal-300">← All projects</a>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset',
                        $project->categoryBadgeClass(),
                    ])>{{ $project->category ?? 'Uncategorized' }}</span>
                    @if ($project->is_featured)
                        <span class="text-xs font-medium uppercase tracking-wide text-zinc-400">Featured case study</span>
                    @endif
                </div>

                <h1 class="mt-5 max-w-4xl text-4xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50 sm:text-5xl">{{ $project->title }}</h1>
                <p class="mt-5 max-w-3xl text-lg leading-8 text-zinc-600 dark:text-zinc-300">{{ $project->short_summary }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @foreach ($project->tech_stack ?? [] as $tech)
                        <span class="rounded-lg bg-zinc-100 px-3 py-1.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $tech }}</span>
                    @endforeach
                </div>

                <div class="mt-8 flex flex-wrap gap-4">
                    @if ($project->github_url)
                        <a href="{{ $project->github_url }}" target="_blank" rel="noopener noreferrer" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-800">View code ↗</a>
                    @endif
                    @if ($project->live_demo_url)
                        <a href="{{ $project->live_demo_url }}" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-zinc-300 px-5 py-2.5 text-sm font-semibold text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">Live demo ↗</a>
                    @endif
                    <a href="{{ route('home') }}#contact" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-zinc-600 transition hover:text-teal-700 dark:text-zinc-300">Discuss a similar project →</a>
                </div>

                @if ($project->thumbnailUrl())
                    <div class="mt-10 aspect-video overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-100 shadow-sm dark:border-zinc-800 dark:bg-zinc-800">
                        <img src="{{ $project->thumbnailUrl() }}" alt="{{ $project->title }} cover image" class="h-full w-full object-cover">
                    </div>
                @endif

                @include('portfolio.partials.gallery-lightbox', ['project' => $project])
            </div>
        </header>

        <div class="mx-auto grid max-w-5xl gap-12 px-5 py-14 sm:px-8 lg:grid-cols-[1fr_240px] lg:py-20">
            <div class="case-study prose-sm max-w-none">
                {!! $project->renderedCaseStudy() !!}
            </div>

            <aside class="h-fit rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">About the author</p>
                <p class="mt-3 text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $profile->full_name }}</p>
                <p class="mt-1 text-xs leading-5 text-zinc-500">{{ $profile->headline }}</p>
                <a href="mailto:{{ $profile->email }}" class="mt-4 inline-block text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">Get in touch →</a>
            </aside>
        </div>

        @if ($relatedProjects->isNotEmpty())
            <section class="border-t border-zinc-200 bg-white/70 py-14 dark:border-zinc-800 dark:bg-zinc-900/30" aria-labelledby="related-title">
                <div class="mx-auto max-w-5xl px-5 sm:px-8">
                    <h2 id="related-title" class="text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">More in {{ $project->category ?? 'Uncategorized' }}</h2>
                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        @foreach ($relatedProjects as $related)
                            <a href="{{ route('projects.show', $related) }}" class="group rounded-2xl border border-zinc-200 bg-white p-5 transition hover:border-teal-300 dark:border-zinc-800 dark:bg-zinc-900">
                                <p class="text-xs font-medium text-zinc-400">{{ $related->category ?? 'Uncategorized' }}</p>
                                <h3 class="mt-2 font-semibold text-zinc-900 transition group-hover:text-teal-700 dark:text-zinc-100">{{ $related->title }}</h3>
                                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $related->short_summary }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </article>
@endsection
