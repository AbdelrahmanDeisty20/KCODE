<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $table = 'faqs';

    protected $fillable = [
        'slug',
        'topic_key',
        'topic_ar',
        'topic_en',
        'question_ar',
        'question_en',
        'answer_ar',
        'answer_en',
        'actions_json',
        'terms_json',
        'sort_order',
        'is_active',
        'is_featured',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'is_featured'  => 'boolean',
        'sort_order'   => 'integer',
        'actions_json' => 'array',
        'terms_json'   => 'array',
    ];

    public function getQuestionAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->question_ar : $this->question_en;
    }

    public function getAnswerAttribute(): string
    {
        return app()->getLocale() === 'ar' ? $this->answer_ar : $this->answer_en;
    }

    public function getTopicLabelAttribute(): ?string
    {
        return app()->getLocale() === 'ar' ? ($this->topic_ar ?: $this->topic_en) : ($this->topic_en ?: $this->topic_ar);
    }

    public function getActionsAttribute(): array
    {
        $raw = $this->actions_json;
        if (!is_array($raw)) {
            return [];
        }

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        if (isset($raw[$locale]) && is_array($raw[$locale])) {
            return $raw[$locale];
        }

        return array_is_list($raw) ? $raw : [];
    }

    public function getTermsAttribute(): array
    {
        $raw = $this->terms_json;
        if (!is_array($raw)) {
            return [];
        }

        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        if (isset($raw[$locale]) && is_array($raw[$locale])) {
            return $raw[$locale];
        }

        return array_is_list($raw) ? $raw : [];
    }
}
