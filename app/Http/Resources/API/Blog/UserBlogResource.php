<?php

namespace App\Http\Resources\API\Blog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserBlogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isEn = app()->getLocale() === 'en';
        $name = $this->name;

        if ($isEn) {
            if (!empty($this->name_en)) {
                $name = $this->name_en;
            } elseif (empty($name) || in_array(trim($name), ['Blog Author', 'فريق KCODE'], true)) {
                $name = 'By KCODE';
            }
        } elseif (empty($name) || $name === 'Blog Author') {
            $name = 'فريق KCODE';
        }

        return [
            'id' => $this->id,
            'name' => $name,
            'email' => $this->email,
            'image' => $this->image_path,
            'type' => $this->type,
        ];
    }
}
