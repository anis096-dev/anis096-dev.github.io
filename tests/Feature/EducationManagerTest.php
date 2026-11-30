<?php

declare(strict_types=1);

use App\Enums\EducationType;
use App\Livewire\Admin\EducationManager;
use App\Models\Education;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
});

it('redirects guests away from the education manager', function () {
    $this->get(route('admin.educations'))->assertRedirect(route('login'));
});

it('forbids authenticated non-administrators from the education manager', function () {
    $this->actingAs(regularUser())
        ->get(route('admin.educations'))
        ->assertForbidden();
});

it('lets an administrator view the education and certification records', function () {
    $this->actingAs(adminUser());

    $this->get(route('admin.educations'))
        ->assertOk()
        ->assertSee('Education')
        ->assertSee('Higher Institute of Medical Technologies of Tunis')
        ->assertSee('Sep 2019 – Dec 2021')
        ->assertSee('Degree')
        ->assertSee('Certification');
});

it('creates updates and deletes education and certification records', function () {
    $this->actingAs(adminUser());

    Livewire::test(EducationManager::class)
        ->call('create')
        ->set('degree', 'MSc Health Informatics')
        ->set('institution', 'University of Tunis')
        ->set('periodLabel', 'Sep 2019 – Dec 2021')
        ->set('type', EducationType::Degree->value)
        ->set('details', 'Health data interoperability and signal processing.')
        ->set('sortOrder', 1)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Education saved successfully.');

    $education = Education::where('degree', 'MSc Health Informatics')->firstOrFail();

    expect($education->institution)->toBe('University of Tunis')
        ->and($education->period_label)->toBe('Sep 2019 – Dec 2021')
        ->and($education->type)->toBe(EducationType::Degree)
        ->and($education->details)->toBe('Health data interoperability and signal processing.')
        ->and($education->sort_order)->toBe(1);

    Livewire::test(EducationManager::class)
        ->call('edit', $education->id)
        ->assertSet('degree', 'MSc Health Informatics')
        ->assertSet('periodLabel', 'Sep 2019 – Dec 2021')
        ->set('degree', 'Health Data Interoperability Certificate')
        ->set('type', EducationType::Certification->value)
        ->set('details', 'Certified health data specialist.')
        ->set('sortOrder', 2)
        ->call('save')
        ->assertHasNoErrors();

    expect($education->refresh()->degree)->toBe('Health Data Interoperability Certificate')
        ->and($education->type)->toBe(EducationType::Certification)
        ->and($education->details)->toBe('Certified health data specialist.')
        ->and($education->sort_order)->toBe(2);

    Livewire::test(EducationManager::class)
        ->call('delete', $education->id)
        ->assertSee('Education deleted successfully.');

    expect(Education::whereKey($education->id)->exists())->toBeFalse();
});

it('validates education fields before saving', function () {
    $this->actingAs(adminUser());

    Livewire::test(EducationManager::class)
        ->call('create')
        ->set('degree', '')
        ->set('institution', '')
        ->set('periodLabel', '')
        ->set('type', 'diploma')
        ->set('sortOrder', -1)
        ->call('save')
        ->assertHasErrors([
            'degree' => 'required',
            'institution' => 'required',
            'periodLabel' => 'required',
            'type' => 'in',
            'sortOrder' => 'min',
        ]);

    expect(Education::where('degree', '')->exists())->toBeFalse();
});

it('lists education records by sort order', function () {
    $this->actingAs(adminUser());

    Education::query()->delete();
    Education::factory()->create(['degree' => 'Zeta Degree', 'sort_order' => 5]);
    Education::factory()->create(['degree' => 'Alpha Degree', 'sort_order' => 1]);

    $html = Livewire::test(EducationManager::class)->html();

    expect(Education::ordered()->pluck('degree')->all())->toBe(['Alpha Degree', 'Zeta Degree'])
        ->and(strpos($html, 'Alpha Degree'))->toBeLessThan(strpos($html, 'Zeta Degree'));
});
