<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\SkincareGuideArticleProduct;
use App\Models\SkincareGuideSetting;
use App\Support\StaticCache;
use Illuminate\Support\Collection;

class SkincareGuideService
{
    /**
     * Exact multilingual stop-words list mirrored from KCODE guide-search spec.
     *
     * @var array<string, bool>
     */
    private const SEARCH_IGNORE_MAP = [
        'a' => true, 'an' => true, 'the' => true, 'do' => true, 'does' => true, 'did' => true,
        'i' => true, 'me' => true, 'my' => true, 'is' => true, 'it' => true, 'you' => true,
        'your' => true, 'what' => true, 'whether' => true, 'should' => true, 'can' => true,
        'to' => true, 'for' => true, 'in' => true, 'has' => true, 'have' => true, 'on' => true,
        'or' => true, 'and' => true, 'at' => true, 'if' => true, 'are' => true, 's' => true,
        'of' => true, 'with' => true, 'need' => true, 'really' => true, 'which' => true,
        'why' => true, 'how' => true, 'much' => true, 'many' => true, 'when' => true,
        'where' => true, 'will' => true, 'mean' => true, 'means' => true, 'use' => true,
        'get' => true, 'about' => true, 'as' => true, 'be' => true, 'into' => true,
        'this' => true, 'that' => true, 'these' => true, 'those' => true, 'best' => true,
        'now' => true, 'just' => true, 'already' => true, 'still' => true, 'good' => true,
        'better' => true, 'also' => true, 'there' => true, 'who' => true, 'any' => true, 'am' => true,
        'ما' => true, 'هو' => true, 'هي' => true, 'هل' => true, 'عن' => true, 'او' => true,
        'و' => true, 'في' => true, 'بدي' => true, 'اريد' => true, 'كيف' => true, 'اختار' => true,
        'اختيار' => true, 'من' => true, 'بين' => true, 'افضل' => true, 'ان' => true, 'ماهو' => true,
        'احتاج' => true, 'الي' => true, 'اي' => true, 'متي' => true, 'اني' => true, 'شو' => true,
        'وكم' => true, 'كم' => true, 'ليش' => true, 'ماذا' => true, 'يعني' => true, 'تعني' => true,
        'عند' => true, 'علي' => true, 'لازم' => true, 'بي' => true, 'لها' => true, 'له' => true,
        'بيكون' => true, 'عندي' => true, 'ولا' => true, 'هذا' => true, 'وين' => true, 'احسن' => true,
        'اعرف' => true, 'تفرق' => true, 'تكون' => true, 'هاد' => true, 'معي' => true, 'بعدين' => true,
    ];

    /**
     * Group all active articles into home page sections cleanly for the API resource layer.
     *
     * @return array<string, Collection<int, SkincareGuideArticle>>
     */
    public function groupHomeSections(Collection $allArticles): array
    {
        $grouped = [
            'highlights'    => $allArticles->where('home_section', 'highlights')->values(),
            'labels'        => $allArticles->where('home_section', 'labels')->values(),
            'daily_routine' => $allArticles->where('home_section', 'daily_routine')->values(),
        ];

        $otherSections = $allArticles->filter(
            fn (SkincareGuideArticle $article) => !in_array(
                $article->home_section,
                ['featured', 'highlights', 'labels', 'daily_routine'],
                true
            )
        );

        if ($otherSections->isNotEmpty()) {
            $grouped['more'] = $otherSections->values();
        }

        return $grouped;
    }

