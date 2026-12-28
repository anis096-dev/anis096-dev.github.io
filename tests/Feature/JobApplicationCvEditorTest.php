<?php

declare(strict_types=1);

use App\Livewire\Admin\JobApplicationsManager;
use App\Models\JobApplication;
use App\Models\Profile;
use App\Models\Project;
use App\Services\AiJobTailorService;
use App\Services\CvStyleService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
});

function createJobApplicationForCvTest(): JobApplication
{
    $profile = Profile::query()->firstOrFail();

    $application = new JobApplication;
    $application->fill([
        'company_name' => 'Acme Health Tech',
        'job_title' => 'Senior Laravel Developer',
        'job_description' => 'Build secure Laravel applications with MySQL and Livewire.',
        'selected_template' => 'ats-classic',
        'generated_cv_data' => [
            'headline' => 'Senior Laravel Developer',
            'summary' => 'Backend engineer focused on health IT.',
            'matched_skills' => ['Laravel', 'MySQL', 'Livewire'],
            'tailored_experiences' => [
                [
                    'role' => 'Laravel Developer',
                    'company' => 'Independent',
                    'location' => 'Remote',
                    'period' => 'Jan 2022 – Present',
                    'bullets' => ['Built APIs.', 'Optimised queries.'],
                ],
            ],
            'relevant_projects' => [
                [
                    'title' => 'eHealth Online Appointment Platform',
                    'summary' => 'Secure teleconsultation platform.',
                    'tech_stack' => ['Laravel', 'Livewire'],
                ],
            ],
            'education' => [
                [
                    'degree' => 'MSc Embedded Systems',
                    'institution' => 'Higher Institute of Medical Technologies of Tunis',
                    'location' => 'Tunis, Tunisia',
                    'start_date' => 'Sep 2019',
                    'end_date' => 'Dec 2021',
                    'details' => 'Health data interoperability.',
                ],
            ],
            'certifications' => [
                [
                    'name' => 'Full Stack Web Development',
                    'issuer' => 'Orange Developer Center',
                    'date' => '2020',
                    'credential_id' => 'https://example.com/credential/orange',
                ],
            ],
        ],
        'status' => 'saved',
    ]);
    $application->save();

    return $application;
}

it('loads the editable CV fields into the Edit & Preview panel', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->assertSet('cvHeadline', 'Senior Laravel Developer')
        ->assertSet('cvSummary', 'Backend engineer focused on health IT.')
        ->assertSet('cvSkills', ['Laravel', 'MySQL', 'Livewire'])
        ->assertSet('cvExperiences.0.bullets', "Built APIs.\nOptimised queries.")
        ->assertSet('cvProjects.0.title', 'eHealth Online Appointment Platform')
        ->assertSet('style.density', 'normal')
        ->assertSet('style.accent', 'classic');
});

it('saves CV edits and style options without calling the AI provider, syncing preview and PDF', function () {
    Http::fake();

    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->set('cvHeadline', 'Lead Laravel Engineer | Health IT')
        ->set('cvSummary', 'Updated summary for the target role.')
        ->set('cvSkills', ['Laravel', 'MySQL', 'Docker'])
        ->set('cvExperiences.0.bullets', "Delivered APIs fast.\nReduced latency by 45%.")
        ->set('cvProjects.0.live_demo_url', 'https://demo.example.com/ehealth')
        ->set('style.density', 'compact')
        ->set('style.accent', 'navy')
        ->set('style.section_projects', false)
        ->set('style.section_education', true)
        ->set('style.section_certifications', false)
        ->call('saveAndRefreshPreview')
        ->assertHasNoErrors()
        ->assertSet('previewVersion', 1)
        ->assertSee('CV saved and preview refreshed.');

    $application->refresh();
    $data = $application->generated_cv_data;

    expect($data['headline'])->toBe('Lead Laravel Engineer | Health IT')
        ->and($data['summary'])->toBe('Updated summary for the target role.')
        ->and($data['matched_skills'])->toBe(['Laravel', 'MySQL', 'Docker'])
        ->and($data['tailored_experiences'][0]['bullets'])->toBe(['Delivered APIs fast.', 'Reduced latency by 45%.'])
        ->and($data['relevant_projects'][0]['live_demo_url'])->toBe('https://demo.example.com/ehealth')
        ->and($data['style'])->toMatchArray([
            'density' => 'compact',
            'accent' => 'navy',
            'section_projects' => false,
            'section_education' => true,
            'section_certifications' => false,
        ]);

    // Zero AI calls.
    Http::assertNothingSent();

    // The preview page reflects the saved edits and layout options.
    $this->get(route('admin.job-applications.preview', $application))
        ->assertOk()
        ->assertSee('Lead Laravel Engineer | Health IT')
        ->assertSee('Updated summary for the target role.')
        ->assertSee('#1e3a8a', false)
        ->assertDontSee('Relevant Projects')
        ->assertDontSee('<h2 class="cv-section-title">Certifications</h2>', false);

    // The downloaded PDF is generated from the exact same saved payload.
    $response = $this->get(route('admin.job-applications.pdf', $application));
    $response->assertOk();
    expect(strtolower((string) $response->headers->get('content-type')))->toContain('application/pdf')
        ->and((string) $response->getContent())->toStartWith('%PDF');
});

