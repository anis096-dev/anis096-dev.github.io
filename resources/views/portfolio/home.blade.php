@extends('layouts.app')

@section('title', $profile->full_name.' — '.$profile->headline)
@section('description', $profile->bio)
@section('og:title', $profile->full_name.' — '.$profile->headline)
@section('og:description', $profile->headline.' · '.$profile->location)
@section('og:url', route('home'))

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-zinc-200/70 bg-white dark:border-zinc-800/70 dark:bg-zinc-900/40" aria-labelledby="hero-title">
        <div class="pointer-events-none absolute -right-24 -top-24 h-80 w-80 rounded-full bg-teal-200/30 blur-3xl dark:bg-teal-500/10" aria-hidden="true"></div>
        <div class="relative mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:px-8 lg:grid-cols-[1.35fr_0.65fr] lg:py-24">
            <div>
                <div class="mb-6 flex flex-wrap items-center gap-3">
                    <span @class([
                        'inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset',
                        $profile->availability_status->badgeClass(),
                    ])>
                        <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                        {{ $profile->availability_status->label() }}
                    </span>
                    <span class="text-xs font-medium uppercase tracking-widest text-zinc-500 dark:text-zinc-400">{{ $profile->location }}</span>
                </div>

                <h1 id="hero-title" class="max-w-3xl text-4xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50 sm:text-5xl lg:text-6xl">
                    Building secure software for
                    <span class="bg-gradient-to-r from-teal-600 to-emerald-500 bg-clip-text text-transparent">better health care.</span>
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-7 text-zinc-600 dark:text-zinc-300 sm:text-lg">
                    I'm <strong class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $profile->full_name }}</strong>, a {{ $profile->headline }}.
                    I turn complex workflows into reliable, measurable products with Laravel, Livewire and thoughtful data modelling.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="#projects" class="rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-zinc-900">View Projects</a>
                    <a href="#contact" class="rounded-xl border border-zinc-300 bg-white px-5 py-3 text-sm font-semibold text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">Contact Me</a>
                    @if ($resumeUrl = $profile->resumeUrl())
                        <a href="{{ $resumeUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-zinc-300 bg-white px-5 py-3 text-sm font-semibold text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">View CV</a>
                        <a href="{{ $profile->resumeDownloadUrl() }}" class="rounded-xl px-4 py-3 text-sm font-semibold text-zinc-600 transition hover:text-teal-700 dark:text-zinc-300 dark:hover:text-teal-300">Download CV</a>
                    @endif
                </div>

                @php
                    $metrics = [
                        ['value' => '4+', 'label' => 'Years Experience'],
                        ['value' => '99.9%', 'label' => 'Uptime Delivered'],
                        ['value' => '45%', 'label' => 'Latency Reduction'],
                        ['value' => '80%+', 'label' => 'Test Coverage'],
                    ];
                @endphp

                <dl class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($metrics as $metric)
                        <div class="rounded-2xl border border-zinc-200 bg-white/70 px-4 py-4 dark:border-zinc-800 dark:bg-zinc-900/70">
                            <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $metric['label'] }}</dt>
                            <dd class="mt-1 text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{{ $metric['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <aside class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900" aria-label="At a glance">
                <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Currently</p>
                <p class="mt-3 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                    Freelance Laravel full stack work across health IT, e-commerce and SaaS — from architecture and API design to tests and deployment.
                </p>

                <div class="mt-6 space-y-3 border-t border-zinc-200 pt-5 text-sm dark:border-zinc-800">
                    <div class="flex items-center gap-3">
                        <span class="w-16 shrink-0 text-xs uppercase tracking-wide text-zinc-400">Base</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-100">{{ $profile->location }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-16 shrink-0 text-xs uppercase tracking-wide text-zinc-400">Focus</span>
                        <span class="font-medium text-zinc-800 dark:text-zinc-100">TALL Stack · Health IT</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="w-16 shrink-0 text-xs uppercase tracking-wide text-zinc-400">Email</span>
                        <a href="mailto:{{ $profile->email }}" class="truncate font-medium text-teal-700 hover:underline dark:text-teal-300">{{ $profile->email }}</a>
                    </div>
                    @if ($profile->phone)
                        <div class="flex items-center gap-3">
                            <span class="w-16 shrink-0 text-xs uppercase tracking-wide text-zinc-400">Phone</span>
                            <span class="font-medium text-zinc-800 dark:text-zinc-100">{{ $profile->phone }}</span>
                        </div>
                    @endif
                </div>

                <div class="mt-6 flex gap-3 border-t border-zinc-200 pt-5 dark:border-zinc-800">
                    @if ($profile->github_url)
                        <a href="{{ $profile->github_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">GitHub ↗</a>
                    @endif
                    @if ($profile->linkedin_url)
                        <a href="{{ $profile->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">LinkedIn ↗</a>
                    @endif
                </div>
            </aside>
        </div>
    </section>

    {{-- Skills --}}
    <section id="skills" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 lg:py-20" aria-labelledby="skills-title">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Toolkit</p>
                <h2 id="skills-title" class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Skills &amp; technologies</h2>
            </div>
            <p class="max-w-md text-sm leading-6 text-zinc-500 dark:text-zinc-400">A pragmatic stack chosen for maintainability, speed and measurable delivery outcomes.</p>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            @foreach ($skills->groupBy(fn ($skill) => $skill->category ?? 'Uncategorized') as $category => $group)
                <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm transition hover:border-teal-300 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-teal-700/60">
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $category }}</h3>
                    <ul class="mt-5 flex flex-wrap gap-2">
                        @foreach ($group as $skill)
                            <li class="rounded-lg bg-zinc-100 px-2.5 py-1.5 text-xs font-medium text-zinc-700 ring-1 ring-inset ring-zinc-200/70 dark:bg-zinc-800 dark:text-zinc-200 dark:ring-zinc-700/60">
                                {{ $skill->name }}
                                @if ($skill->proficiency)
                                    <span class="text-zinc-400">· {{ $skill->proficiency }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Experience --}}
    <section id="experience" class="scroll-mt-24 border-y border-zinc-200 bg-white/70 py-16 dark:border-zinc-800 dark:bg-zinc-900/30 lg:py-20" aria-labelledby="experience-title">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Track record</p>
            <h2 id="experience-title" class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Experience</h2>

            <ol class="mt-10 space-y-8 border-l border-zinc-200 pl-6 dark:border-zinc-700 sm:pl-8">
                @foreach ($experiences as $experience)
                    <li class="relative">
                        <span class="absolute -left-[1.85rem] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-teal-600 ring-2 ring-teal-200 dark:border-zinc-900 dark:ring-teal-800" aria-hidden="true"></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-zinc-100">{{ $experience->role }}</h3>
                            <span class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $experience->periodLabel() }}</span>
                        </div>
                        <p class="mt-1 text-sm font-medium text-teal-700 dark:text-teal-300">{{ $experience->company }} @if ($experience->location) · {{ $experience->location }} @endif</p>
                        <ul class="mt-4 space-y-2 text-sm leading-6 text-zinc-600 dark:text-zinc-300">
                            @foreach ($experience->highlights as $highlight)
                                <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-teal-500" aria-hidden="true"></span><span>{{ $highlight }}</span></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Projects --}}
    <section id="projects" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 lg:py-20" aria-labelledby="projects-title">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Selected work</p>
                <h2 id="projects-title" class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Projects &amp; case studies</h2>
            </div>
            <p class="max-w-md text-sm leading-6 text-zinc-500 dark:text-zinc-400">Filter by domain or search the stack. Open a case study for architecture and impact details.</p>
        </div>

        @if ($isStaticExport)
            @include('portfolio.partials.static-projects', ['projects' => $allProjects, 'categories' => $projectCategories])
        @else
            <livewire:projects-showcase />
        @endif
    </section>

    {{-- Education --}}
    <section id="education" class="scroll-mt-24 border-y border-zinc-200 bg-white/70 py-16 dark:border-zinc-800 dark:bg-zinc-900/30 lg:py-20" aria-labelledby="education-title">
        <div class="mx-auto max-w-6xl px-5 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Learning</p>
            <h2 id="education-title" class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Education &amp; certifications</h2>

            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($educations as $education)
                    <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                        <span class="inline-flex rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-500/10 dark:text-teal-300">{{ $education->type->label() }}</span>
                        <h3 class="mt-4 text-base font-semibold leading-snug text-zinc-900 dark:text-zinc-100">{{ $education->degree }}</h3>
                        <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">{{ $education->institution }}</p>
                        <p class="mt-1 text-xs font-medium text-zinc-400">{{ $education->period_label }}</p>
                        @if ($education->details)
                            <p class="mt-4 border-t border-zinc-200 pt-4 text-sm leading-6 text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">{{ $education->details }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Contact --}}
    <section id="contact" class="mx-auto max-w-6xl scroll-mt-24 px-5 py-16 sm:px-8 lg:py-20" aria-labelledby="contact-title">
        <div class="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Let's talk</p>
                <h2 id="contact-title" class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Have a project in mind?</h2>
                <p class="mt-4 text-sm leading-7 text-zinc-600 dark:text-zinc-300">
                    I'm especially interested in health IT platforms, API-driven products and teams that value clean architecture and strong test coverage.
                </p>
                <dl class="mt-8 space-y-4 text-sm">
                    <div><dt class="text-xs uppercase tracking-wide text-zinc-400">Email</dt><dd class="mt-1"><a class="font-medium text-teal-700 hover:underline dark:text-teal-300" href="mailto:{{ $profile->email }}">{{ $profile->email }}</a></dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-zinc-400">Phone</dt><dd class="mt-1 font-medium text-zinc-800 dark:text-zinc-100">{{ $profile->phone }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-zinc-400">Location</dt><dd class="mt-1 font-medium text-zinc-800 dark:text-zinc-100">{{ $profile->location }}</dd></div>
                </dl>
            </div>

            @if ($isStaticExport)
                @include('portfolio.partials.static-contact')
            @else
                <livewire:contact-form />
            @endif
        </div>
    </section>
@endsection
