<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EducationType;
use Database\Factories\EducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'profile_id',
    'degree',
    'institution',
    'start_year',
    'end_year',
    'coursework',
    'type',
    'sort_order',
])]
class Education extends Model
{
    /** @use HasFactory<EducationFactory> */
    use HasFactory;

    protected $table = 'educations';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EducationType::class,
            'start_year' => 'integer',
            'end_year' => 'integer',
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
     * @param  Builder<Education>  $query
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('end_year')->orderBy('sort_order');
    }

    /**
     * @param  Builder<Education>  $query
     */
    public function scopeByType(Builder $query, EducationType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    public function yearRange(): string
    {
        return $this->end_year ? "{$this->start_year} – {$this->end_year}" : (string) $this->start_year;
    }
}