it('derives project Live Demo and GitHub links from the Project model when missing', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();
    $project = Project::where('title', 'eHealth Online Appointment Platform')->firstOrFail();
    $project->update([
        'github_url' => 'https://github.com/anis096-dev/ehealth-appointment-platform',
        'live_demo_url' => 'https://ehealth.example.com',
    ]);

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->assertSet('cvProjects.0.github_url', 'https://github.com/anis096-dev/ehealth-appointment-platform')
        ->assertSet('cvProjects.0.live_demo_url', 'https://ehealth.example.com');

    $html = $this->get(route('admin.job-applications.preview', $application))->assertOk()->getContent();

    expect($html)
        ->toContain('href="https://ehealth.example.com"')
        ->toContain('href="https://github.com/anis096-dev/ehealth-appointment-platform"')
        ->toContain('Live Demo')
        ->toContain('GitHub')
        ->toContain('mailto:')
        ->toContain('tel:');
});

it('renders legacy saved CVs without a style key identically to the original template defaults', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();
    $application->update(['selected_template' => 'ats-modern']);

    $html = $this->get(route('admin.job-applications.preview', $application))->assertOk()->getContent();

    expect($html)
        ->toContain('#0f766e')
        ->toContain('font-size: 9.5pt')
        ->toContain('Relevant Projects')
        ->toContain('Certifications');
});

it('renders the Customize CV tab controls and editor actions', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->call('$set', 'editorTab', 'customize')
        ->assertSee('Customize CV')
        ->assertSee('Expand Preview')
        ->assertSee('Core Skills')
        ->assertSee('Professional Experience')
        ->assertSee('Relevant Projects')
        ->assertSee('Layout options')
        ->assertSee('Save &amp; Refresh Preview', false)
        ->assertSee('Quick presets')
        ->assertSee('Accent color')
        ->assertSee('Reset to Template Defaults')
        ->assertSee('Fit to 1 Page')
        ->call('addSkill')
        ->set('newSkill', 'Docker')
        ->call('addSkill')
        ->assertSet('cvSkills', ['Laravel', 'MySQL', 'Livewire', 'Docker'])
        ->call('removeSkill', 0)
        ->assertSet('cvSkills', ['MySQL', 'Livewire', 'Docker'])
        ->call('addExperienceBullet', 0)
        ->assertSet('cvExperiences.0.bullets', "Built APIs.\nOptimised queries.\n")
        ->call('toggleExperience', 0)
        ->assertSet('cvExperiences.0.visible', false)
        ->call('toggleProject', 0)
        ->assertSet('cvProjects.0.visible', false)
        ->call('toggleEducation', 0)
        ->assertSet('education.0.visible', false)
        ->call('toggleCertification', 0)
        ->assertSet('certifications.0.visible', false)
        ->call('setStyleDensity', 'spacious')
        ->assertSet('style.density', 'spacious')
        ->call('setStyleAccent', 'burgundy')
        ->assertSet('style.accent', 'burgundy')
        ->call('openPreviewModal')
        ->assertSet('showPreviewModal', true)
        ->call('closePreviewModal')
        ->assertSet('showPreviewModal', false);
});

