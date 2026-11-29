{{-- Static demo: the Livewire form needs a PHP backend, so offer a direct email link. --}}
<div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-8">
    <div class="flex min-h-64 flex-col items-center justify-center text-center">
        <span class="grid h-12 w-12 place-items-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300" aria-hidden="true">✉</span>
        <h3 class="mt-5 text-lg font-semibold text-zinc-900 dark:text-zinc-50">Get in touch by email</h3>
        <p class="mt-2 max-w-sm text-sm leading-6 text-zinc-600 dark:text-zinc-300">
            This is a static demo hosted on GitHub Pages, so the online form is unavailable here.
            Send me a message directly and I will get back to you as soon as I can.
        </p>
        <a href="mailto:{{ $profile->email }}?subject={{ rawurlencode('Portfolio enquiry') }}"
           class="mt-6 rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
            Email {{ $profile->email }} ↗
        </a>
        <p class="mt-4 text-xs text-zinc-500 dark:text-zinc-400">Your details stay private and are never shared.</p>
    </div>
</div>
