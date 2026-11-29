<?php

declare(strict_types=1);

use App\Livewire\ProjectsShowcase;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
});

it('shows all projects with category filters by default', function () {
    Livewire::test(ProjectsShowcase::class)
        ->assertSee('eHealth Online Appointment Platform')
        ->assertSee('Full-Stack E-Commerce Platform')
        ->assertSee('Developer Portfolio & Dynamic CMS')
        ->assertSet('category', 'All');
});

it('filters projects by category', function () {
    Livewire::test(ProjectsShowcase::class)
        ->call('setCategory', 'Health IT')
        ->assertSet('category', 'Health IT')
        ->assertSee('eHealth Online Appointment Platform')
        ->assertDontSee('Full-Stack E-Commerce Platform')
        ->assertDontSee('Developer Portfolio & Dynamic CMS');
});

it('searches project titles summaries and tech stacks', function () {
    Livewire::test(ProjectsShowcase::class)
        ->set('search', 'Stripe')
        ->assertSee('Full-Stack E-Commerce Platform')
        ->assertDontSee('eHealth Online Appointment Platform');

    Livewire::test(ProjectsShowcase::class)
        ->set('search', 'appointment')
        ->assertSee('eHealth Online Appointment Platform')
        ->assertDontSee('Full-Stack E-Commerce Platform');
});

it('shows an empty state and clears filters', function () {
    Livewire::test(ProjectsShowcase::class)
        ->set('search', 'zzzz-no-match')
        ->assertSee('No matching projects')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSet('category', 'All')
        ->assertSee('eHealth Online Appointment Platform');
});

it('ignores unknown categories', function () {
    Livewire::test(ProjectsShowcase::class)
        ->call('setCategory', 'Invalid')
        ->assertSet('category', 'All');
});
