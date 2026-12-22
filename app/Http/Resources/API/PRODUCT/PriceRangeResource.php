<?php

namespace App\Http\Resources\API\PRODUCT;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceRangeResource extends JsonResource
{
    /**
     * Transform a price range bucket into a localized API payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';

        return [
            'key'      => (string) $this['key'],
            'label'    => $isAr ? (string) $this['label_ar'] : (string) $this['label_en'],
            'label_ar' => (string) $this['label_ar'],
            'label_en' => (string) $this['label_en'],
            'min'      => $this['min'] !== null ? round((float) $this['min'], 3) : null,
            'max'      => $this['max'] !== null ? round((float) $this['max'], 3) : null,
            'count'    => (int) ($this['count'] ?? 0),
        ];
    }
}
