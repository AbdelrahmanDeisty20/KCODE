<?php

namespace App\Http\Resources\API\INGREDIENT;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IngredientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'slug'        => $this->slug,
            'name'        => $this->name,
            'name_ar'     => $this->name_ar,
            'name_en'     => $this->name_en,
            'query'       => $this->query,
            'description' => $this->description,
            'sort_order'  => (int) $this->sort_order,
        ];
    }
}
