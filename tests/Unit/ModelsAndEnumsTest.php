<?php

declare(strict_types=1);

use App\Enums\AvailabilityStatus;
use App\Enums\EducationType;
use App\Enums\ProjectCategory;
use App\Enums\SkillCategory;
use App\Models\ContactMessage;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;

it('exposes human readable labels and badge classes from enums', function () {
    expect(AvailabilityStatus::OpenToWork->label())->toBe('Open to work')
        ->and(AvailabilityStatus::OpenToWork->badgeClass())->toContain('bg-emerald-50')
        ->and(ProjectCategory::HealthIt->label())->toBe('Health IT')
        ->and(ProjectCategory::ECommerce->badgeClass())->toContain('bg-sky-50')
        ->and(SkillCategory::AiAssistedWorkflows->label())->toBe('AI-Assisted Workflows')
        ->and(EducationType::Certification->label())->toBe('Certification');
});

it('filters projects by category featured status and search term', function () {
    $profile = Profile::factory()->create();
    $health = Project::factory()->for($profile)->featured()->create([
        'title' => 'Clinic Scheduler',
        'slug' => 'clinic-scheduler',
        'category' => ProjectCategory::HealthIt->value,
        'tech_stack' => ['Laravel', 'MySQL'],
    ]);
    $commerce = Project::factory()->for($profile)->create([
        'title' => 'Storefront',
        'slug' => 'storefront',
        'category' => ProjectCategory::ECommerce->value,
        'tech_stack' => ['Laravel', 'Stripe API'],
        'is_featured' => false,
    ]);

    expect(Project::featured()->pluck('id')->all())->toBe([$health->id])
        ->and(Project::byCategory(ProjectCategory::ECommerce->value)->pluck('id')->all())->toBe([$commerce->id])
        ->and(Project::search('stripe')->pluck('id')->all())->toBe([$commerce->id])
        ->and(Project::search('  ')->count())->toBe(2);
});

it('stores arbitrary custom categories and lists distinct categories', function () {
    $profile = Profile::factory()->create();

    $skill = Skill::factory()->for($profile)->create(['name' => 'Custom Skill', 'category' => 'Developer Experience']);
    $project = Project::factory()->for($profile)->create([
        'title' => 'Custom Category Project',
        'slug' => 'custom-category-project',
        'category' => 'Fintech',
    ]);

    expect($skill->fresh()->category)->toBe('Developer Experience')
        ->and($project->fresh()->category)->toBe('Fintech')
        ->and(Skill::categories())->toContain('Developer Experience')
        ->and(Project::categories())->toContain('Fintech')
        ->and(Project::byCategory('Fintech')->pluck('id')->all())->toBe([$project->id]);
});

it('formats experience and education periods', function () {
    $current = Experience::factory()->make([
        'start_date' => '2022-01-01',
        'end_date' => null,
        'is_current' => true,
    ]);
    $past = Experience::factory()->make([
        'start_date' => '2019-12-01',
        'end_date' => '2020-05-31',
        'is_current' => false,
    ]);
    $education = Education::factory()->make([
        'period_label' => '2019 – 2021',
    ]);

    expect($current->periodLabel())->toBe('Jan 2022 – Present')
        ->and($past->periodLabel())->toBe('Dec 2019 – May 2020')
        ->and($education->periodLabel())->toBe('2019 – 2021')
        ->and($education->yearRange())->toBe('2019 – 2021')
        ->and($education->getTable())->toBe('educations');
});

it('orders skills and marks contact messages as read', function () {
    $profile = Profile::factory()->create();

    Skill::factory()->for($profile)->create(['name' => 'Zebra', 'sort_order' => 2]);
    Skill::factory()->for($profile)->create(['name' => 'Alpha', 'sort_order' => 1]);

    expect(Skill::ordered()->pluck('name')->all())->toBe(['Alpha', 'Zebra']);

    $message = ContactMessage::factory()->create();
    expect(ContactMessage::unread()->count())->toBe(1);

    $message->markAsRead();
    expect(ContactMessage::unread()->count())->toBe(0);
});

it('only returns a resume url when a resume has been uploaded', function () {
    $profile = Profile::factory()->create(['resume_pdf_path' => null]);

    expect($profile->resumeUrl())->toBeNull();
});
