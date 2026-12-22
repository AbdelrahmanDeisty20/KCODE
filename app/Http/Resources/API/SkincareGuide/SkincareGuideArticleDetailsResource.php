<?php

namespace App\Http\Resources\API\SkincareGuide;

use App\Http\Resources\API\PRODUCT\ProductListResource;
use App\Models\Product;
use App\Models\SkincareGuideArticle;
use App\Models\SkincareGuideArticleProduct;
use App\Services\SkincareGuideService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SkincareGuideArticleDetailsResource extends JsonResource
{
    /** @var array{by_id: \Illuminate\Support\Collection, by_sku: \Illuminate\Support\Collection} */
    private array $liveProducts;

    private ?SkincareGuideArticle $readNextArticle;

    private mixed $settings;

    public function __construct(
        mixed $resource,
        array $liveProducts = [],
        ?SkincareGuideArticle $readNextArticle = null,
        mixed $settings = null
    ) {
        parent::__construct($resource);
        $this->liveProducts = $liveProducts ?: ['by_id' => collect(), 'by_sku' => collect()];
        $this->readNextArticle = $readNextArticle;
        $this->settings = $settings;
    }

    /**
     * Transform a full Skincare Guide article with localized sections and live stock checks.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lang = str_starts_with(strtolower(app()->getLocale()), 'ar') ? 'ar' : 'en';
        $isAr = $lang === 'ar';

        $formattedProducts = ($this->articleProducts ?? collect())
            ->map(fn (SkincareGuideArticleProduct $pivot) => $this->formatArticleProduct($pivot, $request, $lang))
            ->values();

        $allPicks = $formattedProducts->where('display_role', 'pick')->values();
        $visiblePicks = $allPicks
            ->filter(fn (array $item) => !$item['hide_when_out_of_stock'] || $item['in_stock'])
            ->values();

        $productsByAnchor = $formattedProducts->groupBy(fn (array $item) => $item['section_anchor'] ?: $item['display_role']);

        $sections = collect($this->sections_json ?? [])
            ->values()
            ->map(function (array $section, int $idx) use ($isAr, $productsByAnchor, $allPicks, $visiblePicks): array {
                return $this->formatSection($section, $idx, $isAr, $productsByAnchor, $allPicks->count(), $visiblePicks);
            })
            ->all();

        $inPageNav = [];
        if ($this->has_in_page_nav) {
            foreach ($sections as $sec) {
                if (!empty($sec['nav_label']) || !empty($sec['heading'])) {
                    $inPageNav[] = [
                        'id'    => $sec['id'],
                        'label' => $sec['nav_label'] ?: $sec['heading'],
                    ];
                }
            }
        }

        $examples = $formattedProducts->where('display_role', 'example')->values()->all();

        $sources = collect($this->sources_json ?? [])
            ->values()
            ->map(function (array $src) use ($isAr): array {
                return [
                    'ref_id'   => $src['ref_id'] ?? null,
                    'label'    => $isAr
                        ? ($src['label_ar'] ?? $src['label_en'] ?? '')
                        : ($src['label_en'] ?? $src['label_ar'] ?? ''),
                    'label_ar' => $src['label_ar'] ?? null,
                    'label_en' => $src['label_en'] ?? null,
                    'url'      => $src['url'] ?? null,
                ];
            })
            ->all();

        $pickStats = [
            'total_count'     => $allPicks->count(),
            'available_count' => $visiblePicks->count(),
        ];

        $metaTitle = $this->localized('seo_title', $lang) ?: $this->localized('title', $lang);
        $metaDesc = $this->localized('meta_description', $lang) ?: $this->localized('summary', $lang);

        return [
            'id'                   => $this->id,
            'user_id'              => $this->user_id,
            'author'               => $this->user_id && $this->relationLoaded('user') && $this->user ? [
                'id'   => $this->user->id,
                'name' => $this->user->name,
                'type' => $this->user->type,
            ] : null,
            'guide_id'             => $this->guide_id,
            'slug'                 => $this->slug,
            'topic_key'            => $this->topic_key,
            'topic_id'             => (int) $this->topic_id,
            'badge'                => $this->localized('badge', $lang),
            'layout_variant'       => $this->layout_variant,
            'byline'               => $this->localized('byline', $lang)
                ?: ($this->settings?->localized('byline_label', $lang) ?? ($isAr ? 'من فريق KCODE' : 'By KCODE')),
            'reading_time_minutes' => (int) $this->reading_time_minutes,
            'reading_time'         => $this->localized('reading_time', $lang),
            'title'                => $this->localized('title', $lang),
            'title_ar'             => $this->title_ar,
            'title_en'             => $this->title_en,
            'card_title'           => $this->localized('card_title', $lang) ?: $this->localized('title', $lang),
            'summary'              => $this->localized('summary', $lang),
            'answer'               => $this->localized('answer', $lang),
            'answer_jump'          => $this->resolveAnswerJump($lang, $allPicks->count(), $visiblePicks->count()),
            'cover_image'          => $this->cover_image_url,
            'cover_variant'        => $this->cover_variant,
            'image_alt'            => $this->localized('image_alt', $lang),
            'has_in_page_nav'      => (bool) $this->has_in_page_nav,
            'in_page_nav'          => $this->has_in_page_nav ? [
                'title' => $this->localized('in_page_nav_title', $lang) ?: ($isAr ? 'أقسام المقال' : 'In This Article'),
                'items' => $inPageNav,
            ] : null,
            'has_calculator'       => (bool) $this->has_calculator,
            'calculator'           => $this->has_calculator ? $this->formatCalculator($isAr) : null,
            'sections'             => $sections,
            'examples'             => $examples !== [] ? [
                'title' => $this->localized('examples_title', $lang),
                'note'  => $this->localized('examples_note', $lang),
                'items' => $examples,
            ] : null,
            'sources'              => [
                'title' => $this->localized('sources_title', $lang)
                    ?: ($this->settings?->localized('sources_title_default', $lang) ?? ($isAr ? 'المصادر التي راجعناها' : 'Sources We Reviewed')),
                'items' => $sources,
            ],
            'products'             => $formattedProducts->all(),
            'picks_availability'   => $pickStats['total_count'] > 0 ? $pickStats : null,
            'read_next'            => $this->readNextArticle ? new SkincareGuideArticleListResource($this->readNextArticle) : null,
            'back_label'           => $this->settings?->localized('back_label', $lang) ?? ($isAr ? 'العودة إلى الدليل' : 'Back to the guide'),
            'read_next_label'      => $this->settings?->localized('read_next_label', $lang) ?? ($isAr ? 'اقرأ أيضًا' : 'Read next'),
            'seo'                  => [
                'title'            => $metaTitle,
                'meta_description' => $metaDesc,
                'image'            => $this->cover_image_url,
                'image_alt'        => $this->localized('image_alt', $lang),
                'alternates'       => [
                    'ar' => '/ar/skincare-guide/' . $this->slug,
                    'en' => '/en/skincare-guide/' . $this->slug,
                ],
            ],
            'updated_at'           => $this->updated_at?->toIso8601String(),
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * Resolve count-aware answer_jump CTA (switches to singular at 1 left, null at 0 picks available).
     *
     * @return array{target: string, label: string}|null
     */
    private function resolveAnswerJump(string $lang, int $totalPicksCount, int $availablePicksCount): ?array
    {
        if (!$this->answer_jump_target) {
            return null;
        }

        if ($this->answer_jump_target === 'picks' && $totalPicksCount > 0) {
            if ($availablePicksCount === 0) {
                return null;
            }
            if ($totalPicksCount > 1 && $availablePicksCount === 1) {
                return [
                    'target' => $this->answer_jump_target,
                    'label'  => $lang === 'ar'
                        ? 'شاهد المرطّب المتوفّر في اختيارات KCODE'
                        : 'See our available moisturizer pick',
                ];
            }
        }

        return [
            'target' => $this->answer_jump_target,
            'label'  => $this->localized('answer_jump_label', $lang),
        ];
    }

    /**
     * Format product size in the active language (e.g. Arabic مل / غ, English mL / g).
     */
    private function localizeGuideSize(?string $rawSize, string $lang): ?string
    {
        if ($rawSize === null || trim($rawSize) === '') {
            return null;
        }

        $size = trim($rawSize);
        if ($lang === 'ar') {
            $size = preg_replace('/(\d)\s*mL\b/i', '$1 مل', $size) ?? $size;
            $size = preg_replace('/(\d)\s*g\b/i', '$1 غ', $size) ?? $size;

            return $size;
        }

        $size = preg_replace('/(\d)\s*ml\b/i', '$1 mL', $size) ?? $size;
        $size = preg_replace('/(\d)g\b/i', '$1 g', $size) ?? $size;

        return $size;
    }

    /**
     * Format one article-linked product with live stock and store metadata.
     *
     * @return array<string, mixed>
     */
    private function formatArticleProduct(SkincareGuideArticleProduct $pivot, Request $request, string $lang): array
    {
        $product = SkincareGuideService::resolveLiveProduct($pivot, $this->liveProducts);
        $stock = $product ? (int) $product->stock : 0;
        $inStock = $product instanceof Product && $product->status === 'active' && $stock > 0;
        $liveId = $product?->id;

        return [
            'id'                     => $pivot->id,
            'product_id'             => $liveId ?? $pivot->product_id,
            'sku'                    => strtoupper(trim((string) ($product?->sku ?? $pivot->sku))),
            'display_role'           => $pivot->display_role,
            'section_anchor'         => $pivot->section_anchor,
            'sort_order'             => (int) $pivot->sort_order,
            'hide_when_out_of_stock' => (bool) $pivot->hide_when_out_of_stock,
            'in_stock'               => $inStock,
            'stock'                  => $stock,
            'can_purchase'           => $inStock,
            'badge'                  => $pivot->localized('badge', $lang),
            'title'                  => $pivot->localized('title_override', $lang) ?: ($product?->fixedFullName() ?? null),
            'size'                   => $this->localizeGuideSize($pivot->size_override ?: ($product?->localizedSize() ?? null), $lang),
            'pick_for'               => $pivot->localized('pick_for', $lang),
            'reason'                 => $pivot->localized('reason', $lang),
            'caution'                => $pivot->localized('caution', $lang),
            'cta_label'              => $pivot->localized('cta_label', $lang),
            'product_url'            => $liveId ? "/product/{$liveId}?lang={$lang}" : null,
            'product'                => $product ? (new ProductListResource($product))->toArray($request) : null,
        ];
    }

    /**
     * Format one structured section while resolving locale text, chart, formula, steps, and live picks.
     *
     * @param  \Illuminate\Support\Collection<string, \Illuminate\Support\Collection>  $productsByAnchor
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $visiblePicks
     * @return array<string, mixed>
     */
    private function formatSection(
        array $section,
        int $idx,
        bool $isAr,
        $productsByAnchor,
        int $totalPicksCount,
        $visiblePicks
    ): array {
        $type = $section['type'] ?? 'block';
        $anchor = $section['anchor'] ?? ($type === 'picks' ? 'picks' : 'part' . $idx);

        $loc = static fn (array $src, string $key): mixed => $isAr
            ? ($src[$key . '_ar'] ?? $src[$key . '_en'] ?? null)
            : ($src[$key . '_en'] ?? $src[$key . '_ar'] ?? null);

        $heading = $loc($section, 'heading');
        $paragraphs = array_values((array) ($loc($section, 'paragraphs') ?? []));
        $extraParagraphs = array_values((array) ($loc($section, 'extra_paragraphs') ?? []));
        $why = $loc($section, 'why');

        $sectionProducts = collect();
        if (in_array($type, ['pairblock', 'medproductblock'], true)) {
            $sectionProducts = ($productsByAnchor->get($anchor) ?? collect())->values();
        } elseif ($type === 'picks') {
            $sectionProducts = $visiblePicks;
            $availableCount = $visiblePicks->count();

            if ($totalPicksCount > 1 && $availableCount === 1) {
                $heading = $loc($section, 'single_heading') ?: $heading;
                $why = $loc($section, 'single_why') ?: $why;
            } elseif ($availableCount === 0 && $totalPicksCount > 0) {
                $heading = $loc($section, 'empty_heading') ?: $heading;
                $why = $loc($section, 'empty_why') ?: $why;
            }
        }

        $chart = null;
        if (!empty($section['chart']) && is_array($section['chart'])) {
            $c = $section['chart'];
            $chart = [
                'caption'     => $loc($c, 'caption'),
                'bars'        => collect($c['bars'] ?? [])->map(fn (array $bar): array => [
                    'label'   => $loc($bar, 'label'),
                    'percent' => (float) ($bar['percent'] ?? 0),
                ])->values()->all(),
                'footnote'    => $loc($c, 'footnote'),
                'study_label' => $loc($c, 'study_label'),
                'study_url'   => $c['study_url'] ?? null,
            ];
        }

        $formula = null;
        if (!empty($section['formula']) && is_array($section['formula'])) {
            $f = $section['formula'];
            $formula = [
                'source_label'    => $loc($f, 'source_label'),
                'ingredient_raw'  => $f['ingredient_raw'] ?? null,
                'ingredient_name' => $loc($f, 'ingredient_name'),
                'percent'         => $f['percent'] ?? null,
            ];
        }

        $tags = collect($section['tags'] ?? [])->map(fn (array $t): array => [
            'label' => $loc($t, 'label'),
            'value' => $t['value'] ?? null,
        ])->values()->all();

        $shopCta = null;
        if (!empty($section['shop_cta']) && is_array($section['shop_cta'])) {
            $cta = $section['shop_cta'];
            $query = array_filter([
                'lang'         => $isAr ? 'ar' : 'en',
                'category_id'  => $cta['category_id'] ?? null,
                'skin_type_id' => $cta['skin_type_id'] ?? null,
                'in_stock'     => $cta['in_stock'] ?? null,
            ], static fn ($v) => $v !== null && $v !== '');
            $baseRoute = $cta['route'] ?? '/shop';

            $shopCta = [
                'text'         => $loc($cta, 'text'),
                'route'        => $baseRoute,
                'category_id'  => isset($cta['category_id']) ? (int) $cta['category_id'] : null,
                'skin_type_id' => isset($cta['skin_type_id']) ? (int) $cta['skin_type_id'] : null,
                'in_stock'     => (int) ($cta['in_stock'] ?? 1),
                'url'          => $baseRoute . ($query !== [] ? '?' . http_build_query($query) : ''),
            ];
        }

        return [
            'id'               => $anchor,
            'type'             => $type,
            'nav_label'        => $loc($section, 'nav_label'),
            'tag'              => $loc($section, 'tag'),
            'signature'        => $loc($section, 'signature'),
            'heading'          => $heading,
            'paragraphs'       => $paragraphs,
            'why'              => $why,
            'extra_paragraphs' => $extraParagraphs,
            'steps'            => array_values((array) ($loc($section, 'steps') ?? [])),
            'tags'             => $tags,
            'formula'          => $formula,
            'chart'            => $chart,
            'products'         => $sectionProducts->all(),
            'shop_cta'         => $shopCta,
        ];
    }

    /**
     * Format interactive ppm-to-% calculator metadata.
     *
     * @return array<string, mixed>
     */
    private function formatCalculator(bool $isAr): array
    {
        $cfg = $this->calculator_config ?? [];
        $loc = static fn (string $key): mixed => $isAr
            ? ($cfg[$key . '_ar'] ?? $cfg[$key . '_en'] ?? null)
            : ($cfg[$key . '_en'] ?? $cfg[$key . '_ar'] ?? null);

        return [
            'label'          => $loc('label') ?: ($isAr ? 'التركيز بوحدة ppm' : 'Concentration in parts per million'),
            'unit'           => $cfg['unit'] ?? 'ppm',
            'output_unit'    => $cfg['output_unit'] ?? '%',
            'default_value'  => $cfg['default_value'] ?? '50,000',
            'default_output' => $cfg['default_output'] ?? '5%',
            'min'            => (int) ($cfg['min'] ?? 0),
            'max'            => (int) ($cfg['max'] ?? 1000000),
            'divisor'        => (int) ($cfg['divisor'] ?? 10000),
            'try_label'      => $loc('try_label') ?: ($isAr ? 'جرّب' : 'Try'),
            'presets'        => array_values((array) ($cfg['presets'] ?? ['5,000', '10,000', '50,000'])),
            'note'           => $loc('note'),
            'error_message'  => $loc('error'),
        ];
    }
}
