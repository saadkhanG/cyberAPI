<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseLesson;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Streams uploaded videos. Access is granted by the signed, expiring URL. */
class VideoController extends Controller
{
    public function course(Course $course): BinaryFileResponse
    {
        return $this->stream($course->video_path);
    }

    public function lesson(CourseLesson $lesson): BinaryFileResponse
    {
        return $this->stream($lesson->video_path);
    }

    private function stream(?string $path): BinaryFileResponse
    {
        $disk = Storage::disk('local');

        abort_if(blank($path) || ! $disk->exists($path), 404);

        // A file response honours Range requests, which mobile players need for seeking.
        return response()->file($disk->path($path));
    }
}