    /**
     * Get the complete Skincare Guide index payload (cached in StaticCache for fast delivery).
     */
    public function getIndex(?string $topic = null, ?string $section = null): array
    {
        $settings = StaticCache::remember('skincare_guide', 'settings_active', function () {
            return SkincareGuideSetting::where('is_active', true)->orderBy('id')->first();
        });

        $articles = $this->getCachedActiveArticles();

        if ($articles->isEmpty() && !$settings) {
            return [
                'status'  => false,
                'message' => __('messages.skincare_guide_not_found'),
                'data'    => null,
            ];
        }

        $topicFilter = $this->normalizeTopicFilter($topic);
        $filtered = $articles;

        if ($topicFilter !== null) {
            $filtered = $filtered->filter(function (SkincareGuideArticle $article) use ($topicFilter): bool {
                if (ctype_digit($topicFilter)) {
                    return (int) $article->topic_id === (int) $topicFilter;
                }

                return strtolower(str_replace('-', '_', $article->topic_key)) === $topicFilter;
            })->sortBy([
                ['filter_order', 'asc'],
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])->values();
        }

        if ($section !== null && trim($section) !== '') {
            $sectionKey = trim($section);
            $filtered = $filtered->filter(
                fn (SkincareGuideArticle $article) => $article->home_section === $sectionKey
            )->values();
        }

        $featured = $topicFilter === null && ($section === null || trim($section) === '')
            ? $articles->firstWhere('is_featured', true)
            : null;

        return [
            'status'  => true,
            'message' => __('messages.skincare_guide_retrieved_successfully'),
            'data'    => [
                'settings'      => $settings,
                'articles'      => $filtered,
                'featured'      => $featured,
                'all_articles'  => $articles,
                'active_topic'  => $topicFilter ?? 'all',
            ],
        ];
    }

    /**
     * Get a single active Skincare Guide article by slug or numeric guide_id with live product stock.
     */
    public function getArticle(string $slugOrGuideId): array
    {
        $key = trim($slugOrGuideId);
        $articles = $this->getCachedActiveArticles();

        $article = $articles->first(function (SkincareGuideArticle $item) use ($key): bool {
            if ($item->slug === $key) {
                return true;
            }

            return ctype_digit($key) && (int) $item->guide_id === (int) $key;
        });

        if (!$article) {
            return [
                'status'  => false,
                'message' => __('messages.skincare_guide_article_not_found'),
                'data'    => null,
            ];
        }

        // Always fetch live Product stock/price directly from DB (never serve stale stock from cache)
        $liveProducts = $this->loadLiveProductsForArticle($article);
        $settings = StaticCache::remember('skincare_guide', 'settings_active', function () {
            return SkincareGuideSetting::where('is_active', true)->orderBy('id')->first();
        });

        $readNext = null;
        if (!empty($article->read_next_slug)) {
            $readNext = $articles->firstWhere('slug', $article->read_next_slug);
        }

        return [
            'status'  => true,
            'message' => __('messages.skincare_guide_article_retrieved_successfully'),
            'data'    => [
                'article'       => $article,
                'live_products' => $liveProducts,
                'read_next'     => $readNext,
                'settings'      => $settings,
            ],
        ];
    }

