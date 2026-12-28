{{--
    Shared ATS-safe CV document partial.
    Single-column, text-selectable, no tables/graphics that break parsers.

    Variables expected: $application, $profile, $cv, $accent (hex), $borderColor,
    $variant ('classic'|'modern'|'compact'), $templateKey (optional key of the template).

    Layout style lives in $application->generated_cv_data['style'] and is resolved
    through CvStyleService so every value in the DB stays safe and range-bounded.

    Physical units only (pt / mm) so the browser preview and DomPDF render the
    same page geometry. The preview-only A4 page guide (dashed 297mm page break
    lines) is never rendered for the DomPDF export.
--}}
@php
    $rawCvData = is_array($application->generated_cv_data ?? null) ? $application->generated_cv_data : [];
    $rawStyle = is_array($rawCvData['style'] ?? null)
        ? $rawCvData['style']
        : (is_array($cv['style'] ?? null) ? $cv['style'] : []);

    $templateKey = $templateKey
        ?? (is_string($application->selected_template ?? null) ? $application->selected_template : 'ats-classic');

    $styleService = app(\App\Services\CvStyleService::class);
    $style = $styleService->normalize($rawStyle, $templateKey);

    $showProjects = $style['section_projects'];
    $showEducation = $style['section_education'];
    $showCertifications = $style['section_certifications'];

    // Every template resolves its own physical-unit base font family. Individual
    // styles keep these defaults; the user can switch family in Customize CV.
    $fontCss = \App\Services\CvStyleService::FONT_FAMILIES[$style['font_family']]['css'];

    // Physical unit tokens derived from the style block.
    $bodySizePt = $style['body_font_size'];
    $nameSizePt = $style['name_size'];
    $titleSizePt = $style['title_size'];
    $sectionTitleSizePt = $style['section_title_size'];
    $lineHeight = $style['line_height'];

    $marginTop = $style['margin_top'];
    $marginBottom = $style['margin_bottom'];
    $marginLeft = $style['margin_left'];
    $marginRight = $style['margin_right'];

    $headerGapPt = $style['header_gap'];
    $sectionGapPt = $style['section_gap'];
    $entryGapPt = $style['entry_gap'];
    $bulletGapPt = $style['bullet_gap'];
    $bulletIndentPt = $style['bullet_indent'];

    // Derived secondary sizes in physical units.
    $skillsSizePt = round($bodySizePt, 1);
    $metaSizePt = round(max(6.5, $bodySizePt - 0.5), 1);
    $smallSizePt = round(max(6.5, $bodySizePt - 0.3), 1);

    $sectionTitleGapPt = round(max(1.0, $sectionGapPt / 2), 1);
    $certGapPt = round(max(1.0, $entryGapPt / 1.5), 1);
    $contactGapPt = round(max(1.5, $headerGapPt / 3), 1);
    $entrySubGapPt = 0.5;
    $projectGapPt = round(max(1.5, $entryGapPt / 4), 1);

    $filterVisible = static function (mixed $entries): array {
        if (! is_array($entries)) {
            return [];
        }

        return array_values(array_filter($entries, static function (mixed $entry): bool {
            if (! is_array($entry)) {
                return false;
            }

            return filter_var($entry['visible'] ?? true, FILTER_VALIDATE_BOOLEAN);
        }));
    };

    $linkHref = static function (mixed $value): ?string {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('#^(https?://|mailto:|tel:)#i', $value) === 1 || str_starts_with($value, '//')) {
            return $value;
        }

        // Naked URLs get an explicit https scheme; plain text stays text.
        if (preg_match('#^[\w.-]+\.[a-z]{2,}(/.*)?$#i', $value) === 1) {
            return 'https://'.$value;
        }

        return null;
    };

    $emailHref = static function (mixed $email): ?string {
        $email = trim((string) $email);

        return $email !== '' ? 'mailto:'.$email : null;
    };

    $phoneHref = static function (mixed $phone): ?string {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return null;
        }

        $digits = preg_replace('/[^\d+]/', '', $phone);

        return is_string($digits) && $digits !== '' ? 'tel:'.$digits : null;
    };

    $displayGitHub = static fn (mixed $url): string => (string) preg_replace('#^https?://(www\.)?#i', '', trim((string) $url));
    $displayLinkedIn = static fn (mixed $url): string => (string) preg_replace('#^https?://(www\.)?#i', '', trim((string) $url));
    $githubHref = static function (mixed $url) use ($linkHref): ?string {
        $href = $linkHref($url);
        if ($href === null) {
            return null;
        }

        return preg_match('#^https?://#i', $href) === 1 ? $href : 'https://'.$href;
    };

    // Resolve per-project demo/repo URLs from the Portfolio Project model when
    // the saved CV payload does not carry them yet.
    $portfolioProjects = [];
    try {
        $portfolioProjects = \App\Models\Project::query()
            ->get(['title', 'live_demo_url', 'github_url'])
            ->keyBy(static fn ($project): string => mb_strtolower(trim((string) $project->title)))
            ->all();
    } catch (\Throwable) {
        $portfolioProjects = [];
    }

    $resolveProjectLink = static function (array $project) use ($portfolioProjects, $githubHref, $linkHref): array {
        $storedDemo = trim((string) ($project['live_demo_url'] ?? ''));
        $storedRepo = trim((string) ($project['github_url'] ?? ''));
        $model = $portfolioProjects[mb_strtolower(trim((string) ($project['title'] ?? '')))] ?? null;

        $demoRaw = $storedDemo !== '' ? $storedDemo : trim((string) ($model?->live_demo_url ?? ''));
        $repoRaw = $storedRepo !== '' ? $storedRepo : trim((string) ($model?->github_url ?? ''));

        $demo = $linkHref($demoRaw);
        $repo = $githubHref($repoRaw);

        return [
            'demo' => $demo !== null && preg_match('#^https?://#i', $demo) === 1 ? $demo : ($demo !== null ? 'https://'.$demo : null),
            'repo' => $repo,
        ];
    };

    $skills = $cv['matched_skills'] ?? [];
    $experiences = $filterVisible($cv['tailored_experiences'] ?? []);
    $projects = $showProjects ? $filterVisible($cv['relevant_projects'] ?? []) : [];
    $education = $showEducation ? $filterVisible($cv['education'] ?? []) : [];
    $certifications = $showCertifications ? $filterVisible($cv['certifications'] ?? []) : [];

    // Preview (browser) mode adds the A4 page guide; the PDF export (DomPDF)
    // never emits these markers.
    $isPreview = (bool) ($preview ?? false);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $profile?->full_name ?? 'CV' }} — {{ $application->job_title }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
        }

        html, body {
            background: #ffffff;
            color: #111827;
            font-family: {!! $fontCss !!};
            font-size: {{ $bodySizePt }}pt;
            line-height: {{ $lineHeight }};
            -webkit-text-size-adjust: 100%;
        }

        a { color: inherit; text-decoration: none; }

        .cv {
            width: 210mm;
            max-width: 100%;
            margin: 0 auto;
            padding: {{ $marginTop }}mm {{ $marginRight }}mm {{ $marginBottom }}mm {{ $marginLeft }}mm;
            background: #ffffff;
        }

        .cv-header { margin-bottom: {{ $headerGapPt }}pt; }

        .cv-name {
            font-size: {{ $nameSizePt }}pt;
            font-weight: 700;
            letter-spacing: -0.01em;
            margin: 0;
            line-height: 1.15;
            color: #0f172a;
        }

        .cv-title {
            margin: 3pt 0 0;
            font-size: {{ $titleSizePt }}pt;
            font-weight: 600;
            color: {!! $accent !!};
        }

        .cv-contact {
            margin: {{ $contactGapPt }}pt 0 0;
            font-size: {{ $smallSizePt }}pt;
            color: #4b5563;
        }

        .cv-contact span { white-space: nowrap; }
        .cv-contact a { color: inherit; }

        .cv-contact span + span::before {
            content: " · ";
            color: #9ca3af;
        }

        .cv-section { margin-top: {{ $sectionGapPt }}pt; }

        .cv-section-title {
            font-size: {{ $sectionTitleSizePt }}pt;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: {!! $accent !!};
            margin: 0 0 {{ $sectionTitleGapPt }}pt;
            padding-bottom: 3pt;
            border-bottom: 1.5pt solid {!! $borderColor ?? '#d1d5db' !!};
            page-break-after: avoid;
            break-after: avoid;
        }

        .cv-section p { margin: 0 0 4pt; }

        .cv-skills {
            margin: 0;
            padding: 0;
            list-style: none;
            font-size: {{ $skillsSizePt }}pt;
        }

        .cv-skills li { display: inline; }

        .cv-skills li + li::before { content: " · "; color: #9ca3af; }

        .cv-entry { margin-bottom: {{ $entryGapPt }}pt; }
        .cv-entry:last-child { margin-bottom: 0; }

        /* DomPDF-safe split header rows: single-row 2-column borderless tables.
           DomPDF does not support flexbox layout, so dates and links are
           right-aligned via a table cell instead. */
        .entry-header-row {
            width: 100%;
            border-collapse: collapse;
            border: 0;
            margin: 0;
            padding: 0;
        }

        td.entry-left {
            border: 0;
            padding: 0;
            text-align: left;
            vertical-align: top;
        }

        td.entry-right {
            border: 0;
            padding: 0 0 0 8pt;
            text-align: right;
            vertical-align: top;
            white-space: nowrap;
        }

        .cv-entry-role { font-weight: 700; color: #111827; }
        .cv-entry-period {
            font-size: {{ $metaSizePt }}pt;
            color: #6b7280;
            white-space: nowrap;
        }
        .cv-entry-sub {
            font-size: {{ $smallSizePt }}pt;
            color: #4b5563;
            margin: {{ $entrySubGapPt }}pt 0 0;
        }

        .cv-bullets {
            margin: 4pt 0 0;
            padding-left: {{ $bulletIndentPt }}pt;
        }
        .cv-bullets li { margin-bottom: {{ $bulletGapPt }}pt; }
        .cv-bullets li:last-child { margin-bottom: 0; }

        .cv-project-title { font-weight: 700; }
        .cv-project-tech {
            font-size: {{ $metaSizePt }}pt;
            color: #6b7280;
            margin: {{ $projectGapPt }}pt 0 0;
        }
        .cv-project-links {
            margin-left: 6pt;
            font-size: {{ $metaSizePt }}pt;
            font-weight: 400;
            color: #6b7280;
        }
        .cv-project-links a { color: inherit; text-decoration: underline; }

        /* Compact single-entry / single-line keep-together. Never applied to a
           whole section so long sections can flow across pages naturally. */
        .cv-keep {
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Education & Certifications (single-column, ATS-friendly) */

        .cv-edu-sub {
            font-size: {{ $smallSizePt }}pt;
            color: #4b5563;
            margin: {{ $entrySubGapPt }}pt 0 0;
        }

        .cv-edu-details {
            font-size: {{ $smallSizePt }}pt;
            color: #4b5563;
            margin: 2pt 0 0;
        }

        .cv-cert {
            margin: 0 0 {{ $certGapPt }}pt;
            font-size: {{ $smallSizePt }}pt;
            color: #111827;
        }
        .cv-cert:last-child { margin-bottom: 0; }
        .cv-cert-name { font-weight: 700; }
        .cv-cert-meta { color: #4b5563; }

        @if ($isPreview)
        /* ---- Preview-only A4 page guide (never rendered in DomPDF) ---- */
        body.cv-preview-mode {
            background: #e4e4e7;
            padding: 10mm 0;
        }
        .cv-preview-sheet {
            position: relative;
            width: 210mm;
            margin: 0 auto;
            background: #ffffff;
            box-shadow: 0 1px 12px rgba(0, 0, 0, 0.18);
        }
        .cv-preview-sheet .cv {
            min-height: 0;
            max-width: 100%;
        }
        .cv-page-guide {
            position: absolute;
            left: 0;
            right: 0;
            height: 0;
            border-top: 1.5px dashed #f43f5e;
            pointer-events: none;
            z-index: 5;
        }
        .cv-page-guide-labels {
            position: absolute;
            left: 0;
            right: 0;
            top: -0.65em;
            padding: 0 3mm;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 7.5pt;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #f43f5e;
        }
        .cv-page-guide-labels span {
            background: #ffffff;
            padding: 0 2mm;
            border-radius: 2pt;
        }
        @endif
    </style>
</head>
<body @if ($isPreview) class="cv-preview-mode" @endif>
@if ($isPreview)
<div class="cv-preview-sheet">
@endif
<div class="cv">
    <header class="cv-header">
        <h1 class="cv-name">{{ $profile?->full_name ?? 'Your Name' }}</h1>
        @if (! empty($cv['headline']))
            <p class="cv-title">{{ $cv['headline'] }}</p>
        @elseif ($profile?->headline)
            <p class="cv-title">{{ $profile->headline }}</p>
        @endif

        <p class="cv-contact">
            @if ($profile?->email)
                <span><a href="{{ $emailHref($profile->email) }}">{{ $profile->email }}</a></span>
            @endif
            @if ($profile?->phone)
                <span><a href="{{ $phoneHref($profile->phone) }}">{{ $profile->phone }}</a></span>
            @endif
            @if ($profile?->location)
                <span>{{ $profile->location }}</span>
            @endif
            @if ($profile?->github_url)
                <span><a href="{{ $githubHref($profile->github_url) }}">{{ $displayGitHub($profile->github_url) }}</a></span>
            @endif
            @if ($profile?->linkedin_url)
                <span><a href="{{ $githubHref($profile->linkedin_url) }}">{{ $displayLinkedIn($profile->linkedin_url) }}</a></span>
            @endif
        </p>
    </header>

    @if (! empty($cv['summary']))
        <section class="cv-section">
            <h2 class="cv-section-title">Professional Summary</h2>
            <p>{{ $cv['summary'] }}</p>
        </section>
    @endif

    @if (! empty($skills))
        <section class="cv-section">
            <h2 class="cv-section-title">Core Skills</h2>
            <ul class="cv-skills">
                @foreach ($skills as $skill)
                    <li>{{ is_array($skill) ? ($skill['name'] ?? '') : $skill }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (! empty($experiences))
        <section class="cv-section">
            <h2 class="cv-section-title">Professional Experience</h2>
            @foreach ($experiences as $experience)
                <div class="cv-entry cv-keep">
                    <table class="entry-header-row">
                        <tr>
                            <td class="entry-left"><span class="cv-entry-role">{{ $experience['role'] ?? '' }}</span></td>
                            <td class="entry-right">
                                @if (! empty($experience['period']))
                                    <span class="cv-entry-period">{{ $experience['period'] }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @php
                        $companyLine = trim(implode(' · ', array_filter([
                            $experience['company'] ?? null,
                            $experience['location'] ?? null,
                        ])));
                    @endphp
                    @if ($companyLine !== '')
                        <p class="cv-entry-sub">{{ $companyLine }}</p>
                    @endif
                    @if (! empty($experience['bullets']) && is_array($experience['bullets']))
                        <ul class="cv-bullets">
                            @foreach ($experience['bullets'] as $bullet)
                                <li>{{ $bullet }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    @if (! empty($projects))
        <section class="cv-section">
            <h2 class="cv-section-title">Relevant Projects</h2>
            @foreach ($projects as $project)
                @php
                    $projectLink = $resolveProjectLink($project);
                @endphp
                <div class="cv-entry cv-keep">
                    <table class="entry-header-row">
                        <tr>
                            <td class="entry-left"><span class="cv-project-title">{{ $project['title'] ?? '' }}</span></td>
                            <td class="entry-right">
                                @if ($projectLink['demo'] !== null || $projectLink['repo'] !== null)
                                    <span class="cv-entry-period">
                                        @if ($projectLink['demo'] !== null)
                                            <a href="{{ $projectLink['demo'] }}">Live Demo</a>
                                        @endif
                                        @if ($projectLink['demo'] !== null && $projectLink['repo'] !== null)
                                            &nbsp;·&nbsp;
                                        @endif
                                        @if ($projectLink['repo'] !== null)
                                            <a href="{{ $projectLink['repo'] }}">GitHub</a>
                                        @endif
                                    </span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @if (! empty($project['summary']))
                        <p>{{ $project['summary'] }}</p>
                    @endif
                    @if (! empty($project['tech_stack']) && is_array($project['tech_stack']))
                        <p class="cv-project-tech">{{ implode(' · ', array_filter(array_map('strval', $project['tech_stack']))) }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    @if (! empty($education))
        <section class="cv-section">
            <h2 class="cv-section-title">Education</h2>
            @foreach ($education as $item)
                @php
                    $period = trim(implode(' – ', array_filter([
                        trim((string) ($item['start_date'] ?? '')),
                        trim((string) ($item['end_date'] ?? '')),
                    ])));
                    if ($period === '' || ($item['start_date'] ?? '') === ($item['end_date'] ?? null)) {
                        $period = trim((string) ($item['end_date'] ?? ($item['start_date'] ?? '')));
                    }
                    $institutionLine = trim(implode(' · ', array_filter([
                        $item['institution'] ?? null,
                        $item['location'] ?? null,
                    ], fn ($value): bool => is_scalar($value) && trim((string) $value) !== '')));
                @endphp
                <div class="cv-entry cv-keep">
                    <table class="entry-header-row">
                        <tr>
                            <td class="entry-left"><span class="cv-entry-role">{{ $item['degree'] ?? '' }}</span></td>
                            <td class="entry-right">
                                @if ($period !== '')
                                    <span class="cv-entry-period">{{ $period }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    @if ($institutionLine !== '')
                        <p class="cv-edu-sub">{{ $institutionLine }}</p>
                    @endif
                    @if (! empty($item['details']))
                        <p class="cv-edu-details">{{ $item['details'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    @if (! empty($certifications))
        <section class="cv-section">
            <h2 class="cv-section-title">Certifications</h2>
            @foreach ($certifications as $cert)
                @php
                    $credential = trim((string) ($cert['credential_id'] ?? ($cert['url'] ?? '')));
                    $credentialHref = $linkHref($credential);
                    if ($credentialHref !== null && preg_match('#^https?://#i', $credentialHref) !== 1 && ! str_starts_with($credentialHref, '//')) {
                        $credentialHref = 'https://'.ltrim($credentialHref, '/');
                    }
                @endphp
                <div class="cv-cert cv-keep">
                    <table class="entry-header-row">
                        <tr>
                            <td class="entry-left">
                                <span class="cv-cert-name">{{ $cert['name'] ?? '' }}</span>
                                @if (is_scalar($cert['issuer'] ?? null) && trim((string) $cert['issuer']) !== '')
                                    <span class="cv-cert-meta"> · {{ $cert['issuer'] }}</span>
                                @endif
                            </td>
                            <td class="entry-right">
                                <span class="cv-cert-meta">
                                    @if ($credentialHref !== null)
                                        <a href="{{ $credentialHref }}">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#i', '', $credential), 48) }}</a>
                                    @elseif ($credential !== '')
                                        {{ $credential }}
                                    @endif
                                    @if (is_scalar($cert['date'] ?? null) && trim((string) $cert['date']) !== '' && ($credentialHref !== null || $credential !== ''))
                                        ·
                                    @endif
                                    @if (is_scalar($cert['date'] ?? null) && trim((string) $cert['date']) !== '')
                                        {{ $cert['date'] }}
                                    @endif
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            @endforeach
        </section>
    @endif
</div>
@if ($isPreview)
</div>
<template id="cv-page-guide-template">
    <div class="cv-page-guide" aria-hidden="true">
        <div class="cv-page-guide-labels">
            <table class="entry-header-row">
                <tr>
                    <td class="entry-left"><span class="cv-page-guide-end">Page 1 ends</span></td>
                    <td class="entry-right"><span class="cv-page-guide-start">Page 2 starts</span></td>
                </tr>
            </table>
        </div>
    </div>
</template>
<script>
    // Preview-only A4 page guide: overlay dashed horizontal lines at every
    // 297mm boundary and label where each page ends/starts. Never runs in the
    // DomPDF export because it is only injected for the HTML preview route.
    (function () {
        var sheet = document.querySelector('.cv-preview-sheet');
        var template = document.getElementById('cv-page-guide-template');
        if (!sheet || !template) return;

        function renderGuides() {
            sheet.querySelectorAll('.cv-page-guide').forEach(function (el) { el.remove(); });
            var pxPerMm = 96 / 25.4;
            var pageHeight = 297 * pxPerMm;
            var height = sheet.scrollHeight;
            var pages = Math.max(1, Math.ceil(height / pageHeight));
            for (var i = 1; i < pages; i++) {
                var fragment = template.content.cloneNode(true);
                var guide = fragment.querySelector('.cv-page-guide');
                guide.style.top = (i * pageHeight) + 'px';
                guide.querySelector('.cv-page-guide-end').textContent = 'Page ' + i + ' ends';
                guide.querySelector('.cv-page-guide-start').textContent = 'Page ' + (i + 1) + ' starts';
                sheet.appendChild(fragment);
            }
            sheet.style.minHeight = (pages * pageHeight) + 'px';
        }

        renderGuides();
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(renderGuides);
        }
        window.addEventListener('load', renderGuides);
        window.addEventListener('resize', renderGuides);
        if (window.ResizeObserver) {
            new ResizeObserver(renderGuides).observe(sheet);
        }
    })();
</script>
@endif
</body>
</html>
