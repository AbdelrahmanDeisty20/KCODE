<?php

namespace App\Http\Resources\API\Contact;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContactInfoResource extends JsonResource
{
    /**
     * Transform store contact metadata into an API payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'email'            => $this['email'] ?? null,
            'whatsapp_number'  => $this['whatsapp_number'] ?? null,
            'support_phone'    => $this['support_phone'] ?? null,
            'working_hours'    => $isAr ? ($this['working_hours_ar'] ?? null) : ($this['working_hours_en'] ?? null),
            'working_hours_ar' => $this['working_hours_ar'] ?? null,
            'working_hours_en' => $this['working_hours_en'] ?? null,
            'response_time'    => $isAr ? ($this['response_time_ar'] ?? null) : ($this['response_time_en'] ?? null),
            'response_time_ar' => $this['response_time_ar'] ?? null,
            'response_time_en' => $this['response_time_en'] ?? null,
            'instagram_url'    => $this['instagram_url'] ?? null,
            'tiktok_url'       => $this['tiktok_url'] ?? null,
        ];
    }
}
