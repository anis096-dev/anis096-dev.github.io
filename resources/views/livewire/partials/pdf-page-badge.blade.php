{{--
    Live DomPDF page-count badge. Green when exactly 1 page, amber/red otherwise.
    Expects $pdfPageCount (int|null).
--}}
@if ($pdfPageCount !== null)
    @if ($pdfPageCount === 1)
        <span role="status" aria-live="polite"
              class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/15 dark:text-emerald-300">
            <span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            PDF: 1 page
        </span>
    @else
        <span role="status" aria-live="polite"
              class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/30 dark:bg-amber-500/15 dark:text-amber-300">
            <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-500"></span>
            PDF: {{ $pdfPageCount }} pages
        </span>
    @endif
@endif
