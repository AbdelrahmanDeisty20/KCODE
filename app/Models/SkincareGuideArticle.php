<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class SkincareGuideArticle extends Model
{
    protected $table = 'skincare_guide_articles';

    protected $fillable = [
        'user_id',
        'guide_id',
        'slug',
        'topic_key',
        'topic_id',
        'badge_ar',
        'badge_en',
        'home_section',
        'sort_order',
        'filter_order',
        'is_featured',
        'is_active',
        'reading_time_minutes',
        'reading_time_ar',
        'reading_time_en',
        'featured_eyebrow_ar',
        'featured_eyebrow_en',
        'featured_title_ar',
        'featured_title_en',
        'featured_subtitle_ar',
        'featured_subtitle_en',
        'featured_description_ar',
        'featured_description_en',
        'featured_cta_text_ar',
        'featured_cta_text_en',
        'byline_ar',
        'byline_en',
        'title_ar',
        'title_en',
        'card_title_ar',
        'card_title_en',
        'summary_ar',
        'summary_en',
        'card_summary_ar',
        'card_summary_en',
        'answer_ar',
        'answer_en',
        'answer_jump_label_ar',
        'answer_jump_label_en',
        'answer_jump_target',
        'cover_image',
        'cover_variant',
        'image_alt_ar',
        'image_alt_en',
        'layout_variant',
        'has_in_page_nav',
        'in_page_nav_title_ar',
        'in_page_nav_title_en',
        'has_calculator',
        'calculator_config',
        'sections_json',
        'examples_title_ar',
        'examples_title_en',
        'examples_note_ar',
        'examples_note_en',
        'sources_title_ar',
        'sources_title_en',
        'sources_json',
        'read_next_slug',
        'search_priority',
        'search_keywords',
        'seo_title_ar',
        'seo_title_en',
        'meta_description_ar',
        'meta_description_en',
    ];

    protected $casts = [
        'guide_id'             => 'integer',
        'topic_id'             => 'integer',
        'sort_order'           => 'integer',
        'filter_order'         => 'integer',
        'is_featured'          => 'boolean',
        'is_active'            => 'boolean',
        'reading_time_minutes' => 'integer',
        'has_in_page_nav'      => 'boolean',
        'has_calculator'       => 'boolean',
        'calculator_config'    => 'array',
        'sections_json'        => 'array',
        'sources_json'         => 'array',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function articleProducts(): HasMany
    {
        return $this->hasMany(SkincareGuideArticleProduct::class, 'article_id')
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');
    }

    public function readNextArticle(): BelongsTo
    {
        return $this->belongsTo(self::class, 'read_next_slug', 'slug');
    }

    /**
     * Resolve localized field value with clean cross-locale fallback.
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
     * Resolve public URL for the cover image stored under public storage or direct external URL.
     */
    public function getCoverImageUrlAttribute(): ?string
    {
        if (!$this->cover_image) {
            return null;
        }

        if (filter_var($this->cover_image, FILTER_VALIDATE_URL)) {
            return $this->cover_image;
        }

        $clean = ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $this->cover_image), '/');
        if (!str_starts_with($clean, 'skincare-guide/')) {
            $clean = 'skincare-guide/' . $clean;
        }

        return Storage::disk('public')->url($clean);
    }
}
