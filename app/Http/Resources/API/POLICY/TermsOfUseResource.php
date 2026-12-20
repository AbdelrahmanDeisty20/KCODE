<?php

namespace App\Http\Resources\API\POLICY;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TermsOfUseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $content = $this->content;
        $decoded = is_array($content) ? $content : json_decode($content, true);

        if (is_array($decoded)) {
            $version = (string) ($decoded['version'] ?? $decoded['effective_version'] ?? Setting::get('terms_version', '2026-12-18'));
            $decoded['version'] = $version;
            $decoded['effective_version'] = (string) ($decoded['effective_version'] ?? $version);
        }

        return [
            'id'      => $this->id,
            'title'   => $this->title,   // Accessor handles localization
            'content' => is_array($decoded) ? $decoded : (json_last_error() === JSON_ERROR_NONE ? $decoded : $content),
        ];
    }
}
