<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $courses = Course::visible()
            ->with('category')
            ->withCount('lessons')
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('course_category_id', $id))
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where('name', 'like', "%{$term}%"))
            ->latest()
            ->latest('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return CourseResource::collection($courses);
    }

    public function show(int $course): CourseResource
    {
        return new CourseResource(
            Course::visible()->with(['category', 'lessons'])->withCount('lessons')->findOrFail($course)
        );
    }
}
