<?php

namespace App\Http\Resources\API\SkincareGuide;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SkincareGuideArticleListResource extends JsonResource
{
    /**
     * Transform a Skincare Guide article summary card for index & search responses.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lang = str_starts_with(strtolower(app()->getLocale()), 'ar') ? 'ar' : 'en';

        return [
            'id'                   => $this->id,
            'guide_id'             => $this->guide_id,
            'slug'                 => $this->slug,
            'topic_key'            => $this->topic_key,
            'topic_id'             => (int) $this->topic_id,
            'badge'                => $this->localized('badge', $lang),
            'home_section'         => $this->home_section,
            'sort_order'           => (int) $this->sort_order,
            'filter_order'         => (int) $this->filter_order,
            'is_featured'          => (bool) $this->is_featured,
            'reading_time_minutes' => (int) $this->reading_time_minutes,
            'reading_time'         => $this->localized('reading_time', $lang),
            'title'                => $this->localized('title', $lang),
            'title_ar'             => $this->title_ar,
            'title_en'             => $this->title_en,
            'card_title'           => $this->localized('card_title', $lang) ?: $this->localized('title', $lang),
            'summary'              => $this->localized('summary', $lang),
            'card_summary'         => $this->localized('card_summary', $lang) ?: $this->localized('summary', $lang),
            'cover_image'          => $this->cover_image_url,
            'cover_variant'        => $this->cover_variant,
            'image_alt'            => $this->localized('image_alt', $lang),
            'has_calculator'       => (bool) $this->has_calculator,
            'featured'             => $this->when($this->is_featured, [
                'eyebrow'     => $this->localized('featured_eyebrow', $lang),
                'title'       => $this->localized('featured_title', $lang),
                'subtitle'    => $this->localized('featured_subtitle', $lang),
                'description' => $this->localized('featured_description', $lang),
                'cta_text'    => $this->localized('featured_cta_text', $lang),
            ]),
        ];
    }
}
