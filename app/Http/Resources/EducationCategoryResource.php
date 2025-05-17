<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class EducationCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Only include the specific fields, exclude timestamps
        return [
            'id' => $this->id,
            'name' => $this->name,
            'levels' => $this->whenLoaded('levels', function() {
                return EducationLevelResource::collection($this->levels);
            }),
        ];
    }
}
