<?php

namespace App\Http\Resources\API\FAQ;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FaqResource extends JsonResource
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
            'topic'       => $this->topic_key,
            'topic_label' => $this->topic_label,
            'is_featured' => (bool) $this->is_featured,
            'question'    => $this->question, // Accessor handles localization
            'answer'      => $this->answer,   // Accessor handles localization
            'actions'     => $this->actions,
            'terms'       => $this->terms,
            'sort_order'  => $this->sort_order,
        ];
    }
}
