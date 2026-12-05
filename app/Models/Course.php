<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'level', 'badge', 'rating', 'fish_type', 'title', 'slug', 'short_description', 'card_text', 'buy_box_note', 'description', 'thumbnail_path',
    'price', 'compare_at_price', 'status', 'published_at', 'seo_title', 'meta_description', 'meta_keywords', 'og_image_path', 'noindex',
])]
class Course extends Model
{
    use HasFactory, HasSlug;

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'rating' => 'float',
            'compare_at_price' => 'integer',
            'status' => CourseStatus::class,
            'published_at' => 'datetime',
            'noindex' => 'boolean',
        ];
    }

    public function ogImageUrl(): ?string
    {
        return $this->og_image_path ? Storage::disk('public')->url($this->og_image_path) : null;
    }

    public function slugSourceColumn(): string
    {
        return 'title';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function segments(): HasMany
    {
        return $this->hasMany(CourseSegment::class)->orderBy('sort_order')->orderBy('id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class)->orderBy('sort_order')->orderBy('id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function discountPercent(): int
    {
        if (! $this->compare_at_price || $this->compare_at_price <= $this->price) {
            return 0;
        }

        return (int) round(100 - $this->price * 100 / $this->compare_at_price);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CourseStatus::Published);
    }
}
