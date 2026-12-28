<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="max-w-2xl text-sm text-zinc-500">
            Paste a job post to see how well your portfolio matches it (computed locally — no API tokens used),
            then generate a tailored ATS CV and cover letter when you are ready.
        </p>
        <button type="button" wire:click="create" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">
            + New application
        </button>
    </div>

    {{-- Feedback banners --}}
    @if ($successMessage)
        <div role="status" aria-live="polite" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200">
            {{ $successMessage }}
        </div>
    @endif

    @if ($errorMessage)
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:border-red-800 dark:bg-red-500/10 dark:text-red-200">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="space-y-6 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-base font-semibold">{{ $editingId ? 'Edit application' : 'New application' }}</h2>
                <span class="text-xs text-zinc-400">{{ $editingId ? 'ID #'.$editingId : 'Unsaved' }}</span>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="ja-company" class="block text-sm font-medium">Company name</label>
                    <input id="ja-company" type="text" wire:model="companyName" placeholder="Acme Health Tech"
                           class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('companyName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ja-title" class="block text-sm font-medium">Job title</label>
                    <input id="ja-title" type="text" wire:model="jobTitle" placeholder="Senior Laravel Developer"
                           class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @error('jobTitle') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-[1.6fr_0.9fr]">
                {{-- Job description --}}
                <div>
                    <label for="ja-description" class="block text-sm font-medium">Job description</label>
                    <textarea id="ja-description" rows="12" wire:model.live.debounce.350ms="jobDescription"
                              placeholder="Paste the full job description here. The match score updates instantly as you type."
                              class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm leading-6 dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                    @error('jobDescription') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Instant local match widget --}}
                <div
                    x-data="{
                        score: $wire.entangle('matchResult.score'),
                        matched: $wire.entangle('matchResult.matched_skills'),
                        missing: $wire.entangle('matchResult.missing_skills'),
                        hasData: $wire.entangle('matchResult.has_data'),
                        get ringColor() {
                            if (this.score >= 75) return '#059669';
                            if (this.score >= 50) return '#d97706';
                            return '#dc2626';
                        },
                        get ringLabel() {
                            if (this.score >= 75) return 'Strong match';
                            if (this.score >= 50) return 'Partial match';
                            return 'Low match';
                        },
                        get circumference() { return 2 * Math.PI * 42; },
                        get dashOffset() { return this.circumference * (1 - (this.score || 0) / 100); }
                    }"
                    class="rounded-2xl border border-zinc-200 bg-zinc-50 p-5 dark:border-zinc-800 dark:bg-zinc-950/60"
                >
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">Instant local match score</h3>
                    <p class="mt-0.5 text-xs text-zinc-500">Zero API tokens — matched against your Skills, Projects &amp; Experiences.</p>

                    <div class="mt-4 flex items-center gap-5">
                        <div class="relative h-28 w-28 shrink-0">
                            <svg viewBox="0 0 100 100" class="h-28 w-28 -rotate-90" role="img" :aria-label="'Match score ' + score + '%'">
                                <circle cx="50" cy="50" r="42" fill="none" stroke="currentColor" class="text-zinc-200 dark:text-zinc-800" stroke-width="10" />
                                <circle cx="50" cy="50" r="42" fill="none" :stroke="ringColor" stroke-width="10" stroke-linecap="round"
                                        :stroke-dasharray="circumference" :stroke-dashoffset="dashOffset"
                                        class="transition-all duration-500 ease-out" />
                            </svg>
                            <div class="absolute inset-0 grid place-items-center">
                                <div class="text-center">
                                    <span class="text-2xl font-bold tabular-nums" :style="'color: ' + ringColor" x-text="score + '%'"></span>
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-zinc-500" x-text="ringLabel"></p>
                                </div>
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-2 text-xs">
                            <div>
                                <p class="font-semibold text-emerald-700 dark:text-emerald-300">Matched skills (<span x-text="matched.length"></span>)</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <template x-for="skill in matched" :key="skill">
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300" x-text="skill"></span>
                                    </template>
                                    <span x-show="matched.length === 0" class="text-zinc-400">None yet</span>
                                </div>
                            </div>
                            <div>
                                <p class="font-semibold text-amber-700 dark:text-amber-300">Missing keywords (<span x-text="missing.length"></span>)</p>
                                <div class="mt-1 flex max-h-24 flex-wrap gap-1 overflow-y-auto">
                                    <template x-for="keyword in missing.slice(0, 15)" :key="keyword">
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300" x-text="keyword"></span>
                                    </template>
                                    <span x-show="missing.length === 0" class="text-zinc-400">None — great coverage!</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p x-show="!hasData" class="mt-3 text-xs text-amber-600">Add skills, projects or experiences first to get a meaningful match score.</p>

                    <div class="mt-4">
                        <button type="button" wire:click="generate" wire:loading.attr="disabled" wire:target="generate"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-70">
                            <svg wire:loading wire:target="generate" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
                                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            <span wire:loading.remove wire:target="generate">✦ Generate Tailored CV &amp; Cover Letter</span>
                            <span wire:loading wire:target="generate">Generating…</span>
                        </button>
                        <p class="mt-2 text-center text-[11px] text-zinc-500">Uses your configured AI provider. Requires a valid job description.</p>
                    </div>
                </div>
            </div>

            {{-- Optional education + certifications (persisted inside generated_cv_data) --}}
            <div class="grid gap-6 md:grid-cols-2">
                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-medium">Education <span class="font-normal text-zinc-400">(optional)</span></h3>
                            <p class="text-xs text-zinc-500">Pre-filled from your portfolio records; edit or add entries for this CV.</p>
                        </div>
                        <button type="button" wire:click="addEducation" class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold dark:border-zinc-700">+ Add</button>
                    </div>

                    <div class="mt-3 space-y-3">
                        @forelse ($education as $index => $entry)
                            <div wire:key="edu-{{ $index }}" class="space-y-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                                <div class="flex items-start gap-2">
                                    <input type="text" wire:model="education.{{ $index }}.degree" placeholder="Degree" aria-label="Degree"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <button type="button" wire:click="removeEducation({{ $index }})" aria-label="Remove education entry"
                                            class="shrink-0 rounded-lg border border-red-200 px-2 py-1.5 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                </div>
                                <input type="text" wire:model="education.{{ $index }}.institution" placeholder="Institution" aria-label="Institution"
                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                <div class="grid gap-2 sm:grid-cols-3">
                                    <input type="text" wire:model="education.{{ $index }}.location" placeholder="Location" aria-label="Location"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <input type="text" wire:model="education.{{ $index }}.start_date" placeholder="Start date" aria-label="Start date"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <input type="text" wire:model="education.{{ $index }}.end_date" placeholder="End date" aria-label="End date"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                </div>
                                <input type="text" wire:model="education.{{ $index }}.details" placeholder="Details (optional)" aria-label="Details"
                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                        @empty
                            <p class="text-xs text-zinc-400">No education entries yet. Click + Add to include one.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-medium">Certifications <span class="font-normal text-zinc-400">(optional)</span></h3>
                            <p class="text-xs text-zinc-500">Pre-filled from your portfolio records; edit or add entries for this CV.</p>
                        </div>
                        <button type="button" wire:click="addCertification" class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold dark:border-zinc-700">+ Add</button>
                    </div>

                    <div class="mt-3 space-y-3">
                        @forelse ($certifications as $index => $entry)
                            <div wire:key="cert-{{ $index }}" class="space-y-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-800">
                                <div class="flex items-start gap-2">
                                    <input type="text" wire:model="certifications.{{ $index }}.name" placeholder="Certificate name" aria-label="Certificate name"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <button type="button" wire:click="removeCertification({{ $index }})" aria-label="Remove certification entry"
                                            class="shrink-0 rounded-lg border border-red-200 px-2 py-1.5 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                </div>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <input type="text" wire:model="certifications.{{ $index }}.issuer" placeholder="Issuer" aria-label="Issuer"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <input type="text" wire:model="certifications.{{ $index }}.date" placeholder="Date" aria-label="Date"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                </div>
                                <input type="text" wire:model="certifications.{{ $index }}.credential_id" placeholder="Credential ID or URL (optional)" aria-label="Credential ID or URL"
                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            </div>
                        @empty
                            <p class="text-xs text-zinc-400">No certifications yet. Click + Add to include one.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Template switcher --}}
            <div>
                <h3 class="text-sm font-medium">ATS CV template</h3>
                <div class="mt-2 grid gap-3 sm:grid-cols-3">
                    @foreach ($templates as $value => $label)
                        <label @class([
                            'flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-sm transition',
                            'border-teal-600 bg-teal-50 font-semibold text-teal-800 ring-1 ring-teal-600 dark:bg-teal-500/10 dark:text-teal-200' => $selectedTemplate === $value,
                            'border-zinc-200 hover:border-teal-400 dark:border-zinc-700' => $selectedTemplate !== $value,
                        ])>
                            <input type="radio" wire:model.live="selectedTemplate" value="{{ $value }}" class="h-4 w-4 accent-teal-600">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Edit & Preview panel + cover letter --}}
            <div class="grid gap-6 xl:grid-cols-2" x-data="{ fullscreen: @entangle('showPreviewModal') }">
                {{-- Preview / Customize CV toggle + live A4 preview --}}
                <div>
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-100 p-0.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                <button type="button" wire:click="$set('editorTab', 'preview')"
                                        @class([
                                            'rounded-md px-3 py-1.5 font-semibold transition',
                                            'bg-white text-teal-700 shadow-sm dark:bg-zinc-800 dark:text-teal-300' => $editorTab === 'preview',
                                            'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' => $editorTab !== 'preview',
                                        ])>
                                    Preview
                                </button>
                                <button type="button" wire:click="$set('editorTab', 'customize')"
                                        @class([
                                            'rounded-md px-3 py-1.5 font-semibold transition',
                                            'bg-white text-teal-700 shadow-sm dark:bg-zinc-800 dark:text-teal-300' => $editorTab === 'customize',
                                            'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' => $editorTab !== 'customize',
                                        ])>
                                    Customize CV
                                </button>
                            </div>
                            <span class="text-[11px] text-zinc-500">Editing is free — zero AI calls. Save &amp; refresh to sync the PDF.</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($previewUrl && $hasGenerated)
                                <button type="button" wire:click="openPreviewModal"
                                        class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">
                                    Expand Preview
                                </button>
                                <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Open in new tab ↗</a>
                            @endif
                        </div>
                    </div>

                    {{-- Preview tab: live A4 preview iframe --}}
                    @if ($editorTab === 'preview')
                        <div class="mt-2 overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 dark:border-zinc-800 dark:bg-zinc-950">
                            @if ($previewUrl && $hasGenerated)
                                <iframe
                                    src="{{ $previewUrl }}"
                                    wire:key="cv-preview-{{ $selectedTemplate }}-{{ $editingId }}-{{ $previewVersion }}"
                                    title="CV preview"
                                    class="h-[560px] w-full bg-white"
                                    loading="lazy"
                                ></iframe>
                            @else
                                <div class="flex h-[560px] flex-col items-center justify-center gap-2 p-8 text-center text-sm text-zinc-500">
                                    <span class="text-3xl">📄</span>
                                    <p>Generate a tailored CV to preview it here.</p>
                                    <p class="text-xs text-zinc-400">Choose a template above; the preview updates with your selection.</p>
                                </div>
                            @endif
                        </div>
                        @if ($previewUrl && $hasGenerated)
                            <p class="mt-2 text-[11px] text-zinc-500">
                                The preview updates instantly when you switch templates. Use <strong>Customize CV</strong> to edit content and layout, then <strong>Save &amp; Refresh Preview</strong>.
                            </p>
                        @endif
                    @else
                        {{-- Customize CV tab: Edit & Preview panel --}}
                        <div class="mt-2 space-y-5 rounded-xl border border-zinc-200 bg-zinc-50/60 p-4 dark:border-zinc-800 dark:bg-zinc-950/50">
                            @if (! $hasGenerated)
                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                                    Generate or save a CV first, then come back here to edit it.
                                </p>
                            @endif

                            {{-- Headline + summary --}}
                            <div class="space-y-3">
                                <div>
                                    <label for="cv-headline" class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Headline</label>
                                    <input id="cv-headline" type="text" wire:model="cvHeadline" placeholder="Senior Laravel Developer | …"
                                           class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    @error('cvHeadline') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="cv-summary" class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Professional Summary</label>
                                    <textarea id="cv-summary" rows="4" wire:model="cvSummary"
                                              class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                                    @error('cvSummary') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Core skills --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Core Skills</label>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @forelse ($cvSkills as $index => $skill)
                                        <span wire:key="skill-{{ $index }}" class="inline-flex items-center gap-1 rounded-full bg-white px-2 py-0.5 text-xs font-medium text-zinc-700 ring-1 ring-zinc-300 dark:bg-zinc-900 dark:text-zinc-200 dark:ring-zinc-700">
                                            {{ $skill }}
                                            <button type="button" wire:click="removeSkill({{ $index }})" aria-label="Remove skill {{ $skill }}" class="-mr-0.5 text-zinc-400 hover:text-red-600">✕</button>
                                        </span>
                                    @empty
                                        <span class="text-xs text-zinc-400">No skills yet.</span>
                                    @endforelse
                                </div>
                                <div class="mt-2 flex gap-2">
                                    <input type="text" wire:model="newSkill" wire:keydown.enter.prevent="addSkill" placeholder="Add a skill…" aria-label="New skill"
                                           class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                    <button type="button" wire:click="addSkill" class="shrink-0 rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold dark:border-zinc-700">+ Add</button>
                                </div>
                            </div>

                            {{-- Professional Experience --}}
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Professional Experience</label>
                                    <button type="button" wire:click="addExperience" class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold dark:border-zinc-700">+ Add entry</button>
                                </div>
                                <div class="mt-2 space-y-3">
                                    @forelse ($cvExperiences as $index => $entry)
                                        <div wire:key="exp-{{ $index }}" @class(['space-y-2 rounded-lg border p-3', 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' => $entry['visible'] ?? true, 'border-dashed border-zinc-300 bg-zinc-100/60 opacity-60 dark:border-zinc-700 dark:bg-zinc-900/40' => ! ($entry['visible'] ?? true)])>
                                            <div class="flex items-start justify-between gap-2">
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                                                    <input type="checkbox" wire:model="cvExperiences.{{ $index }}.visible" class="h-4 w-4 accent-teal-600">
                                                    Show
                                                </label>
                                                <button type="button" wire:click="removeExperience({{ $index }})" aria-label="Remove experience entry"
                                                        class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                            </div>
                                            <div class="grid gap-2 sm:grid-cols-2">
                                                <input type="text" wire:model="cvExperiences.{{ $index }}.role" placeholder="Role title" aria-label="Role title"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="cvExperiences.{{ $index }}.period" placeholder="Period" aria-label="Period"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="cvExperiences.{{ $index }}.company" placeholder="Company" aria-label="Company"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="cvExperiences.{{ $index }}.location" placeholder="Location" aria-label="Location"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            </div>
                                            <textarea rows="4" wire:model="cvExperiences.{{ $index }}.bullets"
                                                      placeholder="One bullet per line" aria-label="Bullets (one per line)"
                                                      class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm leading-6 dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                                            <div class="flex items-center justify-between text-[11px] text-zinc-500">
                                                <span>One bullet per line.</span>
                                                <button type="button" wire:click="addExperienceBullet({{ $index }})" class="font-semibold text-teal-700 hover:underline dark:text-teal-300">+ Add bullet</button>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-zinc-400">No experience entries yet.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Relevant Projects --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Relevant Projects</label>
                                <div class="mt-2 space-y-3">
                                    @forelse ($cvProjects as $index => $entry)
                                        <div wire:key="proj-{{ $index }}" @class(['space-y-2 rounded-lg border p-3', 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' => $entry['visible'] ?? true, 'border-dashed border-zinc-300 bg-zinc-100/60 opacity-60 dark:border-zinc-700 dark:bg-zinc-900/40' => ! ($entry['visible'] ?? true)])>
                                            <div class="flex items-start justify-between gap-2">
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                                                    <input type="checkbox" wire:model="cvProjects.{{ $index }}.visible" class="h-4 w-4 accent-teal-600">
                                                    Show
                                                </label>
                                                <button type="button" wire:click="removeProject({{ $index }})" aria-label="Remove project entry"
                                                        class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                            </div>
                                            <input type="text" wire:model="cvProjects.{{ $index }}.title" placeholder="Project title" aria-label="Project title"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            <textarea rows="2" wire:model="cvProjects.{{ $index }}.summary" placeholder="Project description" aria-label="Project description"
                                                      class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                                            <input type="text" wire:model="cvProjects.{{ $index }}.tech_stack" placeholder="Tech list (comma separated)" aria-label="Tech list"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            <div class="grid gap-2 sm:grid-cols-2">
                                                <input type="url" wire:model="cvProjects.{{ $index }}.live_demo_url" placeholder="Live demo URL (optional)" aria-label="Live demo URL"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="url" wire:model="cvProjects.{{ $index }}.github_url" placeholder="GitHub repo URL (optional)" aria-label="GitHub repo URL"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-zinc-400">No projects yet.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Education --}}
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Education</label>
                                    <button type="button" wire:click="addEducation" class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold dark:border-zinc-700">+ Add</button>
                                </div>
                                <div class="mt-2 space-y-2">
                                    @forelse ($education as $index => $entry)
                                        <div wire:key="edu-{{ $index }}" @class(['space-y-2 rounded-lg border p-3', 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' => $entry['visible'] ?? true, 'border-dashed border-zinc-300 bg-zinc-100/60 opacity-60 dark:border-zinc-700 dark:bg-zinc-900/40' => ! ($entry['visible'] ?? true)])>
                                            <div class="flex items-start justify-between gap-2">
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                                                    <input type="checkbox" wire:model="education.{{ $index }}.visible" class="h-4 w-4 accent-teal-600">
                                                    Show
                                                </label>
                                                <button type="button" wire:click="removeEducation({{ $index }})" aria-label="Remove education entry"
                                                        class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                            </div>
                                            <input type="text" wire:model="education.{{ $index }}.degree" placeholder="Degree" aria-label="Degree"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            <input type="text" wire:model="education.{{ $index }}.institution" placeholder="Institution" aria-label="Institution"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            <div class="grid gap-2 sm:grid-cols-3">
                                                <input type="text" wire:model="education.{{ $index }}.location" placeholder="Location" aria-label="Location"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="education.{{ $index }}.start_date" placeholder="Start date" aria-label="Start date"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="education.{{ $index }}.end_date" placeholder="End date" aria-label="End date"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            </div>
                                            <input type="text" wire:model="education.{{ $index }}.details" placeholder="Details (optional)" aria-label="Details"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        </div>
                                    @empty
                                        <p class="text-xs text-zinc-400">No education entries yet.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Certifications --}}
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-zinc-500">Certifications</label>
                                    <button type="button" wire:click="addCertification" class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold dark:border-zinc-700">+ Add</button>
                                </div>
                                <div class="mt-2 space-y-2">
                                    @forelse ($certifications as $index => $entry)
                                        <div wire:key="cert-{{ $index }}" @class(['space-y-2 rounded-lg border p-3', 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' => $entry['visible'] ?? true, 'border-dashed border-zinc-300 bg-zinc-100/60 opacity-60 dark:border-zinc-700 dark:bg-zinc-900/40' => ! ($entry['visible'] ?? true)])>
                                            <div class="flex items-start justify-between gap-2">
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-600 dark:text-zinc-300">
                                                    <input type="checkbox" wire:model="certifications.{{ $index }}.visible" class="h-4 w-4 accent-teal-600">
                                                    Show
                                                </label>
                                                <button type="button" wire:click="removeCertification({{ $index }})" aria-label="Remove certification entry"
                                                        class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-600 dark:border-red-900">✕</button>
                                            </div>
                                            <input type="text" wire:model="certifications.{{ $index }}.name" placeholder="Certificate name" aria-label="Certificate name"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            <div class="grid gap-2 sm:grid-cols-2">
                                                <input type="text" wire:model="certifications.{{ $index }}.issuer" placeholder="Issuer" aria-label="Issuer"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                                <input type="text" wire:model="certifications.{{ $index }}.date" placeholder="Date" aria-label="Date"
                                                       class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                            </div>
                                            <input type="text" wire:model="certifications.{{ $index }}.credential_id" placeholder="Credential ID or URL (optional)" aria-label="Credential ID or URL"
                                                   class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        </div>
                                    @empty
                                        <p class="text-xs text-zinc-400">No certifications yet.</p>
                                    @endforelse
                                </div>
                            </div>

                            {{-- Minimal ATS-safe layout options --}}
                            <div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Layout options</h4>

                                <div class="mt-3">
                                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Sections</p>
                                    <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-2">
                                        @foreach ($sectionToggles as $key => $label)
                                            <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                                                <input type="checkbox" wire:model.live="style.section_{{ $key }}" class="h-4 w-4 accent-teal-600">
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="mt-1 text-[11px] text-zinc-500">Hide optional sections to fit the CV onto one page.</p>
                                </div>

                                <div class="mt-3">
                                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Font density</p>
                                    <div class="mt-1.5 inline-flex rounded-lg border border-zinc-200 bg-zinc-100 p-0.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                        @foreach ($densities as $value => $label)
                                            <button type="button" wire:click="setStyleDensity('{{ $value }}')"
                                                    @class([
                                                        'rounded-md px-3 py-1.5 font-semibold transition',
                                                        'bg-white text-teal-700 shadow-sm dark:bg-zinc-800 dark:text-teal-300' => ($style['density'] ?? 'normal') === $value,
                                                        'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' => ($style['density'] ?? 'normal') !== $value,
                                                    ])>
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Accent color</p>
                                    <div class="mt-1.5 flex flex-wrap gap-2">
                                        @foreach ($accents as $key => $accent)
                                            <button type="button" wire:click="setStyleAccent('{{ $key }}')"
                                                    title="{{ $accent['label'] }}" aria-label="Accent color {{ $accent['label'] }}"
                                                    @class([
                                                        'flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition',
                                                        'border-teal-600 ring-1 ring-teal-600' => ($style['accent'] ?? 'classic') === $key,
                                                        'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' => ($style['accent'] ?? 'classic') !== $key,
                                                    ])>
                                                <span class="inline-block h-3.5 w-3.5 rounded-full" style="background-color: {{ $accent['accent'] }}"></span>
                                                <span>{{ $accent['label'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Save & refresh preview (zero AI calls) --}}
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" wire:click="saveAndRefreshPreview" wire:loading.attr="disabled" wire:target="saveAndRefreshPreview"
                                        class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-70">
                                    <span wire:loading.remove wire:target="saveAndRefreshPreview">Save &amp; Refresh Preview</span>
                                    <span wire:loading wire:target="saveAndRefreshPreview">Saving…</span>
                                </button>
                                @if ($previewUrl && $hasGenerated)
                                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Open preview ↗</a>
                                @endif
                                <p class="w-full text-[11px] text-zinc-500">Saves the CV content and layout to this application — no AI tokens used. The preview reloads instantly.</p>
                            </div>
                            @if ($errors->any())
                                <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-800 dark:bg-red-500/10 dark:text-red-200">
                                    Please fix the highlighted fields and save again.
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Cover letter panel --}}
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-sm font-medium">Cover letter / application email</h3>
                        <div
                            x-data="{
                                copied: false,
                                copy(text) {
                                    if (! text) return;
                                    navigator.clipboard.writeText(text).then(() => {
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 2000);
                                    });
                                }
                            }"
                        >
                            <button type="button"
                                    @click="copy(await $wire.get('coverLetter'))"
                                    class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">
                                <span x-show="!copied">Copy</span>
                                <span x-show="copied" x-cloak class="text-emerald-600">Copied ✓</span>
                            </button>
                            <div x-show="copied" x-cloak x-transition
                                 class="fixed bottom-6 right-6 z-50 rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white shadow-lg dark:bg-teal-600"
                                 role="status">
                                Copied to clipboard
                            </div>
                        </div>
                    </div>
                    <textarea wire:model="coverLetter" rows="24" placeholder="The generated cover letter / application email will appear here. You can edit it freely."
                              class="mt-2 h-[560px] w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm leading-6 dark:border-zinc-800 dark:bg-zinc-950"></textarea>
                </div>

                {{-- Expand Preview modal: full A4 CV --}}
                @if ($previewUrl && $hasGenerated)
                    <div x-show="fullscreen" x-cloak x-transition.opacity
                         class="fixed inset-0 z-50 flex flex-col bg-zinc-900/80 p-3 sm:p-6"
                         role="dialog" aria-modal="true" aria-label="Expanded CV preview"
                         @keydown.escape.window="$wire.closePreviewModal()">
                        <div class="mx-auto flex h-full w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                                <div>
                                    <p class="text-sm font-semibold">Full A4 CV preview</p>
                                    <p class="text-[11px] text-zinc-500">Matches the downloaded PDF 1:1 after saving.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-600 dark:text-zinc-200">
                                        Open in new tab ↗
                                    </a>
                                    <a href="{{ $pdfUrl }}"
                                       class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-600 dark:text-zinc-200">
                                        Download PDF
                                    </a>
                                    <button type="button" wire:click="closePreviewModal"
                                            class="rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800 dark:bg-teal-700">
                                        Close ✕
                                    </button>
                                </div>
                            </div>
                            <div class="min-h-0 flex-1 overflow-auto bg-zinc-100 p-3 dark:bg-zinc-950">
                                <iframe
                                    src="{{ $previewUrl }}"
                                    title="Expanded CV preview"
                                    class="mx-auto h-full min-h-[80vh] w-full max-w-[820px] bg-white shadow"
                                ></iframe>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Company summary + status --}}
            <div class="grid gap-5 md:grid-cols-3">
                <div class="md:col-span-2">
                    <label for="ja-summary" class="block text-sm font-medium">Company summary <span class="font-normal text-zinc-400">(auto-extracted, editable)</span></label>
                    <textarea id="ja-summary" rows="2" wire:model="companySummary"
                              class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                </div>
                <div>
                    <label for="ja-status" class="block text-sm font-medium">Status</label>
                    <select id="ja-status" wire:model="status"
                            class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-semibold text-white hover:bg-zinc-800 dark:bg-teal-700 dark:hover:bg-teal-800">
                    Save application
                </button>
                @if ($pdfUrl && $hasGenerated)
                    <a href="{{ $pdfUrl }}" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">
                        Download PDF
                    </a>
                @endif
                <button type="button" wire:click="cancel" class="rounded-lg border border-zinc-300 px-4 py-2 text-sm font-medium dark:border-zinc-700">
                    Close
                </button>
            </div>
        </form>
    @endif

    {{-- Saved applications history --}}
    <section class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex items-center justify-between gap-4 border-b border-zinc-200 px-6 py-4 dark:border-zinc-800">
            <h2 class="text-base font-semibold">Saved applications</h2>
            <span class="text-xs text-zinc-500">{{ $applications->count() }} total</span>
        </div>

        @if ($applications->isEmpty())
            <div class="p-8 text-center text-sm text-zinc-500">
                No job applications yet. Click <strong>+ New application</strong> to get started.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500 dark:border-zinc-800">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Company</th>
                            <th class="px-6 py-3 font-semibold">Job title</th>
                            <th class="px-6 py-3 font-semibold">Company summary</th>
                            <th class="px-6 py-3 font-semibold">Status</th>
                            <th class="px-6 py-3 font-semibold">Date</th>
                            <th class="px-6 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($applications as $application)
                            <tr wire:key="ja-{{ $application->id }}" @class(['bg-teal-50/40 dark:bg-teal-500/5' => $editingId === $application->id])>
                                <td class="px-6 py-4 font-semibold text-zinc-900 dark:text-zinc-100">{{ $application->company_name }}</td>
                                <td class="px-6 py-4 text-zinc-700 dark:text-zinc-300">{{ $application->job_title }}</td>
                                <td class="max-w-xs px-6 py-4 text-xs leading-5 text-zinc-500">
                                    {{ \Illuminate\Support\Str::limit($application->company_summary ?: '—', 90) }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col gap-1.5">
                                        <span @class([
                                            'inline-flex w-fit rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
                                            $application->statusBadgeClasses(),
                                        ])>{{ $application->statusLabel() }}</span>
                                        <select
                                            aria-label="Update status for {{ $application->company_name }}"
                                            wire:change="updateStatus({{ $application->id }}, $event.target.value)"
                                            class="w-28 rounded-md border border-zinc-200 bg-white px-2 py-1 text-xs dark:border-zinc-700 dark:bg-zinc-950"
                                        >
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected($application->status === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-zinc-500">
                                    {{ $application->created_at?->format('M j, Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <button type="button" wire:click="edit({{ $application->id }})"
                                                class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-medium dark:border-zinc-700">
                                            View / Reload
                                        </button>
                                        <a href="{{ route('admin.job-applications.pdf', $application) }}"
                                           class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-medium text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">
                                            PDF
                                        </a>
                                        <button type="button" wire:click="delete({{ $application->id }})"
                                                wire:confirm="Delete this job application permanently?"
                                                class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 dark:border-red-900">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
