{{--
    Shared ATS-safe CV document partial.
    Single-column, text-selectable, no tables/graphics that break parsers.
    Variables expected: $application, $profile, $cv, $accent (hex), $borderColor, $font (css family),
    $variant ('classic'|'modern'|'compact')
    Optional layout options live in $application->generated_cv_data['style'] (or $cv['style']):
      - density: compact | normal | spacious
      - accent:  preset key (resolved by the template)
      - section_projects / section_education / section_certifications: bool toggles
--}}
@php
    $rawCvData = is_array($application->generated_cv_data ?? null) ? $application->generated_cv_data : [];
    $style = is_array($rawCvData['style'] ?? null)
        ? $rawCvData['style']
        : (is_array($cv['style'] ?? null) ? $cv['style'] : []);

    $density = (string) ($style['density'] ?? 'normal');
    if (! in_array($density, ['compact', 'normal', 'spacious'], true)) {
        $density = 'normal';
    }

    $showProjects = filter_var($style['section_projects'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $showEducation = filter_var($style['section_education'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $showCertifications = filter_var($style['section_certifications'] ?? true, FILTER_VALIDATE_BOOLEAN);

    // Base template scale + user density multiplier. "normal" keeps each
    // template's original size so older saved CVs render identically.
    $densityScale = match ($density) {
        'compact' => 0.92,
        'spacious' => 1.08,
        default => 1.0,
    };
    $densitySpacing = match ($density) {
        'compact' => 0.78,
        'spacious' => 1.3,
        default => 1.0,
    };

    $baseFont = ($variant === 'compact' ? 10 : 11) * $densityScale;
    $baseLineHeight = $variant === 'compact' ? 1.35 : 1.5;
    $nameSize = ($variant === 'compact' ? 20 : 24) * $densityScale;
    $titleSize = ($variant === 'compact' ? 11.5 : 12.5) * $densityScale;
    $sectionTitleSize = ($variant === 'compact' ? 10.5 : 11.5) * $densityScale;
    $skillsSize = ($variant === 'compact' ? 9.5 : 10.5) * $densityScale;
    $metaSize = ($variant === 'compact' ? 9 : 9.5) * $densityScale;
    $smallSize = ($variant === 'compact' ? 9.5 : 10) * $densityScale;

    $pageMargin = $variant === 'compact' ? '12mm 14mm' : '16mm 18mm';
    $containerPadding = $variant === 'compact' ? '14mm 15mm' : '18mm 20mm';
    if ($density === 'compact' && $variant !== 'compact') {
        $pageMargin = '12mm 14mm';
        $containerPadding = '14mm 15mm';
    } elseif ($density === 'spacious' && $variant === 'compact') {
        $pageMargin = '16mm 18mm';
        $containerPadding = '18mm 20mm';
    }

    $headerMargin = round(14 * $densitySpacing, 2);
    $sectionMargin = round(($variant === 'compact' ? 10 : 14) * $densitySpacing, 2);
    $sectionTitleMargin = round(($variant === 'compact' ? 4 : 6) * $densitySpacing, 2);
    $entryMargin = round(($variant === 'compact' ? 7 : 10) * $densitySpacing, 2);
    $entryHeadGap = round(12 * $densitySpacing, 2);
    $bulletGap = round(2 * $densitySpacing, 2);
    $certMargin = round(($variant === 'compact' ? 4 : 5) * $densitySpacing, 2);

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
    $projectLinks = [];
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
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $profile?->full_name ?? 'CV' }} — {{ $application->job_title }}</title>
    <style>
        @page {
            size: A4;
            margin: {{ $pageMargin }};
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111827;
            font-family: {!! $font !!};
            font-size: {{ round($baseFont, 2) }}px;
            line-height: {{ $baseLineHeight }};
            -webkit-text-size-adjust: 100%;
        }

        .cv {
            max-width: 210mm;
            margin: 0 auto;
            padding: {{ $containerPadding }};
        }

        a { color: inherit; text-decoration: none; }

        .cv-header { margin-bottom: {{ $headerMargin }}px; }

        .cv-name {
            font-size: {{ round($nameSize, 2) }}px;
            font-weight: 700;
            letter-spacing: -0.01em;
            margin: 0;
            color: #0f172a;
        }

        .cv-title {
            margin: 3px 0 0;
            font-size: {{ round($titleSize, 2) }}px;
            font-weight: 600;
            color: {!! $accent !!};
        }

        .cv-contact {
            margin: 8px 0 0;
            font-size: {{ round($smallSize, 2) }}px;
            color: #4b5563;
        }

        .cv-contact span { white-space: nowrap; }
        .cv-contact a { color: inherit; }

        .cv-contact span + span::before {
            content: " · ";
            color: #9ca3af;
        }

        .cv-section { margin-top: {{ $sectionMargin }}px; }

        .cv-section-title {
            font-size: {{ round($sectionTitleSize, 2) }}px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: {!! $accent !!};
            margin: 0 0 {{ $sectionTitleMargin }}px;
            padding-bottom: 3px;
            border-bottom: 1.5px solid {!! $borderColor ?? '#d1d5db' !!};
        }

        .cv-section p { margin: 0 0 4px; }

        .cv-skills {
            margin: 0;
            padding: 0;
            list-style: none;
            font-size: {{ round($skillsSize, 2) }}px;
        }

        .cv-skills li { display: inline; }

        .cv-skills li + li::before { content: " · "; color: #9ca3af; }

        .cv-entry { margin-bottom: {{ $entryMargin }}px; }
        .cv-entry:last-child { margin-bottom: 0; }

        .cv-entry-head {
            display: flex;
            justify-content: space-between;
            gap: {{ $entryHeadGap }}px;
            align-items: baseline;
        }

        .cv-entry-role { font-weight: 700; color: #111827; }
        .cv-entry-period { font-size: {{ round($metaSize, 2) }}px;
            color: #6b7280; white-space: nowrap; }
        .cv-entry-sub { font-size: {{ round($smallSize, 2) }}px;
            color: #4b5563; margin: 1px 0 0; }

        .cv-bullets { margin: 4px 0 0; padding-left: 16px; }
        .cv-bullets li { margin-bottom: {{ $bulletGap }}px; }

        .cv-project-title { font-weight: 700; }
        .cv-project-tech { font-size: {{ round($metaSize, 2) }}px; color: #6b7280; }
        .cv-project-links { margin-left: 6px; font-size: {{ round($metaSize, 2) }}px; font-weight: 400; color: #6b7280; }
        .cv-project-links a { color: inherit; text-decoration: underline; }

        .cv-keep { page-break-inside: avoid; }

        /* Education & Certifications (single-column, ATS-friendly) */
        .cv-edu-head {
            display: flex;
            justify-content: space-between;
            gap: {{ $entryHeadGap }}px;
            align-items: baseline;
        }

        .cv-edu-sub { font-size: {{ round($smallSize, 2) }}px; color: #4b5563; margin: 1px 0 0; }

        .cv-edu-details { font-size: {{ round($smallSize, 2) }}px; color: #4b5563; margin: 2px 0 0; }

        .cv-cert { margin: 0 0 {{ $certMargin }}px; font-size: {{ round($smallSize, 2) }}px; color: #111827; }
        .cv-cert:last-child { margin-bottom: 0; }
        .cv-cert-name { font-weight: 700; }
        .cv-cert-meta { color: #4b5563; }
    </style>
</head>
<body>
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
        <section class="cv-section cv-keep">
            <h2 class="cv-section-title">Professional Summary</h2>
            <p>{{ $cv['summary'] }}</p>
        </section>
    @endif

    @if (! empty($skills))
        <section class="cv-section cv-keep">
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
                    <div class="cv-entry-head">
                        <span class="cv-entry-role">{{ $experience['role'] ?? '' }}</span>
                        @if (! empty($experience['period']))
                            <span class="cv-entry-period">{{ $experience['period'] }}</span>
                        @endif
                    </div>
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
                    <div class="cv-entry-head">
                        <span class="cv-project-title">{{ $project['title'] ?? '' }}</span>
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
                    </div>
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
                    <div class="cv-edu-head">
                        <span class="cv-entry-role">{{ $item['degree'] ?? '' }}</span>
                        @if ($period !== '')
                            <span class="cv-entry-period">{{ $period }}</span>
                        @endif
                    </div>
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
                    $meta = array_filter([
                        $cert['issuer'] ?? null,
                        $cert['date'] ?? null,
                    ], fn ($value): bool => is_scalar($value) && trim((string) $value) !== '');
                @endphp
                <p class="cv-cert cv-keep">
                    <span class="cv-cert-name">{{ $cert['name'] ?? '' }}</span>
                    @if ($credentialHref !== null)
                        <span class="cv-cert-meta"> | <a href="{{ $credentialHref }}">{{ \Illuminate\Support\Str::limit(preg_replace('#^https?://(www\.)?#i', '', $credential), 48) }}</a></span>
                    @endif
                    @if ($meta !== [])
                        <span class="cv-cert-meta"> | {{ implode(' | ', $meta) }}</span>
                    @endif
                    @if ($credentialHref === null && $credential !== '')
                        <span class="cv-cert-meta"> | {{ $credential }}</span>
                    @endif
                </p>
            @endforeach
        </section>
    @endif
</div>
</body>
</html>
