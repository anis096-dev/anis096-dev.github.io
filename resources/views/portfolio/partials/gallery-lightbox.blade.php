@php
    $galleryUrls = $project->galleryUrls();
    $lightboxImages = [];

    foreach ($galleryUrls as $index => $url) {
        $lightboxImages[] = [
            'url' => $url,
            'alt' => $project->title.' screenshot '.($index + 1),
        ];
    }
@endphp

@if ($lightboxImages !== [])
    <div x-data="{
        open: false,
        index: 0,
        images: @js($lightboxImages),
        get current() { return this.images[this.index] },
        init() {
            this.$watch('open', (value) => { document.body.style.overflow = value ? 'hidden' : '' })
        },
        openAt(position) {
            this.index = position
            this.open = true
        },
        close() { this.open = false },
        next() { this.index = (this.index + 1) % this.images.length },
        previous() { this.index = (this.index - 1 + this.images.length) % this.images.length },
        handleKeydown(event) {
            if (! this.open) return
            if (event.key === 'Escape') { event.preventDefault(); this.close() }
            if (event.key === 'ArrowRight') { event.preventDefault(); this.next() }
            if (event.key === 'ArrowLeft') { event.preventDefault(); this.previous() }
        }
    }" @keydown.window="handleKeydown($event)">
        <section class="mt-12" aria-labelledby="gallery-title">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">Visual walkthrough</p>
                    <h2 id="gallery-title" class="mt-2 text-xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Screenshot gallery</h2>
                </div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Click any screenshot to open the full-screen viewer · {{ count($lightboxImages) }} images</p>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($lightboxImages as $index => $image)
                    <button type="button"
                            @click="openAt({{ $index }})"
                            aria-label="Open screenshot {{ $index + 1 }} of {{ count($lightboxImages) }}"
                            class="group relative aspect-video overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-zinc-800 dark:bg-zinc-800">
                        <img src="{{ $image['url'] }}"
                             alt="{{ $image['alt'] }}"
                             loading="lazy"
                             class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-105">
                        <span class="absolute bottom-2 left-2 rounded-md bg-zinc-950/65 px-2 py-0.5 text-xs font-medium text-white opacity-0 transition group-hover:opacity-100">{{ $index + 1 }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        <div x-show="open"
             x-cloak
             x-transition.opacity.duration.150ms
             role="dialog"
             aria-modal="true"
             aria-label="Screenshot viewer"
             @click.self="close()"
             class="fixed inset-0 z-[100] flex items-center justify-center bg-zinc-950/90 p-4 backdrop-blur-sm sm:p-8">
            <button type="button"
                    @click="close()"
                    aria-label="Close gallery"
                    class="absolute right-5 top-5 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-xl text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">×</button>

            <div class="flex w-full max-w-6xl flex-col items-center gap-4">
                <img :src="current.url" :alt="current.alt" class="max-h-[78vh] w-auto max-w-full rounded-xl object-contain shadow-2xl">

                <div class="flex items-center gap-4 text-sm font-medium text-zinc-100">
                    <button type="button" @click="previous()" class="rounded-lg border border-white/20 px-3 py-1.5 transition hover:border-teal-400 hover:text-teal-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">← Previous</button>
                    <span x-text="`${index + 1} / ${images.length}`" aria-live="polite" class="min-w-12 text-center tabular-nums text-zinc-300"></span>
                    <button type="button" @click="next()" class="rounded-lg border border-white/20 px-3 py-1.5 transition hover:border-teal-400 hover:text-teal-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-400">Next →</button>
                </div>
            </div>
        </div>
    </div>
@endif
