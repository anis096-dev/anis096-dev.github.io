<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Recruiter Demo Sandbox — Portfolio CMS</title>
    <script>
        (() => {
            const stored = localStorage.getItem('portfolio-theme');
            document.documentElement.classList.toggle('dark', stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-zinc-100 font-sans text-zinc-800 antialiased dark:bg-zinc-950 dark:text-zinc-200">
<div x-data="demoAdminSandbox(@js($snapshot), @js($demoConfig))" class="min-h-screen">
    {{-- Sticky, always-visible demo banner with the strict 10-minute countdown. --}}
    <div class="sticky top-0 z-50 border-b border-amber-300 bg-amber-50/95 backdrop-blur dark:border-amber-700/60 dark:bg-amber-950/90">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-3 sm:px-8">
            <div class="flex items-center gap-3">
                <span class="rounded-full bg-amber-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">DEMO SANDBOX MODE</span>
                <span class="hidden text-xs text-amber-900 dark:text-amber-200 sm:inline">All changes stay in this browser</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="text-xs font-medium text-amber-900 dark:text-amber-200">Time remaining</span>
                <span role="timer" aria-live="polite" aria-label="Demo session time remaining" x-text="countdown" class="font-mono text-lg font-semibold tabular-nums text-amber-950 dark:text-amber-100">10:00</span>
                <button type="button" @click="resetData()" class="rounded-lg border border-amber-500 bg-white px-3 py-1.5 text-xs font-semibold text-amber-900 transition hover:bg-amber-100 dark:bg-amber-950 dark:text-amber-100 dark:hover:bg-amber-900">Reset Data</button>
                @if ($demoConfig['isStatic'])
                    <button type="button" @click="logout()" class="rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-800">Logout</button>
                @else
                    <form method="POST" action="{{ route('logout') }}" onsubmit="window.demoAdminStorage.clearAll()">
                        @csrf
                        <button type="submit" class="rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-800">Logout</button>
                    </form>
                @endif
            </div>
        </div>
        <p x-show="notice" x-text="notice" x-cloak class="mx-auto max-w-7xl px-5 pb-2 text-xs font-medium text-amber-900 dark:text-amber-200 sm:px-8"></p>
    </div>

    <header class="mx-auto max-w-7xl px-5 pt-8 sm:px-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Portfolio CMS</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Recruiter admin sandbox</h1>
        <p class="mt-2 max-w-2xl text-sm text-zinc-600 dark:text-zinc-400">Create, edit, reorder and delete content just like the real CMS. This is an isolated copy stored only in your browser.</p>

        <nav aria-label="Demo sections" class="mt-6 flex flex-wrap gap-2">
            <template x-for="tab in tabs" :key="tab.key">
                <button type="button" @click="activeTab = tab.key"
                        :aria-current="activeTab === tab.key ? 'page' : null"
                        :class="activeTab === tab.key
                            ? 'rounded-lg bg-teal-700 px-3.5 py-2 text-sm font-semibold text-white'
                            : 'rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-sm font-medium text-zinc-600 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'"
                        x-text="tab.label"></button>
            </template>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-5 py-8 sm:px-8">
        {{-- Overview --}}
        <section x-show="activeTab === 'overview'" x-cloak class="space-y-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="stat in stats" :key="stat.label">
                    <div class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500" x-text="stat.label"></p>
                        <p class="mt-2 text-3xl font-semibold text-zinc-900 dark:text-zinc-50" x-text="stat.value"></p>
                        <button type="button" @click="activeTab = stat.tab" class="mt-3 text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Open section →</button>
                    </div>
                </template>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-teal-50/60 p-5 text-sm text-teal-950 dark:border-teal-800/60 dark:bg-teal-500/5 dark:text-teal-100">
                <p class="font-semibold">How this demo works</p>
                <p class="mt-2">The seeded content is embedded in this page. Your edits live in <code class="rounded bg-white/70 px-1 dark:bg-zinc-900">localStorage</code> until you reset them or the 10-minute timer expires.</p>
            </div>
        </section>

        {{-- Projects --}}
        <section x-show="activeTab === 'projects'" x-cloak class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">Projects &amp; case studies</h2>
                    <p class="mt-1 text-sm text-zinc-500">Uploaded images are previewed instantly with FileReader and kept in this browser.</p>
                </div>
                <button type="button" @click="openForm('projects')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">New project</button>
            </div>

            <div x-show="editing.type === 'projects'" x-cloak class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="editing.id ? 'Edit project' : 'Create project'"></h3>
                <form @submit.prevent="save('projects')" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Title</span>
                        <input type="text" x-model="form.title" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Slug</span>
                        <input type="text" x-model="form.slug" placeholder="generated-from-title" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Category</span>
                        <input type="text" list="demo-project-categories" x-model="form.category" placeholder="Choose or type a new category" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <datalist id="demo-project-categories">
                            <template x-for="category in projectCategories" :key="category"><option :value="category"></option></template>
                        </datalist>
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Sort order</span>
                        <input type="number" x-model.number="form.sortOrder" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <label class="space-y-1.5 sm:col-span-2">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Short summary</span>
                        <textarea rows="2" x-model="form.short_summary" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                    </label>
                    <label class="space-y-1.5 sm:col-span-2">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Case study (Markdown)</span>
                        <textarea rows="4" x-model="form.case_study_markdown" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea>
                    </label>
                    <label class="space-y-1.5 sm:col-span-2">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Tech stack (comma separated)</span>
                        <input type="text" x-model="form.techStack" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <div class="space-y-2 sm:col-span-2">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Cover image</span>
                        <input type="file" accept="image/*" @change="onThumbnail($event)" class="block w-full text-xs text-zinc-600 dark:text-zinc-400">
                        <div class="flex items-center gap-3">
                            <img x-show="form.thumbnail" :src="form.thumbnail" alt="Cover preview" x-cloak class="h-16 w-28 rounded-lg object-cover">
                            <button type="button" x-show="form.thumbnail" @click="form.thumbnail = ''" class="text-xs font-medium text-red-600 hover:underline dark:text-red-400">Remove cover</button>
                        </div>
                    </div>
                    <div class="space-y-2 sm:col-span-2">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Gallery screenshots</span>
                        <input type="file" accept="image/*" multiple @change="onGallery($event)" class="block w-full text-xs text-zinc-600 dark:text-zinc-400">
                        <div class="flex flex-wrap gap-3">
                            <template x-for="(image, index) in form.gallery" :key="index">
                                <div class="relative">
                                    <img :src="image" alt="Gallery preview" class="h-16 w-24 rounded-lg object-cover">
                                    <button type="button" @click="form.gallery.splice(index, 1)" class="absolute -right-1 -top-1 rounded-full bg-red-600 px-1.5 text-xs font-bold text-white" aria-label="Remove gallery image">×</button>
                                </div>
                            </template>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300 sm:col-span-2">
                        <input type="checkbox" x-model="form.is_featured" class="rounded border-zinc-300 text-teal-700"> Featured project
                    </label>
                    <div class="flex gap-3 sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save project</button>
                        <button type="button" @click="closeForm()" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-600 hover:border-teal-500 dark:border-zinc-700 dark:text-zinc-300">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="space-y-3">
                <template x-for="(project, index) in data.projects" :key="project.id">
                    <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <img x-show="project.thumbnail" :src="project.thumbnail" alt="" x-cloak class="h-14 w-20 rounded-lg object-cover">
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="project.title"></h3>
                            <p class="truncate text-xs text-zinc-500"><span x-text="project.slug"></span> · <span x-text="project.category"></span></p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="move('projects', index, -1)" :disabled="index === 0" aria-label="Move project up" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↑</button>
                            <button type="button" @click="move('projects', index, 1)" :disabled="index === data.projects.length - 1" aria-label="Move project down" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↓</button>
                            <button type="button" @click="openForm('projects', project)" class="rounded-lg border border-zinc-300 px-3 py-1 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:text-zinc-200">Edit</button>
                            <button type="button" @click="remove('projects', project.id)" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:text-red-300">Delete</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Skills --}}
        <section x-show="activeTab === 'skills'" x-cloak class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">Skills</h2>
                <button type="button" @click="openForm('skills')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">New skill</button>
            </div>

            <div x-show="editing.type === 'skills'" x-cloak class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="editing.id ? 'Edit skill' : 'Create skill'"></h3>
                <form @submit.prevent="save('skills')" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Name</span>
                        <input type="text" x-model="form.name" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Category</span>
                        <input type="text" list="demo-skill-categories" x-model="form.category" placeholder="Choose or type a new category" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <datalist id="demo-skill-categories">
                            <template x-for="category in skillCategories" :key="category"><option :value="category"></option></template>
                        </datalist>
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Proficiency</span>
                        <input type="text" x-model="form.proficiency" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <label class="space-y-1.5">
                        <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Sort order</span>
                        <input type="number" x-model.number="form.sortOrder" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    </label>
                    <div class="flex gap-3 sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save skill</button>
                        <button type="button" @click="closeForm()" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="space-y-3">
                <template x-for="(skill, index) in data.skills" :key="skill.id">
                    <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="skill.name"></h3>
                            <p class="text-xs text-zinc-500"><span x-text="skill.category"></span> · <span x-text="skill.proficiency"></span></p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="move('skills', index, -1)" :disabled="index === 0" aria-label="Move skill up" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↑</button>
                            <button type="button" @click="move('skills', index, 1)" :disabled="index === data.skills.length - 1" aria-label="Move skill down" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↓</button>
                            <button type="button" @click="openForm('skills', skill)" class="rounded-lg border border-zinc-300 px-3 py-1 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:text-zinc-200">Edit</button>
                            <button type="button" @click="remove('skills', skill.id)" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:text-red-300">Delete</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Experience --}}
        <section x-show="activeTab === 'experiences'" x-cloak class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">Experience</h2>
                <button type="button" @click="openForm('experiences')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">New experience</button>
            </div>

            <div x-show="editing.type === 'experiences'" x-cloak class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="editing.id ? 'Edit experience' : 'Create experience'"></h3>
                <form @submit.prevent="save('experiences')" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Role</span><input type="text" x-model="form.role" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Company</span><input type="text" x-model="form.company" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Location</span><input type="text" x-model="form.location" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Sort order</span><input type="number" x-model.number="form.sortOrder" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Start date</span><input type="date" x-model="form.start_date" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">End date</span><input type="date" x-model="form.end_date" :disabled="form.isCurrent" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm disabled:opacity-50 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-300 sm:col-span-2"><input type="checkbox" x-model="form.isCurrent" class="rounded border-zinc-300 text-teal-700"> Current position</label>
                    <label class="space-y-1.5 sm:col-span-2"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Highlights (one per line)</span><textarea rows="4" x-model="form.highlights" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea></label>
                    <div class="flex gap-3 sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save experience</button>
                        <button type="button" @click="closeForm()" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="space-y-3">
                <template x-for="(experience, index) in data.experiences" :key="experience.id">
                    <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="experience.role"></h3>
                            <p class="text-xs text-zinc-500"><span x-text="experience.company"></span> · <span x-text="periodLabel(experience)"></span></p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="move('experiences', index, -1)" :disabled="index === 0" aria-label="Move experience up" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↑</button>
                            <button type="button" @click="move('experiences', index, 1)" :disabled="index === data.experiences.length - 1" aria-label="Move experience down" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↓</button>
                            <button type="button" @click="openForm('experiences', experience)" class="rounded-lg border border-zinc-300 px-3 py-1 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:text-zinc-200">Edit</button>
                            <button type="button" @click="remove('experiences', experience.id)" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:text-red-300">Delete</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Education --}}
        <section x-show="activeTab === 'educations'" x-cloak class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">Education</h2>
                <button type="button" @click="openForm('educations')" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-teal-800">New education</button>
            </div>

            <div x-show="editing.type === 'educations'" x-cloak class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="editing.id ? 'Edit education' : 'Create education'"></h3>
                <form @submit.prevent="save('educations')" class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="space-y-1.5 sm:col-span-2"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Degree or certification</span><input type="text" x-model="form.degree" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Institution</span><input type="text" x-model="form.institution" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Period</span><input type="text" x-model="form.period_label" placeholder="Sep 2019 – Dec 2021" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Type</span><select x-model="form.type" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"><template x-for="type in config.educationTypes" :key="type"><option :value="type" x-text="type"></option></template></select></label>
                    <label class="space-y-1.5"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Sort order</span><input type="number" x-model.number="form.sortOrder" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></label>
                    <label class="space-y-1.5 sm:col-span-2"><span class="block text-xs font-medium text-zinc-700 dark:text-zinc-200">Details</span><textarea rows="3" x-model="form.details" class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"></textarea></label>
                    <div class="flex gap-3 sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save education</button>
                        <button type="button" @click="closeForm()" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="space-y-3">
                <template x-for="(education, index) in data.educations" :key="education.id">
                    <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="education.degree"></h3>
                            <p class="text-xs text-zinc-500"><span x-text="education.institution"></span> · <span x-text="education.period_label"></span> · <span x-text="education.type"></span></p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="move('educations', index, -1)" :disabled="index === 0" aria-label="Move education up" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↑</button>
                            <button type="button" @click="move('educations', index, 1)" :disabled="index === data.educations.length - 1" aria-label="Move education down" class="rounded-lg border border-zinc-300 px-2 py-1 text-xs disabled:opacity-40 dark:border-zinc-700">↓</button>
                            <button type="button" @click="openForm('educations', education)" class="rounded-lg border border-zinc-300 px-3 py-1 text-xs font-medium text-zinc-700 dark:border-zinc-700 dark:text-zinc-200">Edit</button>
                            <button type="button" @click="remove('educations', education.id)" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:text-red-300">Delete</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        {{-- Messages --}}
        <section x-show="activeTab === 'messages'" x-cloak class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">Messages</h2>
                    <p class="mt-1 text-sm text-zinc-500"><span x-text="unreadMessages"></span> unread in this sandbox</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <template x-for="filter in ['all', 'unread', 'read']" :key="filter">
                        <button type="button" @click="messageFilter = filter"
                                :class="messageFilter === filter ? 'bg-teal-700 text-white' : 'border border-zinc-300 bg-white text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300'"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold capitalize" x-text="filter"></button>
                    </template>
                    <button type="button" @click="markAllRead()" class="rounded-lg border border-teal-600 px-3 py-1.5 text-xs font-semibold text-teal-700 dark:text-teal-300">Mark all as read</button>
                </div>
            </div>

            <input type="search" x-model="messageSearch" placeholder="Search messages" class="w-full max-w-sm rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">

            <div class="space-y-3">
                <template x-for="message in visibleMessages" :key="message.id">
                    <article class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-50" x-text="message.subject"></h3>
                                    <span x-show="! message.is_read" class="rounded-full bg-teal-100 px-2 py-0.5 text-[10px] font-bold uppercase text-teal-800 dark:bg-teal-500/20 dark:text-teal-200">Unread</span>
                                </div>
                                <p class="mt-1 text-xs text-zinc-500"><span x-text="message.name"></span> · <span x-text="message.email"></span></p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" x-show="! message.is_read" @click="markRead(message.id)" class="rounded-lg border border-teal-600 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300">Mark as read</button>
                                <button type="button" @click="remove('messages', message.id)" class="rounded-lg border border-red-300 px-3 py-1 text-xs font-medium text-red-700 dark:border-red-800 dark:text-red-300">Delete</button>
                            </div>
                        </div>
                        <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300" x-text="message.message"></p>
                    </article>
                </template>
                <p x-show="visibleMessages.length === 0" x-cloak class="rounded-2xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">No messages match this view.</p>
            </div>
        </section>
    </main>
</div>
</body>
</html>
