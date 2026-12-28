{{--
    Shared ATS-safe CV document partial.
    Single-column, text-selectable, no tables/graphics that break parsers.
    Variables expected: $application, $profile, $cv, $accent (hex), $font (css family),
    $variant ('classic'|'modern'|'compact')
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $profile?->full_name ?? 'CV' }} — {{ $application->job_title }}</title>
    <style>
        @page {
            size: A4;
            margin: {{ $variant === 'compact' ? '12mm 14mm' : '16mm 18mm' }};
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #111827;
            font-family: {!! $font !!};
            font-size: {{ $variant === 'compact' ? '10px' : '11px' }};
            line-height: {{ $variant === 'compact' ? '1.35' : '1.5' }};
            -webkit-text-size-adjust: 100%;
        }

        .cv {
            max-width: 210mm;
            margin: 0 auto;
            padding: {{ $variant === 'compact' ? '14mm 15mm' : '18mm 20mm' }};
        }

        a { color: inherit; text-decoration: none; }

        .cv-header { margin-bottom: 14px; }

        .cv-name {
            font-size: {{ $variant === 'compact' ? '20px' : '24px' }};
            font-weight: 700;
            letter-spacing: -0.01em;
            margin: 0;
            color: #0f172a;
        }

        .cv-title {
            margin: 3px 0 0;
            font-size: {{ $variant === 'compact' ? '11.5px' : '12.5px' }};
            font-weight: 600;
            color: {!! $accent !!};
        }

        .cv-contact {
            margin: 8px 0 0;
            font-size: {{ $variant === 'compact' ? '9.5px' : '10px' }};
            color: #4b5563;
        }

        .cv-contact span { white-space: nowrap; }

        .cv-contact span + span::before {
            content: " · ";
            color: #9ca3af;
        }

        .cv-section { margin-top: {{ $variant === 'compact' ? '10px' : '14px' }}; }

        .cv-section-title {
            font-size: {{ $variant === 'compact' ? '10.5px' : '11.5px' }};
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: {!! $accent !!};
            margin: 0 0 {{ $variant === 'compact' ? '4px' : '6px' }};
            padding-bottom: 3px;
            border-bottom: 1.5px solid {!! $borderColor ?? '#d1d5db' !!};
        }

        .cv-section p { margin: 0 0 4px; }

        .cv-skills {
            margin: 0;
            padding: 0;
            list-style: none;
            font-size: {{ $variant === 'compact' ? '9.5px' : '10.5px' }};
        }

        .cv-skills li { display: inline; }

        .cv-skills li + li::before { content: " · "; color: #9ca3af; }

        .cv-entry { margin-bottom: {{ $variant === 'compact' ? '7px' : '10px' }}; }
        .cv-entry:last-child { margin-bottom: 0; }

        .cv-entry-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: baseline;
        }

        .cv-entry-role { font-weight: 700; color: #111827; }
        .cv-entry-period { font-size: {{ $variant === 'compact' ? '9px' : '9.5px' }};
            color: #6b7280; white-space: nowrap; }
        .cv-entry-sub { font-size: {{ $variant === 'compact' ? '9.5px' : '10px' }};
            color: #4b5563; margin: 1px 0 0; }

        .cv-bullets { margin: 4px 0 0; padding-left: 16px; }
        .cv-bullets li { margin-bottom: 2px; }

        .cv-project-title { font-weight: 700; }
        .cv-project-tech { font-size: 9.5px; color: #6b7280; }

        .cv-keep { page-break-inside: avoid; }

        /* Education & Certifications (single-column, ATS-friendly) */
        .cv-edu-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: baseline;
        }

        .cv-edu-sub { font-size: {{ $variant === 'compact' ? '9.5px' : '10px' }}; color: #4b5563; margin: 1px 0 0; }

        .cv-edu-details { font-size: {{ $variant === 'compact' ? '9.5px' : '10px' }}; color: #4b5563; margin: 2px 0 0; }

        .cv-cert { margin: 0 0 {{ $variant === 'compact' ? '4px' : '5px' }}; font-size: {{ $variant === 'compact' ? '9.5px' : '10px' }}; color: #111827; }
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
            @if ($profile?->email)<span>{{ $profile->email }}</span>@endif
            @if ($profile?->phone)<span>{{ $profile->phone }}</span>@endif
            @if ($profile?->location)<span>{{ $profile->location }}</span>@endif
            @if ($profile?->github_url)<span>{{ preg_replace('#^https?://#', '', $profile->github_url) }}</span>@endif
            @if ($profile?->linkedin_url)<span>{{ preg_replace('#^https?://#', '', $profile->linkedin_url) }}</span>@endif
        </p>
    </header>

    @if (! empty($cv['summary']))
        <section class="cv-section cv-keep">
            <h2 class="cv-section-title">Professional Summary</h2>
            <p>{{ $cv['summary'] }}</p>
        </section>
    @endif

    @php
        $skills = $cv['matched_skills'] ?? [];
    @endphp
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

    @if (! empty($cv['tailored_experiences']))
        <section class="cv-section">
            <h2 class="cv-section-title">Professional Experience</h2>
            @foreach ($cv['tailored_experiences'] as $experience)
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

    @if (! empty($cv['relevant_projects']))
        <section class="cv-section">
            <h2 class="cv-section-title">Relevant Projects</h2>
            @foreach ($cv['relevant_projects'] as $project)
                <div class="cv-entry cv-keep">
                    <span class="cv-project-title">{{ $project['title'] ?? '' }}</span>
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

    @php
        $education = is_array($cv['education'] ?? null) ? array_values(array_filter($cv['education'], 'is_array')) : [];
    @endphp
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

    @php
        $certifications = is_array($cv['certifications'] ?? null) ? array_values(array_filter($cv['certifications'], 'is_array')) : [];
    @endphp
    @if (! empty($certifications))
        <section class="cv-section">
            <h2 class="cv-section-title">Certifications</h2>
            @foreach ($certifications as $cert)
                @php
                    $meta = array_filter([
                        $cert['issuer'] ?? null,
                        $cert['date'] ?? null,
                        $cert['credential_id'] ?? ($cert['url'] ?? null),
                    ], fn ($value): bool => is_scalar($value) && trim((string) $value) !== '');
                @endphp
                <p class="cv-cert cv-keep">
                    <span class="cv-cert-name">{{ $cert['name'] ?? '' }}</span>@if ($meta !== [])<span class="cv-cert-meta"> | {{ implode(' | ', $meta) }}</span>@endif
                </p>
            @endforeach
        </section>
    @endif
</div>
</body>
</html>
