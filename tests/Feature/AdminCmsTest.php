<?php

declare(strict_types=1);

use App\Enums\SkillCategory;
use App\Livewire\Admin\ExperienceManager;
use App\Livewire\Admin\MessagesInbox;
use App\Livewire\Admin\ProfileSettings;
use App\Livewire\Admin\ProjectsManager;
use App\Livewire\Admin\SkillsManager;
use App\Livewire\Admin\UnreadBadge;
use App\Livewire\LoginForm;
use App\Livewire\ProjectsShowcase;
use App\Models\ContactMessage;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\Testing\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->actingAs(adminUser());
});

it('authenticates the seeded administrator through the login form', function () {
    $this->actingAs(User::where('email', 'anis.aw0096@gmail.com')->firstOrFail());
    $this->assertAuthenticated();

    Livewire::test(LoginForm::class)
        ->set('email', 'wrong@example.com')
        ->set('password', 'incorrect')
        ->call('authenticate')
        ->assertHasErrors('email');
});

it('creates edits and deletes projects with validated case study data', function () {
    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->set('title', 'Laravel Telemetry Dashboard')
        ->set('slug', 'laravel-telemetry-dashboard')
        ->set('category', 'CMS & SaaS')
        ->set('shortSummary', 'A real-time operations dashboard for distributed Laravel applications.')
        ->set('caseStudyMarkdown', "## Problem\n\nTeams lacked visibility into queue health.\n\n## Impact\n\nIncident response time dropped by 30%.")
        ->set('techStackInput', 'Laravel 13, Livewire 4, Tailwind CSS v4')
        ->set('sortOrder', 10)
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::where('slug', 'laravel-telemetry-dashboard')->firstOrFail();

    expect($project->tech_stack)->toBe(['Laravel 13', 'Livewire 4', 'Tailwind CSS v4'])
        ->and($project->is_featured)->toBeFalse();

    Livewire::test(ProjectsManager::class)
        ->call('edit', $project->id)
        ->assertSet('title', 'Laravel Telemetry Dashboard')
        ->set('title', 'Laravel Observability Dashboard')
        ->set('isFeatured', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Project::findOrFail($project->id)->title)->toBe('Laravel Observability Dashboard')
        ->and(Project::findOrFail($project->id)->is_featured)->toBeTrue();

    Livewire::test(ProjectsManager::class)
        ->call('delete', $project->id);

    expect(Project::where('slug', 'laravel-telemetry-dashboard')->exists())->toBeFalse();
});

it('validates project slugs and rejects invalid thumbnail mime types', function () {
    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->set('title', 'Invalid Slug Project')
        ->set('slug', 'Not A Valid Slug')
        ->set('category', 'Health IT')
        ->set('shortSummary', 'A short summary for validation.')
        ->set('caseStudyMarkdown', 'This case study is definitely long enough to pass validation.')
        ->set('techStackInput', 'Laravel')
        ->set('sortOrder', 1)
        ->call('save')
        ->assertHasErrors('slug');

    expect(Project::where('title', 'Invalid Slug Project')->exists())->toBeFalse();

    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->set('thumbnail', File::fake()->create('malware.php', 1, 'text/plain'))
        ->call('save')
        ->assertHasErrors('thumbnail');
});

it('creates updates and deletes skills', function () {
    Livewire::test(SkillsManager::class)
        ->call('create')
        ->set('name', 'Redis')
        ->set('category', SkillCategory::DatabasesAndDevops->value)
        ->set('proficiency', 'Advanced')
        ->set('sortOrder', 99)
        ->call('save')
        ->assertHasNoErrors();

    $skill = Skill::where('name', 'Redis')->firstOrFail();
    expect($skill->category)->toBe(SkillCategory::DatabasesAndDevops->value);

    Livewire::test(SkillsManager::class)
        ->call('edit', $skill->id)
        ->set('name', 'Redis Queues')
        ->call('save')
        ->assertHasNoErrors();

    expect(Skill::findOrFail($skill->id)->name)->toBe('Redis Queues');

    Livewire::test(SkillsManager::class)->call('delete', $skill->id);
    expect(Skill::where('name', 'Redis Queues')->exists())->toBeFalse();
});

