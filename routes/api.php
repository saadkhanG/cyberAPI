<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseCategoryController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('categories', [CourseCategoryController::class, 'index']);
    Route::get('categories/{category}', [CourseCategoryController::class, 'show'])->whereNumber('category');

    Route::get('courses', [CourseController::class, 'index']);
    Route::get('courses/{course}', [CourseController::class, 'show'])->whereNumber('course');
});

// Video players cannot reliably send an Authorization header, so these use signed URLs.
// The links are only handed out by the authenticated endpoints above.
Route::middleware('signed')->group(function () {
    Route::get('media/courses/{course}/video', [VideoController::class, 'course'])->name('media.course-video');
    Route::get('media/lessons/{lesson}/video', [VideoController::class, 'lesson'])->name('media.lesson-video');
});
