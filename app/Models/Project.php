<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectCategory;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'profile_id',
    'user_id',
    'title',
    'slug',
    'category',
    'short_summary',
    'case_study_markdown',
    'tech_stack',
    'github_url',
    'live_demo_url',
    'thumbnail_path',
    'is_featured',
    'sort_order',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ProjectCategory::class,
            'tech_stack' => 'array',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeByCategory(Builder $query, ?ProjectCategory $category): Builder
    {
        return $category ? $query->where('category', $category->value) : $query;
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term || trim($term) === '') {
            return $query;
        }

        $needle = '%'.Str::lower(trim($term)).'%';

        return $query->where(function (Builder $query) use ($needle): void {
            $query->whereRaw('LOWER(title) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(short_summary) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(tech_stack) LIKE ?', [$needle]);
        });
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('is_featured')->orderBy('title');
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path ? Storage::disk('public')->url($this->thumbnail_path) : null;
    }

    public function renderedCaseStudy(): string
    {
        return Str::markdown($this->case_study_markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
