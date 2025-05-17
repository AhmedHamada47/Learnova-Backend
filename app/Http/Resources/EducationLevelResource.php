<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EducationLevelResource extends JsonResource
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
            'code' => $this->code,
            'color' => $this->color,
            'educational_category_id' => $this->educational_category_id,
            'category' => [
                'id' => $this->whenLoaded('category', function() {
                    return $this->category->id ?? null;
                }),
                'name' => $this->whenLoaded('category', function() {
                    return $this->category->name ?? null;
                }),
            ],
        ];
    }
}
