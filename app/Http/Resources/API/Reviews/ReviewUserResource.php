<?php

namespace App\Http\Resources\API\Reviews;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'name'  => $isAr ? ($this->name ?: $this->name_en) : ($this->name_en ?: $this->name),
            'image' => $this->image_path,
            'city'  => $isAr ? ($this->city ?: $this->city_en) : ($this->city_en ?: $this->city),
        ];
    }
}
