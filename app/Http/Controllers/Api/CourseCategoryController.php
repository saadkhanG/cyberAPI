<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseCategoryResource;
use App\Models\CourseCategory;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseCategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CourseCategoryResource::collection(
            CourseCategory::active()
                ->withCount(['courses' => fn ($query) => $query->where('is_published', true)])
                ->orderBy('name')
                ->get()
        );
    }

    public function show(int $category): CourseCategoryResource
    {
        return new CourseCategoryResource(
            CourseCategory::active()
                ->withCount(['courses' => fn ($query) => $query->where('is_published', true)])
                ->findOrFail($category)
        );
    }
}
