<?php

declare(strict_types=1);

use App\Livewire\Admin\JobApplicationsManager;
use App\Models\JobApplication;
use App\Models\Profile;
use App\Models\Project;
use App\Services\AiJobTailorService;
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
        ->toContain('font-size: 11px')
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
        ->assertSee('Font density')
        ->assertSee('Accent color')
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
