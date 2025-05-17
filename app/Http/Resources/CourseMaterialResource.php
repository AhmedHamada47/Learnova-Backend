<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseMaterialResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'duration_in_seconds' => $this->duration_in_seconds,
            'number_of_pages' => $this->number_of_pages,
            'course' => [
                'name' => $this->whenLoaded('course', function () {
                    return $this->course->name ?? null;
                }),
                'code' => $this->whenLoaded('course', function () {
                    return $this->course->code ?? null;
                }),
                'color' => $this->whenLoaded('course', function () {
                    return $this->course->color ?? null;
                }),
            ],
            'user' => [
                'name' => $this->whenLoaded('user', function () {
                    return $this->user->name ?? null;
                }),
            ],
            'course_idea' => $this->whenLoaded('courseIdea', function () {
                return [
                    'id' => $this->courseIdea->id,
                    'name' => $this->courseIdea->name,
                    'description' => $this->courseIdea->description,
                ];
            }),
            // Add media URLs based on type
            'media_url' => $this->getMediaUrl(),
        ];
    }

    /**
     * Get the media URL based on the material type
     *
     * @return string|null
     */
    protected function getMediaUrl()
    {
        try {
            switch ($this->type) {
                case 'Pdf':
                    return $this->document;
                case 'Audio':
                    return $this->audio;
                case 'Image':
                    return $this->image;
                case 'YoutubeVideo':
                    // For YouTube, we directly set media_url in the controller
                    return $this->media_url ?? $this->external_url;
                case 'Text':
                    return null; // No URL needed for text content
                default:
                    return $this->external_url;
            }
        } catch (\Exception $e) {
            return null;
        }
    }
}
