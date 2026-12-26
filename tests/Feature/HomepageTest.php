<?php

declare(strict_types=1);
use App\Enums\ProjectCategory;
use App\Models\Project;

it('renders the seeded portfolio with SEO and accessibility metadata', function () {
    $this->seed();

    $this->get('/')
        ->assertOk()
        ->assertSee('Anis Awadi')
        ->assertSee('Laravel Full Stack Developer')
        ->assertSee('Jendouba, Tunisia')
        ->assertSee('+216 25 219 853')
        ->assertSee('anis.aw0096@gmail.com')
        ->assertSee('https://github.com/anis096-dev', false)
        ->assertSee('Skip to content')
        ->assertSee('og:title', false)
        ->assertSee('canonical', false)
        ->assertSee('99.9%')
        ->assertSee('80%+');
});

it('displays seeded skills, experience, education and featured projects', function () {
    $this->seed();

    $this->get('/')
        ->assertSee('TALL Stack &amp; Backend', false)
        ->assertSee('Databases &amp; DevOps', false)
        ->assertSee('AI-Assisted Workflows')
        ->assertSee('PHP 8.4+')
        ->assertSee('Livewire 4')
        ->assertSee('Claude Code')
        ->assertSee('Laravel Full Stack Developer (Freelance)')
        ->assertSee('Orange Developer Center')
        ->assertSee('Master&#039;s Degree in Embedded Systems &amp; Medical Information Treatment', false)
        ->assertSee('Higher Institute of Medical Technologies of Tunis')
        ->assertSee('eHealth Online Appointment Platform')
        ->assertSee('Full-Stack E-Commerce Platform')
        ->assertSee('Developer Portfolio &amp; Dynamic CMS', false);
});

it('renders a case study with its markdown content and metadata', function () {
    $this->seed();

    Project::factory()->create([
        'title' => 'Clinic Analytics Portal',
        'slug' => 'clinic-analytics-portal',
        'category' => ProjectCategory::HealthIt->value,
    ]);

    $this->get('/projects/ehealth-online-appointment-platform')
        ->assertOk()
        ->assertSee('eHealth Online Appointment Platform')
        ->assertSee('Problem')
        ->assertSee('Architecture')
        ->assertSee('Impact')
        ->assertSee('99.9% platform uptime')
        ->assertSee('article', false)
        ->assertSee('More in Health IT');
});

it('returns a 404 for an unknown project slug', function () {
    $this->seed();

    $this->get('/projects/does-not-exist')->assertNotFound();
});

it('hides admin routes from anonymous visitors behind the login redirect', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->get('/admin/messages')->assertRedirect('/login');
});
