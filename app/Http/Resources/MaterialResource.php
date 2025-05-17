<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialResource extends JsonResource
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
            'text' => $this->text,
            'course' => [
                'name' => $this->course->name,
                'code' => $this->course->code,
                'color' => $this->course->color,
            ],
            'user' => [
                'name' => $this->user->name,
            ],
            // Add media URLs based on the type
            'media_url' => $this->getMediaUrl(),
            'duration_in_seconds' => $this->duration_in_seconds,
            'number_of_pages' => $this->number_of_pages,
            'external_url' => $this->external_url,
        ];
    }

    /**
     * Get the appropriate media URL based on material type
     */
    private function getMediaUrl()
    {
        switch ($this->type) {
            case 'Pdf':
                return $this->document;
            case 'Audio':
                return $this->audio;
            case 'Image':
                return $this->image;
            case 'YoutubeVideo':
                return $this->external_url;
            default:
                return null;
        }
    }
}