it('does not call the AI service when saving CV edits through the main save action', function () {
    Http::fake();

    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->set('cvHeadline', 'Edited headline')
        ->set('style.accent', 'teal')
        ->call('save')
        ->assertHasNoErrors();

    $data = $application->refresh()->generated_cv_data;

    expect($data['headline'])->toBe('Edited headline')
        ->and($data['style']['accent'])->toBe('teal');

    expect(app(AiJobTailorService::class))->toBeInstanceOf(AiJobTailorService::class);
    Http::assertNothingSent();
});

it('persists fine-grained numeric layout controls inside generated_cv_data.style', function () {
    Http::fake();

    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->set('style.body_font_size', 8.5)
        ->set('style.name_size', 22.0)
        ->set('style.line_height', 1.2)
        ->set('style.margin_top', 8.0)
        ->set('style.margin_left', 10.5)
        ->set('style.header_gap', 6.0)
        ->set('style.section_gap', 4.5)
        ->set('style.entry_gap', 3.0)
        ->set('style.bullet_gap', 0.5)
        ->set('style.bullet_indent', 14.0)
        ->set('style.font_family', 'helvetica')
        ->call('saveAndRefreshPreview')
        ->assertHasNoErrors();

    $style = $application->refresh()->generated_cv_data['style'];

    expect($style['body_font_size'])->toEqual(8.5)
        ->and($style['name_size'])->toEqual(22.0)
        ->and($style['line_height'])->toEqual(1.2)
        ->and($style['margin_top'])->toEqual(8.0)
        ->and($style['margin_left'])->toEqual(10.5)
        ->and($style['header_gap'])->toEqual(6.0)
        ->and($style['section_gap'])->toEqual(4.5)
        ->and($style['entry_gap'])->toEqual(3.0)
        ->and($style['bullet_gap'])->toEqual(0.5)
        ->and($style['bullet_indent'])->toEqual(14.0)
        ->and($style['font_family'])->toBe('helvetica');

    Http::assertNothingSent();

    $html = $this->get(route('admin.job-applications.preview', $application))->assertOk()->getContent();

    expect($html)
        ->toContain('font-size: 8.5pt')
        ->toContain('line-height: 1.2')
        ->toContain('margin: 8mm 14mm 12mm 10.5mm')
        ->toContain('Helvetica, Arial, sans-serif');
});

it('clamps out-of-range numeric style values to their allowed bounds', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->set('style.body_font_size', 50)
        ->set('style.margin_left', 1)
        ->set('style.line_height', 9)
        ->assertSet('style.body_font_size', 13.0)
        ->assertSet('style.margin_left', 4.0)
        ->assertSet('style.line_height', 1.7);
});

it('reports the live DomPDF page count badge in the editor and preview modal', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    $component = Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->assertSet('pdfPageCount', 1)
        ->assertSee('PDF: 1 page');

    $component->call('openPreviewModal')
        ->assertSet('showPreviewModal', true)
        ->assertSee('PDF: 1 page');
});

it('tightens the layout until DomPDF renders exactly one page with fitToOnePage', function () {
    Http::fake();

    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    $data = $application->generated_cv_data;
    $data['summary'] = str_repeat('Backend engineer focused on health IT and secure APIs. ', 4);
    $data['tailored_experiences'] = [];
    for ($i = 1; $i <= 6; $i++) {
        $data['tailored_experiences'][] = [
            'role' => "Role {$i}",
            'company' => "Company {$i}",
            'location' => 'Tunis',
            'period' => '2020 – 2022',
            'bullets' => [
                'Led delivery of a high-traffic health platform, improving reliability.',
                'Cut response latency by 30% through query optimisation and caching.',
                'Mentored junior developers and reviewed pull requests weekly.',
            ],
        ];
    }
    $application->generated_cv_data = $data;
    $application->save();

    $component = Livewire::test(JobApplicationsManager::class)->call('edit', $application->id);

    expect($component->get('pdfPageCount'))->toBeGreaterThan(1);

    $component->call('fitToOnePage')->assertHasNoErrors();

    expect($component->get('pdfPageCount'))->toBe(1)
        ->and($component->get('fitWarning'))->toBeFalse();

    // The tightened numbers are written back into the editor inputs at the
    // readable minimums or above.
    $style = $component->get('style');
    expect($style['body_font_size'])->toBeGreaterThanOrEqual(7.5)
        ->and($style['margin_top'])->toBeGreaterThanOrEqual(6.0)
        ->and($style['margin_left'])->toBeGreaterThanOrEqual(6.0);

    // And persisted so the download PDF matches the reported page count.
    $service = app(CvStyleService::class);
    expect($service->domPdfPageCount($application->refresh()))->toBe(1);

    Http::assertNothingSent();
});

