<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Only include the specific fields requested and exclude timestamps and relationships
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'color' => $this->color,
            'educational_level_id' => $this->educational_level_id,
            'educational_department_id' => $this->educational_department_id,
            'image' => $this->image,
        ];
    }
}
