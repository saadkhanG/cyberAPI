<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => Storage::disk('public')->url($this->image),
            'video' => $this->videoPayload(),
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'lessons_count' => $this->whenCounted('lessons'),
            // Only present on the single-course endpoint.
            'outline' => CourseLessonResource::collection($this->whenLoaded('lessons')),
        ];
    }
}