it('creates skills and projects with brand-new categories and lists them afterwards', function () {
    Livewire::test(SkillsManager::class)
        ->call('create')
        ->assertSee('list="s-category-options"', false)
        ->set('name', 'GraphQL Federation')
        ->set('category', '  API Design  ')
        ->set('sortOrder', 5)
        ->call('save')
        ->assertHasNoErrors();

    $skill = Skill::where('name', 'GraphQL Federation')->firstOrFail();
    expect($skill->category)->toBe('API Design');

    Livewire::test(SkillsManager::class)
        ->call('create')
        ->assertSee('<option value="API Design">', false)
        ->call('cancel');

    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->assertSee('list="p-category-options"', false)
        ->set('title', 'Treasury Reconciliation Hub')
        ->set('slug', 'treasury-reconciliation-hub')
        ->set('category', 'Fintech')
        ->set('shortSummary', 'A reconciliation dashboard for finance teams.')
        ->set('caseStudyMarkdown', "## Problem\n\nManual reconciliation was slow and error prone.\n\n## Impact\n\nClosing time fell by half.")
        ->set('techStackInput', 'Laravel 13, MySQL')
        ->set('sortOrder', 4)
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::where('slug', 'treasury-reconciliation-hub')->firstOrFail();
    expect($project->category)->toBe('Fintech');

    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->assertSee('<option value="Fintech">', false)
        ->call('cancel');

    Livewire::test(ProjectsShowcase::class)
        ->assertSee('Fintech')
        ->call('setCategory', 'Fintech')
        ->assertSet('category', 'Fintech')
        ->assertSee('Treasury Reconciliation Hub')
        ->assertDontSee('eHealth Online Appointment Platform');
});

it('creates current experience entries and parses highlights', function () {
    Livewire::test(ExperienceManager::class)
        ->call('create')
        ->set('role', 'Principal Laravel Engineer')
        ->set('company', 'Health Systems Ltd')
        ->set('location', 'Remote / Tunisia')
        ->set('startDate', '2024-01-01')
        ->set('isCurrent', true)
        ->set('highlightsInput', "Led architecture reviews.\nReduced queue latency by 20%.")
        ->set('sortOrder', 0)
        ->call('save')
        ->assertHasNoErrors();

    $experience = Experience::where('role', 'Principal Laravel Engineer')->firstOrFail();

    expect($experience->highlights)->toBe([
        'Led architecture reviews.',
        'Reduced queue latency by 20%.',
    ])->and($experience->end_date)->toBeNull()
        ->and($experience->periodLabel())->toBe('Jan 2024 – Present');

    Livewire::test(ExperienceManager::class)->call('delete', $experience->id);
    expect(Experience::where('role', 'Principal Laravel Engineer')->exists())->toBeFalse();
});

it('updates public profile settings', function () {
    Livewire::test(ProfileSettings::class)
        ->set('headline', 'Senior Laravel Full Stack Developer')
        ->set('email', 'anis.aw0096@gmail.com')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved', true);

    expect(Profile::firstOrFail()->headline)->toBe('Senior Laravel Full Stack Developer');

    Livewire::test(ProfileSettings::class)
        ->set('email', 'invalid-email')
        ->call('save')
        ->assertHasErrors('email');
});

it('filters reads deletes messages and refreshes the unread badge', function () {
    $unread = ContactMessage::unread()->firstOrFail();

    Livewire::test(UnreadBadge::class)->assertSee('1 unread messages', false);

    Livewire::test(MessagesInbox::class)
        ->call('setFilter', 'unread')
        ->assertSee($unread->subject)
        ->assertDontSee('Freelance collaboration')
        ->call('markRead', $unread->id)
        ->assertHasNoErrors();

    expect(ContactMessage::findOrFail($unread->id)->is_read)->toBeTrue();

    Livewire::test(UnreadBadge::class)->assertDontSee('unread messages');

    Livewire::test(MessagesInbox::class)
        ->set('search', 'Freelance')
        ->assertSee('Freelance collaboration')
        ->call('delete', ContactMessage::where('subject', 'Freelance collaboration')->firstOrFail()->id);

    expect(ContactMessage::where('subject', 'Freelance collaboration')->exists())->toBeFalse();
});

it('marks every unread message as read', function () {
    Livewire::test(MessagesInbox::class)->call('markAllRead');

    expect(ContactMessage::unread()->count())->toBe(0);
});
