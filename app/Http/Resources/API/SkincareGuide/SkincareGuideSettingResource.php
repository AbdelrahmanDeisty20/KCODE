<?php

namespace App\Http\Resources\API\SkincareGuide;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SkincareGuideSettingResource extends JsonResource
{
    /**
     * Transform the Skincare Guide global index settings for API consumers.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lang = str_starts_with(strtolower(app()->getLocale()), 'ar') ? 'ar' : 'en';

        $topics = collect($this->topics_json ?? [])
            ->sortBy('sort_order')
            ->values()
            ->map(function (array $topic) use ($lang): array {
                return [
                    'topic_id' => (int) ($topic['topic_id'] ?? 0),
                    'key'      => (string) ($topic['key'] ?? 'all'),
                    'label'    => $lang === 'ar'
                        ? ($topic['label_ar'] ?? $topic['label_en'] ?? '')
                        : ($topic['label_en'] ?? $topic['label_ar'] ?? ''),
                    'label_ar' => $topic['label_ar'] ?? null,
                    'label_en' => $topic['label_en'] ?? null,
                ];
            })
            ->all();

        $homeSections = collect($this->home_sections_json ?? [])
            ->sortBy('sort_order')
            ->values()
            ->map(function (array $sec) use ($lang): array {
                return [
                    'key'      => (string) ($sec['key'] ?? ''),
                    'title'    => $lang === 'ar'
                        ? ($sec['title_ar'] ?? $sec['title_en'] ?? '')
                        : ($sec['title_en'] ?? $sec['title_ar'] ?? ''),
                    'title_ar' => $sec['title_ar'] ?? null,
                    'title_en' => $sec['title_en'] ?? null,
                ];
            })
            ->all();

        return [
            'id'             => $this->id,
            'title'          => $this->localized('title', $lang),
            'title_ar'       => $this->title_ar,
            'title_en'       => $this->title_en,
            'title_emphasis' => $this->localized('title_emphasis', $lang),
            'description'    => $this->localized('description', $lang),
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'topics'         => $topics,
            'home_sections'  => $homeSections,
            'methodology'    => [
                'title'      => $this->localized('methodology_title', $lang),
                'title_ar'   => $this->methodology_title_ar,
                'title_en'   => $this->methodology_title_en,
                'paragraphs' => $this->localizedArray('methodology_paragraphs', $lang),
            ],
            'outro' => [
                'title'       => $this->localized('outro_title', $lang),
                'description' => $this->localized('outro_description', $lang),
                'cta_text'    => $this->localized('outro_cta_text', $lang),
                'cta_route'   => $this->outro_cta_route ?: '/routine',
            ],
            'labels' => [
                'back'      => $this->localized('back_label', $lang),
                'read_next' => $this->localized('read_next_label', $lang),
                'byline'    => $this->localized('byline_label', $lang),
                'sources'   => $this->localized('sources_title_default', $lang),
            ],
            'seo' => [
                'canonical_ar' => $this->seo_canonical_ar,
                'canonical_en' => $this->seo_canonical_en,
            ],
        ];
    }
}
