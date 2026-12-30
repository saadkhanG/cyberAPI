<?php

namespace App\Models;

use App\Models\Concerns\HasVideo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasVideo;

    protected $fillable = [
        'course_category_id',
        'name',
        'description',
        'image',
        'video_path',
        'video_url',
        'is_published',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    /** The course outline, in display order. */
    public function lessons(): HasMany
    {
        return $this->hasMany(CourseLesson::class)->orderBy('sort_order')->orderBy('id');
    }

    /** What the mobile app is allowed to see: published courses in active categories. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    protected function videoRouteName(): string
    {
        return 'media.course-video';
    }
}
