<?php

namespace App\Services;

use App\Models\Faq;
use App\Support\StaticCache;

class FaqService
{
    /**
     * Get all active FAQs sorted (cached).
     */
    public function getActiveFaqs(?string $topic = null, ?bool $featuredOnly = null): array
    {
        $faqs = StaticCache::remember('faqs', 'active', function () {
            return Faq::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        });

        if ($topic !== null && trim($topic) !== '') {
            $normalizedTopic = strtolower(trim($topic));
            $faqs = $faqs->filter(fn ($faq) => strtolower((string) ($faq->topic_key ?? '')) === $normalizedTopic)->values();
        }

        if ($featuredOnly === true) {
            $faqs = $faqs->filter(fn ($faq) => (bool) $faq->is_featured)->values();
        }

        if ($faqs->isEmpty()) {
            return [
                'status'  => false,
                'message' => __('messages.faqs_not_found'),
                'data'    => [],
            ];
        }

        return [
            'status'  => true,
            'message' => __('messages.faqs_retrieved_successfully'),
            'data'    => $faqs,
        ];
    }
}
