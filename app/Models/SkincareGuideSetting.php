<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkincareGuideSetting extends Model
{
    protected $table = 'skincare_guide_settings';

    protected $fillable = [
        'title_ar',
        'title_en',
        'title_emphasis_ar',
        'title_emphasis_en',
        'description_ar',
        'description_en',
        'topics_json',
        'home_sections_json',
        'methodology_title_ar',
        'methodology_title_en',
        'methodology_paragraphs_ar',
        'methodology_paragraphs_en',
        'outro_title_ar',
        'outro_title_en',
        'outro_description_ar',
        'outro_description_en',
        'outro_cta_text_ar',
        'outro_cta_text_en',
        'outro_cta_route',
        'back_label_ar',
        'back_label_en',
        'read_next_label_ar',
        'read_next_label_en',
        'byline_label_ar',
        'byline_label_en',
        'sources_title_default_ar',
        'sources_title_default_en',
        'seo_canonical_ar',
        'seo_canonical_en',
        'is_active',
    ];

    protected $casts = [
        'topics_json'               => 'array',
        'home_sections_json'        => 'array',
        'methodology_paragraphs_ar' => 'array',
        'methodology_paragraphs_en' => 'array',
        'is_active'                 => 'boolean',
    ];

    /**
     * Resolve localized scalar attribute with safe fallback across AR/EN.
     */
    public function localized(string $baseField, ?string $locale = null): ?string
    {
        $lang = $locale ?: app()->getLocale();
        $isAr = str_starts_with(strtolower($lang), 'ar');

        $primary = $this->{$baseField . ($isAr ? '_ar' : '_en')} ?? null;
        $fallback = $this->{$baseField . ($isAr ? '_en' : '_ar')} ?? null;

        if (is_string($primary) && trim($primary) !== '') {
            return $primary;
        }

        return is_string($fallback) && trim($fallback) !== '' ? $fallback : null;
    }

    /**
     * Resolve localized array attribute with safe fallback across AR/EN.
     *
     * @return array<int, string>
     */
    public function localizedArray(string $baseField, ?string $locale = null): array
    {
        $lang = $locale ?: app()->getLocale();
        $isAr = str_starts_with(strtolower($lang), 'ar');

        $primary = $this->{$baseField . ($isAr ? '_ar' : '_en')} ?? [];
        $fallback = $this->{$baseField . ($isAr ? '_en' : '_ar')} ?? [];

        if (is_array($primary) && $primary !== []) {
            return array_values($primary);
        }

        return is_array($fallback) ? array_values($fallback) : [];
    }
}