it('flags a clear warning when fitToOnePage cannot fit the content at minimum sizes', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    $data = $application->generated_cv_data;
    $data['tailored_experiences'] = [];
    for ($i = 1; $i <= 20; $i++) {
        $data['tailored_experiences'][] = [
            'role' => "Role {$i}",
            'company' => "Company {$i}",
            'location' => 'Tunis',
            'period' => '2020 – 2022',
            'bullets' => [
                'Led delivery of a high-traffic health platform, improving reliability and throughput.',
                'Cut response latency by 30% through query optimisation, indexing and caching layers.',
                'Mentored junior developers and reviewed pull requests weekly across the team.',
            ],
        ];
    }
    $application->generated_cv_data = $data;
    $application->save();

    $component = Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->call('fitToOnePage');

    expect($component->get('pdfPageCount'))->toBeGreaterThan(1)
        ->and($component->get('fitWarning'))->toBeTrue()
        ->and($component->get('style')['body_font_size'])->toBe(7.5);

    $component->assertSee('Still more than 1 page at the minimum readable size');
});

it('resets all layout values back to the template defaults', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    $component = Livewire::test(JobApplicationsManager::class)
        ->call('edit', $application->id)
        ->set('style.body_font_size', 11.0)
        ->set('style.margin_top', 20.0)
        ->set('style.accent', 'burgundy')
        ->call('resetStyleToTemplateDefaults')
        ->assertHasNoErrors();

    $style = $component->get('style');

    expect($style['body_font_size'])->toBe(9.5)
        ->and($style['margin_top'])->toBe(12.0)
        ->and($style['accent'])->toBe('classic')
        ->and($style['font_family'])->toBe('times');
});

it('renders physical-unit A4 templates with a preview-only page guide in all three templates', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    foreach (array_keys(JobApplication::TEMPLATES) as $template) {
        $application->update(['selected_template' => $template]);

        $preview = $this->get(route('admin.job-applications.preview', $application))
            ->assertOk()
            ->getContent();

        // Preview-only guide is present in HTML preview.
        expect($preview)
            ->toContain('size: A4 portrait')
            ->toContain('cv-preview-sheet')
            ->toContain('cv-page-guide')
            ->toContain('Page 1 ends')
            ->toContain('Page 2 starts')
            ->not->toContain('overflow: hidden');

        // DomPDF export never contains the preview guide or script.
        $html = view($application->templateView(), [
            'application' => $application->refresh(),
            'profile' => Profile::query()->first(),
            'cv' => $application->cvData(),
            'preview' => false,
        ])->render();

        expect($html)
            ->toContain('size: A4 portrait')
            ->toContain('body {')
            ->not->toContain('cv-page-guide')
            ->not->toContain('renderGuides')
            ->not->toMatch('/\d+px/');
    }
});

it('keeps page-break-inside avoid off whole experience and project sections', function () {
    $this->actingAs(adminUser());

    $application = createJobApplicationForCvTest();

    $html = view($application->templateView(), [
        'application' => $application,
        'profile' => Profile::query()->first(),
        'cv' => $application->cvData(),
        'preview' => false,
    ])->render();

    // Sections must never carry the keep-together class.
    expect($html)
        ->not->toContain('<section class="cv-section cv-keep">')
        ->toContain('page-break-inside: avoid')
        ->toContain('page-break-after: avoid');
});
