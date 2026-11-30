<?php

declare(strict_types=1);

namespace Database\Seeders;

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
use App\Models\User;
use App\Support\DemoAdmin;
use App\Support\ProjectImageStorage;
use App\Support\ProjectMockups;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Anis Awadi',
            'email' => 'anis.aw0096@gmail.com',
            'password' => Hash::make('password'),
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        // Recruiter sandbox account. It uses the same verified admin rights on
        // localhost, while static hosting only ever sees the client-side demo.
        User::factory()->create([
            'name' => 'Recruiter Demo',
            'email' => DemoAdmin::EMAIL,
            'password' => Hash::make(DemoAdmin::PASSWORD),
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        $profile = Profile::create([
            'full_name' => 'Anis Awadi',
            'headline' => 'Laravel Full Stack Developer | Health IT & eHealth Specialist',
            'bio' => 'Full stack engineer with 4+ years of experience designing secure, high-traffic web platforms for health IT, e-commerce and SaaS. I specialise in the TALL stack, relational data modelling, RESTful integrations and test-driven delivery. My work focuses on measurable outcomes: 99.9% uptime, 45% lower response latency and 80%+ automated test coverage.',
            'location' => 'Jendouba, Tunisia',
            'email' => 'anis.aw0096@gmail.com',
            'phone' => '+216 25 219 853',
            'github_url' => 'https://github.com/anis096-dev',
            'linkedin_url' => 'https://www.linkedin.com/in/anis-awadi/',
            'availability_status' => AvailabilityStatus::OpenToWork->value,
        ]);

        $this->seedSkills($profile);
        $this->seedExperience($profile);
        $this->seedProjects($profile, $admin->id);
        $this->seedEducation($profile);
        $this->seedSampleMessages();
    }

    private function seedSkills(Profile $profile): void
    {
        $skills = [
            SkillCategory::TallAndBackend->value => [
                'PHP 8.4+', 'Laravel 13', 'Livewire 4', 'Alpine.js 3.16+', 'Tailwind CSS v4',
                'Blade', 'Eloquent ORM', 'RESTful APIs', 'Queues & Horizon', 'Pest / PHPUnit',
            ],
            SkillCategory::DatabasesAndDevops->value => [
                'MySQL', 'Query Optimization', 'Database Indexing', 'AWS', 'Docker', 'Git',
                'GitHub Actions (CI/CD)', 'Linux/UNIX', 'Nginx', 'SOLID / OOP', 'Agile',
            ],
            SkillCategory::AiAssistedWorkflows->value => [
                'Claude Code', 'Anthropic API', 'OpenCode', 'OpenAI APIs',
                'Prompt Engineering', 'AI-Assisted Refactoring',
            ],
        ];

        $order = 1;

        foreach ($skills as $category => $names) {
            foreach ($names as $name) {
                Skill::create([
                    'profile_id' => $profile->id,
                    'name' => $name,
                    'category' => $category,
                    'sort_order' => $order++,
                ]);
            }
        }
    }

    private function seedExperience(Profile $profile): void
    {
        Experience::create([
            'profile_id' => $profile->id,
            'role' => 'Laravel Full Stack Developer (Freelance)',
            'company' => 'Independent Contractor',
            'location' => 'Remote / Tunisia',
            'start_date' => '2022-01-01',
            'end_date' => null,
            'is_current' => true,
            'highlights' => [
                'Delivered 3+ scalable TALL Stack web apps and SaaS platforms maintained at 99.9% uptime.',
                'Engineered 10+ RESTful APIs and integrations (Stripe, Twilio, OAuth2 SSO, cloud storage), automating client workflows by 40%.',
                'Cut response latency by 45% through SQL indexing, eager loading and queue-based background processing.',
                'Sustained 80%+ test coverage with Pest/PHPUnit across critical business logic.',
            ],
            'sort_order' => 1,
        ]);

        Experience::create([
            'profile_id' => $profile->id,
            'role' => 'Full Stack Developer Trainee',
            'company' => 'Orange Developer Center',
            'location' => 'Tunis, Tunisia',
            'start_date' => '2019-12-01',
            'end_date' => '2020-05-31',
            'is_current' => false,
            'highlights' => [
                'Built responsive TALL Stack modules with Livewire, Alpine.js and Tailwind CSS.',
                'Normalized MySQL schemas and implemented RESTful API integrations in an Agile/Scrum team.',
            ],
            'sort_order' => 2,
        ]);
    }

    private function seedProjects(Profile $profile, int $userId): void
    {
        $projects = [
            [
                'title' => 'eHealth Online Appointment Platform',
                'slug' => 'ehealth-online-appointment-platform',
                'category' => ProjectCategory::HealthIt,
                'short_summary' => 'A secure teleconsultation and appointment platform with role-based access, encrypted patient data and automated multi-channel reminders.',
                'case_study_markdown' => <<<'MD'
## Problem

Clinics were coordinating appointments by phone and paper registers, causing double bookings, missed visits and manual reminder calls. Patient records were shared over unencrypted channels, and there was no single source of truth for availability across practitioners.

## Architecture

- **Domain layer:** Laravel 13 with policy-driven RBAC for patients, practitioners and administrators; sensitive patient fields encrypted at rest with Laravel's encryption service.
- **Interface:** Livewire 4 components and Alpine.js for a reactive booking calendar, slot selection and teleconsultation room, styled with Tailwind CSS v4.
- **Data:** Normalized MySQL schema with composite indexes on `(practitioner_id, starts_at)` and `(patient_id, status)` to keep calendar queries fast as volume grows.
- **Integrations:** RESTful APIs for teleconsultation video sessions, calendar sync, and Twilio SMS plus queued email reminders.
- **Quality:** Pest feature tests around booking conflicts, authorization boundaries and notification dispatch; 80%+ coverage on appointment logic.

## Impact

- 99.9% platform uptime across the first year of clinic use.
- 40% reduction in administrative scheduling effort through automated reminders and calendar sync.
- 45% lower median response latency after query optimization, eager loading and queue offloading.
MD,
                'tech_stack' => ['PHP 8+', 'Laravel', 'Livewire', 'Alpine.js', 'Tailwind CSS', 'MySQL', 'RESTful APIs'],
                'github_url' => 'https://github.com/anis096-dev/ehealth-appointment-platform',
                'live_demo_url' => null,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Full-Stack E-Commerce Platform',
                'slug' => 'full-stack-e-commerce-platform',
                'category' => ProjectCategory::ECommerce,
                'short_summary' => 'A conversion-focused storefront with live filtering, a reactive cart, Stripe checkout and an operations panel for orders and discounts.',
                'case_study_markdown' => <<<'MD'
## Problem

The client's previous catalog required full page reloads for every filter change, stock was tracked in spreadsheets, and order discounts were applied manually at checkout, leading to revenue leakage and slow fulfilment.

## Architecture

- **Storefront:** Livewire 4 filtering and cart components with debounced search, Alpine.js transitions and Tailwind CSS v4 design tokens.
- **Payments:** Stripe Checkout webhooks verified with signatures, idempotent order creation and queued confirmation emails.
- **Data:** MySQL inventory and order tables with foreign keys, unique SKU indexes and row-level locking during stock decrement.
- **Admin:** Authenticated dashboard for catalogue, orders, refunds and time-boxed discount rules, protected by policies.
- **Tests:** Pest coverage for cart totals, discount stacking rules, webhook idempotency and stock contention.

## Impact

- 40% faster product discovery after replacing reload-based filters with live updates.
- 45% lower response latency under peak traffic through indexed queries and queued jobs.
- 80%+ automated test coverage, reducing checkout regression defects before release.
MD,
                'tech_stack' => ['PHP 8+', 'Laravel', 'Livewire', 'Alpine.js', 'Tailwind CSS', 'MySQL', 'Stripe API'],
                'github_url' => 'https://github.com/anis096-dev/ecommerce-platform',
                'live_demo_url' => null,
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Developer Portfolio & Dynamic CMS',
                'slug' => 'developer-portfolio-dynamic-cms',
                'category' => ProjectCategory::CmsAndSaas,
                'short_summary' => 'A TALL-stack portfolio backed by an authenticated CMS for case studies, skills, experience, contact messages and a static GitHub Pages export.',
                'case_study_markdown' => <<<'MD'
## Problem

A static CV could not communicate the depth of engineering work, and every content change required a manual deployment. The portfolio needed to stay fast and indexable while giving the owner a safe way to publish case studies and moderate inquiries.

## Architecture

- **Public surface:** Server-rendered Blade sections for SEO, plus Livewire 4 islands for debounced project filtering and a validated contact form.
- **CMS:** Policy-protected `/admin` area with CRUD for projects, skills, experience, profile settings and a contact inbox with unread counters.
- **Data:** Normalized SQLite/MySQL-compatible schema with enum-backed columns, JSON arrays for tech stacks and highlights, and indexed slugs/categories.
- **Security:** Honeypot, per-IP `RateLimiter`, queued notifications, upload MIME validation and strict authorization policies.
- **Delivery:** GitHub Actions runs Pint and Pest, then `spatie/laravel-export` emits static HTML/CSS/JS for GitHub Pages.

## Impact

- 80%+ Pest coverage across public rendering, Livewire filtering, contact validation and admin CRUD.
- Zero-downtime content updates through the CMS instead of manual code deployments.
- A single codebase that runs locally on SQLite and deploys to MySQL or static hosting.
MD,
                'tech_stack' => ['PHP 8+', 'Laravel 13', 'Livewire 4', 'Alpine.js', 'Tailwind CSS v4', 'MySQL'],
                'github_url' => 'https://github.com/anis096-dev/anis096-dev.github.io',
                'live_demo_url' => 'https://anis096-dev.github.io',
                'is_featured' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($projects as $project) {
            $record = Project::create(array_merge($project, [
                'profile_id' => $profile->id,
                'user_id' => $userId,
                'category' => $project['category']->value,
            ]));

            $this->attachProjectVisuals($record);
        }
    }

    /**
     * Give every seeded project a cover and a two-slide gallery. Custom images
     * uploaded through the CMS always win; generated mockups are only created
     * when the project directory has no custom imagery at all.
     */
    private function attachProjectVisuals(Project $project): void
    {
        if ($project->thumbnail_path || $project->gallery_images) {
            return;
        }

        $files = ProjectImageStorage::filesIn($project->slug);
        $customFiles = array_values(array_filter(
            $files,
            fn (string $path): bool => ! ProjectMockups::isGeneratedPath($path),
        ));

        if ($customFiles !== []) {
            $project->update([
                'thumbnail_path' => array_shift($customFiles),
                'gallery_images' => array_values($customFiles),
            ]);

            return;
        }

        $generatedFiles = ProjectMockups::ensureGenerated($project->slug);

        if ($generatedFiles === []) {
            return;
        }

        $project->update([
            'thumbnail_path' => array_shift($generatedFiles),
            'gallery_images' => array_values($generatedFiles),
        ]);
    }

    private function seedEducation(Profile $profile): void
    {
        $records = [
            [
                'degree' => "Master's Degree in Embedded Systems & Medical Information Treatment",
                'institution' => 'Higher Institute of Medical Technologies of Tunis',
                'period_label' => 'Sep 2019 – Dec 2021',
                'details' => 'Medical information systems, embedded architectures, health data interoperability and signal processing.',
                'type' => EducationType::Degree,
                'sort_order' => 1,
            ],
            [
                'degree' => 'Full Stack Web Development & Scrum Practice',
                'institution' => 'Orange Developer Center',
                'period_label' => '2019 – 2020',
                'details' => 'TALL Stack development, REST APIs, relational modelling and Agile/Scrum delivery.',
                'type' => EducationType::Certification,
                'sort_order' => 2,
            ],
            [
                'degree' => 'Business Creation & Entrepreneurship',
                'institution' => 'ANETI',
                'period_label' => '2022',
                'details' => 'Business planning, lean validation and entrepreneurship fundamentals.',
                'type' => EducationType::Certification,
                'sort_order' => 3,
            ],
        ];

        foreach ($records as $record) {
            Education::create(array_merge($record, [
                'profile_id' => $profile->id,
                'type' => $record['type']->value,
            ]));
        }
    }

    private function seedSampleMessages(): void
    {
        ContactMessage::create([
            'name' => 'Sofia Ben Ammar',
            'email' => 'sofia@example.com',
            'subject' => 'Teleconsultation platform inquiry',
            'message' => 'Hello Anis, we are a clinic network looking for a secure appointment platform. Could we schedule a discovery call next week?',
            'is_read' => false,
            'ip_address' => '127.0.0.1',
        ]);

        ContactMessage::create([
            'name' => 'Karim Trabelsi',
            'email' => 'karim@example.com',
            'subject' => 'Freelance collaboration',
            'message' => 'I enjoyed your case studies. Would you be available to help us modernize our Laravel dashboard?',
            'is_read' => true,
            'ip_address' => '127.0.0.1',
        ]);
    }
}
