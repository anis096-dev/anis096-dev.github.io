<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'company_name',
    'company_summary',
    'job_title',
    'job_description',
    'selected_template',
    'generated_cv_data',
    'cover_letter',
    'status',
])]
class JobApplication extends Model
{
    public const TEMPLATES = [
        'ats-classic' => 'ATS Classic',
        'ats-modern' => 'ATS Modern',
        'ats-compact' => 'ATS Compact',
    ];

    public const STATUSES = [
        'saved' => 'Saved',
        'applied' => 'Applied',
        'interview' => 'Interview',
        'offer' => 'Offer',
        'rejected' => 'Rejected',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generated_cv_data' => 'array',
        ];
    }

    /**
     * @param  Builder<JobApplication>  $query
     */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function templateView(): string
    {
        $template = array_key_exists((string) $this->selected_template, self::TEMPLATES)
            ? $this->selected_template
            : 'ats-classic';

        return "cv-templates.{$template}";
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'applied' => 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/10 dark:text-sky-300',
            'interview' => 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300',
            'offer' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300',
            'rejected' => 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300',
            default => 'bg-zinc-100 text-zinc-700 ring-zinc-600/20 dark:bg-zinc-500/10 dark:text-zinc-300',
        };
    }

    public function hasGeneratedCv(): bool
    {
        return is_array($this->generated_cv_data) && $this->generated_cv_data !== [];
    }

    public function pdfFileName(): string
    {
        $company = Str::slug((string) $this->company_name) ?: 'Company';
        $title = Str::slug((string) $this->job_title) ?: 'Role';

        return "{$company}-{$title}-CV.pdf";
    }

    /**
     * Structured CV data merged with sensible fallbacks so templates always
     * render something useful, even before AI generation runs.
     *
     * @return array<string, mixed>
     */
    public function cvData(): array
    {
        $data = is_array($this->generated_cv_data) ? $this->generated_cv_data : [];

        return [
            'headline' => $data['headline'] ?? null,
            'summary' => $data['summary'] ?? null,
            'matched_skills' => is_array($data['matched_skills'] ?? null) ? $data['matched_skills'] : [],
            'tailored_experiences' => is_array($data['tailored_experiences'] ?? null) ? $data['tailored_experiences'] : [],
            'relevant_projects' => is_array($data['relevant_projects'] ?? null) ? $data['relevant_projects'] : [],
            'education' => is_array($data['education'] ?? null) ? $data['education'] : [],
            'certifications' => is_array($data['certifications'] ?? null) ? $data['certifications'] : [],
            'style' => is_array($data['style'] ?? null) ? $data['style'] : [],
        ];
    }
}
