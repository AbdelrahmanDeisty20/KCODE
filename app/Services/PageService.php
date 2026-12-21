<?php

namespace App\Services;

use App\Models\Page;
use App\Support\StaticCache;
use Illuminate\Support\Facades\Storage;

class PageService
{
    /**
     * Get About Us page sections structured logically (cached).
     */
    public function getAboutUs(): array
    {
        return $this->getPageByType('about_us');
    }

    /**
     * Get page by type (cached).
     */
    public function getPageByType(string $type): array
    {
        $pages = StaticCache::remember('pages', "type_{$type}", function () use ($type) {
            return Page::where('type', $type)->get();
        });

        if ($pages->isEmpty()) {
            return [
                'status' => false,
                'message' => __('messages.page_not_found'),
            ];
        }

        $formatted = [];
        $metaTitle = null;
        $metaDescription = null;
        $reviews = null;

        foreach ($pages as $page) {
            if ($page->key_en === 'meta_title') {
                $metaTitle = $page->value;
                continue;
            }
            if ($page->key_en === 'meta_description') {
                $metaDescription = $page->value;
                continue;
            }
            if ($page->key_en === 'reviews_json') {
                $decoded = is_string($page->value) ? json_decode($page->value, true) : $page->value;
                if (is_array($decoded)) {
                    $reviews = $this->normalizeReviewMediaUrls($decoded);
                }
                continue;
            }

            $value = $page->value;
            if ($page->key_en === 'origin_image' && is_string($value) && $value !== '') {
                $value = $this->resolvePublicAssetUrl($value);
            }

            $formatted[$page->key_en] = [
                'key' => $page->key,
                'value' => $value,
            ];
        }

        $data = [
            'type' => $type,
            'sections' => $formatted,
        ];

        if ($reviews !== null) {
            $data['reviews'] = $reviews;
        }

        if ($metaTitle !== null || $metaDescription !== null) {
            $data['meta'] = [
                'title' => $metaTitle,
                'description' => $metaDescription,
            ];
        }

        return [
            'status' => true,
            'message' => __('messages.page_retrieved_successfully'),
            'data' => $data,
        ];
    }

    /**
     * Resolve relative storage paths inside About reviews into full public URLs.
     *
     * @param  array<int, array<string, mixed>>  $reviews
     * @return array<int, array<string, mixed>>
     */
    private function normalizeReviewMediaUrls(array $reviews): array
    {
        return array_map(function (array $review): array {
            foreach (['image', 'secondary_image'] as $imgKey) {
                if (!empty($review[$imgKey]) && is_string($review[$imgKey])) {
                    $review[$imgKey] = $this->resolvePublicAssetUrl($review[$imgKey]);
                }
            }

            return $review;
        }, $reviews);
    }

    private function resolvePublicAssetUrl(string $value): string
    {
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        $path = ltrim(preg_replace('/^(storage\/)?(app\/public\/)?/', '', $value), '/');
        return Storage::disk('public')->url($path);
    }
}
