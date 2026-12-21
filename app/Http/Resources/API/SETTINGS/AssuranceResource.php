<?php

namespace App\Http\Resources\API\SETTINGS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssuranceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'    => $this['id'] ?? null,
            'title' => $this['title'] ?? null,
            'icon'  => $this['icon'] ?? null,
            'text'  => $this['text'] ?? null,
        ];
    }
}
