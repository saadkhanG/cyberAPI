<?php

namespace App\Models;

use App\Models\Concerns\HasVideo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseLesson extends Model
{
    use HasVideo;

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'video_path',
        'video_url',
        'duration_minutes',
        'sort_order',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    protected function videoRouteName(): string
    {
        return 'media.lesson-video';
    }
}