    /**
     * Bilingual normalized search across active Skincare Guide articles.
     */
    public function search(string $query, ?string $locale = null, int $limit = 2): array
    {
        $limit = max(1, min(20, $limit));
        $lang = str_starts_with(strtolower($locale ?: app()->getLocale()), 'en') ? 'en' : 'ar';

        $text = $this->normalizeSearchText(mb_substr($query, 0, 256));
        $words = $this->extractSearchTokens($text);
        $joinedLen = mb_strlen(implode('', $words));

        if ($words === [] || ($joinedLen < 2 && $text !== '5')) {
            return [
                'status'  => true,
                'message' => __('messages.skincare_guide_retrieved_successfully'),
                'data'    => [
                    'query'   => $query,
                    'lang'    => $lang,
                    'results' => collect(),
                ],
            ];
        }

        $articles = $this->getCachedActiveArticles();
        $scored = [];

        foreach ($articles as $article) {
            $normTitleAr = $this->normalizeSearchText($article->title_ar ?? '');
            $normTitleEn = $this->normalizeSearchText($article->title_en ?? '');

            $headingTokens = array_flip($this->extractSearchTokens($normTitleAr . ' ' . $normTitleEn));
            $priorityTokens = array_flip($this->extractSearchTokens($article->search_priority ?? ''));
            $allTokens = $headingTokens + $priorityTokens + array_flip(
                $this->extractSearchTokens($article->search_keywords ?? '')
            );

            $allMatch = true;
            foreach ($words as $word) {
                if (!isset($allTokens[$word])) {
                    $allMatch = false;
                    break;
                }
            }

            if (!$allMatch) {
                continue;
            }

            $score = ($text === $normTitleAr || $text === $normTitleEn) ? 1000 : 0;
            foreach ($words as $word) {
                if (isset($priorityTokens[$word])) {
                    $score += 4;
                }
                if (isset($headingTokens[$word])) {
                    $score += 2;
                }
            }

            $scored[] = ['score' => $score, 'article' => $article];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $results = collect(array_slice(array_column($scored, 'article'), 0, $limit));

        return [
            'status'  => true,
            'message' => __('messages.skincare_guide_retrieved_successfully'),
            'data'    => [
                'query'   => $query,
                'lang'    => $lang,
                'results' => $results,
            ],
        ];
    }

    /**
     * Load cached active articles with their configured editorial product attachments.
     *
     * @return Collection<int, SkincareGuideArticle>
     */
    private function getCachedActiveArticles(): Collection
    {
        return StaticCache::remember('skincare_guide', 'articles_active', function () {
            return SkincareGuideArticle::active()
                ->with([
                    'user:id,name,type,email,image',
                    'articleProducts' => function ($q) {
                        $q->where('is_active', true)
                            ->orderBy('sort_order', 'asc')
                            ->orderBy('id', 'asc');
                    },
                ])
                ->orderBy('sort_order', 'asc')
                ->orderBy('id', 'asc')
                ->get();
        });
    }

    /**
     * Query fresh live Product records keyed by SKU & ID so stock/price is never stale.
     *
     * @return array{by_id: Collection<int, Product>, by_sku: Collection<string, Product>}
     */
    private function loadLiveProductsForArticle(SkincareGuideArticle $article): array
    {
        $items = $article->articleProducts ?? collect();
        if ($items->isEmpty()) {
            return ['by_id' => collect(), 'by_sku' => collect()];
        }

        $productIds = $items->pluck('product_id')->filter()->unique()->values()->all();
        $skus = $items->pluck('sku')->filter()->map(fn ($s) => strtoupper(trim($s)))->unique()->values()->all();

        $products = Product::query()
            ->with([
                'brand',
                'category',
                'subCategory',
                'offers' => fn ($q) => $q->active(),
            ])
            ->where(function ($q) use ($productIds, $skus) {
                if ($productIds !== []) {
                    $q->whereIn('id', $productIds);
                }
                if ($skus !== []) {
                    $method = $productIds !== [] ? 'orWhereIn' : 'whereIn';
                    $q->{$method}('sku', $skus);
                }
            })
            ->where('status', 'active')
            ->get();

        return [
            'by_id'  => $products->keyBy('id'),
            'by_sku' => $products->keyBy(fn (Product $p) => strtoupper(trim((string) $p->sku))),
        ];
    }

    /**
     * Resolve live Product model for a SkincareGuideArticleProduct row.
     *
     * @param  array{by_id: Collection, by_sku: Collection}  $liveProducts
     */
    public static function resolveLiveProduct(SkincareGuideArticleProduct $pivot, array $liveProducts): ?Product
    {
        $skuKey = strtoupper(trim((string) $pivot->sku));
        if ($skuKey !== '' && $liveProducts['by_sku']->has($skuKey)) {
            return $liveProducts['by_sku']->get($skuKey);
        }

        if ($pivot->product_id && $liveProducts['by_id']->has($pivot->product_id)) {
            return $liveProducts['by_id']->get($pivot->product_id);
        }

        return null;
    }

    private function normalizeTopicFilter(?string $topic): ?string
    {
        if ($topic === null) {
            return null;
        }

        $normalized = strtolower(str_replace('-', '_', trim($topic)));
        if ($normalized === '' || $normalized === 'all' || $normalized === '0') {
            return null;
        }

        return $normalized;
    }

    /**
     * Normalize text identically to KCODE guide-search rules (Arabic normalization, numerals, compounds).
     */
    private function normalizeSearchText(string $input): string
    {
        $text = mb_strtolower($input, 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($text, \Normalizer::FORM_KD);
            if (is_string($normalized)) {
                $text = $normalized;
            }
        }

        // Remove combining marks & Arabic tatweel
        $text = preg_replace('/[\p{M}ـ]/u', '', $text) ?? $text;

        // Eastern Arabic & Persian digits -> ASCII
        $text = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // Arabic letter normalization (matches guide-search.js ordering before token stripping)
        $text = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ى' => 'ي',
        ]);

