<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;

final class DemoAdmin
{
    public const EMAIL = 'demo@anis096.dev';

    public const PASSWORD = 'demo1234';

    public const SESSION_MINUTES = 10;

    /**
     * Build the immutable CMS snapshot embedded in the exported demo pages.
     *
     * @return array{projects: array<int, array<string, mixed>>, skills: array<int, array<string, mixed>>, experiences: array<int, array<string, mixed>>, educations: array<int, array<string, mixed>>, messages: array<int, array<string, mixed>>}
     */
    public static function snapshot(): array
    {
        return [
            'projects' => Project::query()->ordered()->get()->map(static fn (Project $project): array => [
                'id' => $project->id,
                'title' => $project->title,
                'slug' => $project->slug,
                'category' => $project->category?->value ?? (string) $project->category,
                'short_summary' => $project->short_summary,
                'case_study_markdown' => $project->case_study_markdown,
                'tech_stack' => $project->tech_stack ?? [],
                'thumbnail' => $project->thumbnailUrl(),
                'gallery' => $project->galleryUrls(),
                'is_featured' => (bool) $project->is_featured,
                'sort_order' => (int) $project->sort_order,
            ])->all(),
            'skills' => Skill::query()->ordered()->get()->map(static fn (Skill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->name,
                'category' => $skill->category?->value ?? (string) $skill->category,
                'proficiency' => $skill->proficiency,
                'sort_order' => (int) $skill->sort_order,
            ])->all(),
            'experiences' => Experience::query()->ordered()->get()->map(static fn (Experience $experience): array => [
                'id' => $experience->id,
                'role' => $experience->role,
                'company' => $experience->company,
                'location' => $experience->location,
                'start_date' => $experience->start_date?->format('Y-m-d'),
                'end_date' => $experience->end_date?->format('Y-m-d'),
                'is_current' => (bool) $experience->is_current,
                'highlights' => $experience->highlights ?? [],
                'sort_order' => (int) $experience->sort_order,
            ])->all(),
            'educations' => Education::query()->ordered()->get()->map(static fn (Education $education): array => [
                'id' => $education->id,
                'degree' => $education->degree,
                'institution' => $education->institution,
                'period_label' => $education->period_label,
                'type' => $education->type?->value ?? (string) $education->type,
                'details' => $education->details,
                'sort_order' => (int) $education->sort_order,
            ])->all(),
            'messages' => ContactMessage::query()->recent()->get()->map(static fn (ContactMessage $message): array => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'subject' => $message->subject,
                'message' => $message->message,
                'is_read' => (bool) $message->is_read,
                'created_at' => $message->created_at?->toDateString(),
            ])->all(),
        ];
    }

    public static function isDemoEmail(?string $email): bool
    {
        return $email !== null && strcasecmp($email, self::EMAIL) === 0;
    }

    public static function isDemoUser(?User $user): bool
    {
        return $user !== null && self::isDemoEmail($user->email);
    }
}
