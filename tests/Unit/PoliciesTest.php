<?php

declare(strict_types=1);

use App\Models\ContactMessage;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Policies\ContactMessagePolicy;
use App\Policies\EducationPolicy;
use App\Policies\ExperiencePolicy;
use App\Policies\ProfilePolicy;
use App\Policies\ProjectPolicy;
use App\Policies\SkillPolicy;
use Illuminate\Foundation\Auth\Access\Authorizable;

$policies = [
    [ProjectPolicy::class, Project::class],
    [SkillPolicy::class, Skill::class],
    [ExperiencePolicy::class, Experience::class],
    [EducationPolicy::class, Education::class],
    [ProfilePolicy::class, Profile::class],
    [ContactMessagePolicy::class, ContactMessage::class],
];

it('grants every cms ability to administrators', function (string $policyClass) {
    $policy = new $policyClass;
    $admin = new User(['is_admin' => true]);

    foreach (['viewAny', 'create', 'update', 'delete'] as $ability) {
        expect($policy->before($admin, $ability))->toBeTrue();
    }
})->with(array_column($policies, 0));

it('denies every cms ability to non-administrators', function (string $policyClass) {
    $policy = new $policyClass;
    $user = new User(['is_admin' => false]);

    foreach (['viewAny', 'create', 'update', 'delete'] as $ability) {
        expect($policy->before($user, $ability))->toBeNull();
    }
})->with(array_column($policies, 0));

it('returns false from explicit abilities for non-administrators', function () {
    $project = new Project;
    $user = new User(['is_admin' => false]);

    $policy = new ProjectPolicy;

    expect($policy->viewAny($user))->toBeFalse()
        ->and($policy->view($user, $project))->toBeFalse()
        ->and($policy->create($user))->toBeFalse()
        ->and($policy->update($user, $project))->toBeFalse()
        ->and($policy->delete($user, $project))->toBeFalse();
});

it('uses laravel gate discovery for the project policy', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);
    $outsider = User::factory()->create(['is_admin' => false, 'email_verified_at' => now()]);

    expect($admin->can('viewAny', Project::class))->toBeTrue()
        ->and($outsider->can('viewAny', Project::class))->toBeFalse();
});

it('uses laravel gate discovery for the education policy', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);
    $outsider = User::factory()->create(['is_admin' => false, 'email_verified_at' => now()]);

    expect($admin->can('viewAny', Education::class))->toBeTrue()
        ->and($outsider->can('viewAny', Education::class))->toBeFalse();
});

it('confirms the user model supports authorization checks', function () {
    expect(class_uses_recursive(User::class))->toContain(Authorizable::class);
});
