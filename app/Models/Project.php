<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CategoryBadge;
use App\Support\ProjectImageStorage;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
    'gallery_images',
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
            'tech_stack' => 'array',
            'gallery_images' => 'array',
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
    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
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
        return ProjectImageStorage::url($this->thumbnail_path);
    }

    /**
     * Clean root-relative URLs for every gallery screenshot.
     *
     * @return array<int, string>
     */
    public function galleryUrls(): array
    {
        return $this->gallery_image_urls;
    }

    public function galleryImageCount(): int
    {
        return count($this->galleryUrls());
    }

    /**
     * @return Attribute<array<int, string>, never>
     */
    public function galleryImageUrls(): Attribute
    {
        return Attribute::get(function (): array {
            $paths = $this->gallery_images;

            if (! is_array($paths)) {
                return [];
            }

            $urls = array_map(
                fn (mixed $path): ?string => is_string($path) ? ProjectImageStorage::url($path) : null,
                $paths,
            );

            return array_values(array_filter($urls, fn (?string $url): bool => $url !== null));
        });
    }

    public function renderedCaseStudy(): string
    {
        return Str::markdown($this->case_study_markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function categoryBadgeClass(): string
    {
        return CategoryBadge::classes($this->category);
    }

    /**
     * Distinct category names currently stored in the database.
     *
     * @return array<int, string>
     */
    public static function categories(): array
    {
        return static::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->map(static fn (mixed $category): string => trim((string) $category))
            ->filter(static fn (string $category): bool => $category !== '')
            ->unique()
            ->values()
            ->all();
    }
}