        $text = preg_replace('/(\d)[,٬،\s](?=\d{3}(?!\d))/u', '$1', $text) ?? $text;
        $text = preg_replace('/(\d)ppm\b/u', '$1 ppm', $text) ?? $text;
        $text = preg_replace('/[^a-z0-9\x{0621}-\x{064A}]+/u', ' ', $text) ?? $text;
        $text = trim($text);

        $patterns = [
            '/\bparts? per million\b/u'              => 'ppm',
            '/\bnoncomedogenic\b/u'                => 'non comedogenic',
            '/\boats\b/u'                         => 'oat',
            '/\bvitaminc\b/u'                     => 'vitamin c',
            '/\bdralthea\b/u'                     => 'dr althea',
            '/\bspf\s+(50)\b/u'                   => 'spf$1',
            '/\bsun screen\b/u'                   => 'sunscreen',
            '/\bskin care\b/u'                    => 'skincare',
            '/\bmake up\b/u'                      => 'makeup',
            '/\b(?:night ?time|nightly)\b/u'      => 'night',
            '/\b(?:use|using|put|apply) again\b/u' => 'reapply',
            '/\bre ?apply(?:ing)?\b/u'            => 'reapply',
            '/\bmoisturi[sz](?:ers?|ing|e|ation)\b/u' => 'moistizer_placeholder',
            '/\bcleans(?:er|ers|ing|es)\b/u'      => 'cleanse',
            '/\b(sunscreen|serum|peptide|ingredient|cream|product)s\b/u' => '$1',
            '/\bpercentages?\b/u'                 => 'percent',
            '/\blayer(?:s|ing)?\b/u'              => 'layer',
            '/\bfeel(?:s|ing)?\b/u'               => 'feel',
            '/\bwash(?:ing|es)\b/u'               => 'wash',
            '/\b(?:applied|applying|application)\b/u' => 'apply',
        ];

        $text = preg_replace(array_keys($patterns), array_values($patterns), $text) ?? $text;

        return str_replace('moistizer_placeholder', 'moisturizer', $text);
    }

    /**
     * Extract searchable tokens from normalized text.
     *
     * @return list<string>
     */
    private function extractSearchTokens(string $normalized): array
    {
        $raw = preg_split('/\s+/u', trim($this->normalizeSearchText($normalized)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];

        foreach ($raw as $word) {
            $word = preg_replace('/^و(?=ال|اكوا|ريليف|سيروم|رذاذ|كريم)/u', '', $word) ?? $word;
            $word = preg_replace('/^(?:لل|ال)(?=[\x{0621}-\x{064A}]{3})/u', '', $word) ?? $word;
            $word = preg_replace('/ة$/u', 'ه', $word) ?? $word;

            if ($word !== '' && !isset(self::SEARCH_IGNORE_MAP[$word])) {
                $tokens[$word] = $word;
            }
        }

        return array_values($tokens);
    }
}
