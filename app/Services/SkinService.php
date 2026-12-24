<?php

namespace App\Services;

use App\Http\Resources\API\CATEGORY\SkinTypeResource;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SkinType;
use App\Support\StaticCache;

class SkinService
{
    private const DEFAULT_HOMEPAGE_SKUS = [
        'default'           => ['KC0123', 'KC0222', 'KC0138', 'KC0086'],
        'default_sensitive' => ['KC0123', 'KC0222', 'KC0138', 'KC0086'],
        'oily'              => ['KC0164', 'KC0088', 'KC0012', 'KC0047'],
        'oily_sensitive'    => ['KC0088', 'KC0123', 'KC0012', 'KC0172'],
        'combination'       => ['KC0123', 'KC0138', 'KC0172', 'KC0186'],
        'combination_sensitive' => ['KC0123', 'KC0138', 'KC0172', 'KC0186'],
        'normal'            => ['KC0137', 'KC0223', 'KC0222', 'KC0101'],
        'normal_sensitive'  => ['KC0137', 'KC0223', 'KC0222', 'KC0101'],
        'dry'               => ['KC0168', 'KC0143', 'KC0101', 'KC0225'],
        'dry_sensitive'     => ['KC0168', 'KC0143', 'KC0101', 'KC0225'],
    ];
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    public function SkinTypes()
    {
        $allSkinTypes = StaticCache::remember('skin_types', 'all', fn () => SkinType::all());
        $skinTypes = StaticCache::paginateCollection($allSkinTypes, 10);
        if ($skinTypes->isEmpty()) {
            return [
                'status' => false,
                'message' => __('messages.no_skin_types_found'),
                'data' => [],
            ];
        }
        return [
            'status' => true,
            'message' => __('messages.skin_types_retrieved_successfully'),
            'data' => $skinTypes,
        ];
    }

    public function show($id)
    {
        $skinType = SkinType::find($id);
        if (!$skinType) {
            return [
                'status'  => false,
                'message' => __('messages.skin_type_not_found'),
                'data'    => null,
            ];
        }

        $products = Product::whereHas('skinTypes', function ($q) use ($id) {
            $q->where('skin_type_id', $id);
        })->with([
            'brand',
            'offers' => function ($q) {
                $q->active();
            }
        ])->paginate(10);

        return [
            'status'    => true,
            'message'   => __('messages.skin_type_retrieved_successfully'),
            'skin_type' => $skinType,
            'data'      => $products,
        ];
    }

    /**
     * Get curated homepage skincare product recommendations by skin type and sensitivity,
     * hydrated with live Product availability/prices (managed via SkinType & Settings).
     */
    public function recommendations(?string $skinTypeParam = null, bool $sensitive = false): array
    {
        $isAr = app()->getLocale() === 'ar';
        $allSkinTypes = StaticCache::remember('skin_types', 'all', fn () => SkinType::all());
        $byEnLower = $allSkinTypes->keyBy(fn (SkinType $s) => strtolower(trim((string) $s->name_en)));

        $selectedType = $this->normalizeSkinTypeKey($skinTypeParam, $allSkinTypes);
        $selectedKey = $selectedType . ($sensitive ? '_sensitive' : '');

        $parseSkuList = static function (mixed $raw): array {
            if (is_array($raw)) {
                return array_values(array_filter(array_map(static fn ($s) => strtoupper(trim((string) $s)), $raw)));
            }
            if (is_string($raw) && trim($raw) !== '') {
                return array_values(array_filter(array_map(static fn ($s) => strtoupper(trim($s)), explode(',', $raw))));
            }
            return [];
        };

        $defaultNormal = $parseSkuList(Setting::get('homepage_default_skin_skus')) ?: self::DEFAULT_HOMEPAGE_SKUS['default'];
        $defaultSens = $parseSkuList(Setting::get('homepage_default_sensitive_skin_skus')) ?: self::DEFAULT_HOMEPAGE_SKUS['default_sensitive'];

        $skuMatrix = [
            'default'           => ['skin_type_id' => null, 'skus' => $defaultNormal],
            'default_sensitive' => ['skin_type_id' => null, 'skus' => $defaultSens],
        ];

        foreach (['oily', 'combination', 'normal', 'dry'] as $typeKey) {
            /** @var SkinType|null $model */
            $model = $byEnLower->get($typeKey);
            $normalSkus = $parseSkuList($model?->recommended_skus_json) ?: self::DEFAULT_HOMEPAGE_SKUS[$typeKey];
            $sensSkus = $parseSkuList($model?->sensitive_recommended_skus_json) ?: self::DEFAULT_HOMEPAGE_SKUS["{$typeKey}_sensitive"];

            $skuMatrix[$typeKey] = ['skin_type_id' => $model?->id, 'skus' => $normalSkus];
            $skuMatrix["{$typeKey}_sensitive"] = ['skin_type_id' => $model?->id, 'skus' => $sensSkus];
        }

        $allSkus = array_values(array_unique(array_merge(...array_column($skuMatrix, 'skus'))));
        $liveBySku = $allSkus !== []
            ? Product::query()
                ->with(['brand', 'category', 'subCategory', 'offers' => fn ($q) => $q->active()])
                ->whereIn('sku', $allSkus)
                ->where('status', 'active')
                ->where('stock', '>', 0)
                ->get()
                ->keyBy(fn (Product $p) => strtoupper(trim((string) $p->sku)))
            : collect();

        $presets = [];
        foreach ($skuMatrix as $key => $entry) {
            $baseType = str_replace('_sensitive', '', $key);
            $isSensKey = str_ends_with($key, '_sensitive');
            $orderedProducts = collect($entry['skus'])
                ->map(fn (string $sku) => $liveBySku->get($sku))
                ->filter()
                ->values();

            $copy = $this->buildSkinRecommendationCopy($baseType, $isSensKey, $isAr);
            $presets[$key] = [
                'skin_type_id'    => $entry['skin_type_id'],
                'skus'            => $entry['skus'],
                'confirm_message' => $copy['confirm_message'],
                'cta_label'       => $copy['cta_label'],
                'products'        => $orderedProducts,
            ];
        }

        $activePreset = $presets[$selectedKey] ?? $presets['default'];

        return [
            'status'  => true,
            'message' => __('messages.skin_types_retrieved_successfully'),
            'data'    => [
                'skin_type'        => $selectedType,
                'skin_type_id'     => $activePreset['skin_type_id'],
                'sensitive'        => $sensitive,
                'threshold'        => 68,
                'confirm_message'  => $activePreset['confirm_message'],
                'cta_label'        => $activePreset['cta_label'],
                'sensitivity_hint' => Setting::getForLocale(
                    'skin_recommendation_sensitivity_hint',
                    $isAr ? 'ar' : 'en',
                    $isAr
                        ? 'الحساسية صفة تُضاف إلى نوع بشرتك، وليست نوعاً خامساً.'
                        : 'Sensitivity is a skin characteristic added to your type, not a fifth skin type.'
                ),
                'bridge_line'      => Setting::getForLocale(
                    'skin_recommendation_bridge_line',
                    $isAr ? 'ar' : 'en',
                    $isAr
                        ? 'هذه منتجات تناسب نوع بشرتك. وللحصول على روتين كامل مرتّب بخطواته، ابدأ تحليل بشرتك.'
                        : 'These products suit your skin type. For a complete step-by-step routine, start your skin analysis.'
                ),
                'products'         => $activePreset['products'],
                'presets'          => $presets,
            ],
        ];
    }

    private function normalizeSkinTypeKey(?string $param, \Illuminate\Support\Collection $allSkinTypes): string
    {
        if ($param === null || trim($param) === '') {
            return 'default';
        }

        $trimmed = strtolower(trim($param));
        if (ctype_digit($trimmed)) {
            $match = $allSkinTypes->firstWhere('id', (int) $trimmed);
            if ($match) {
                $trimmed = strtolower(trim((string) $match->name_en));
            }
        }

        $aliases = [
            'oily' => 'oily', 'دهنية' => 'oily',
            'combination' => 'combination', 'مختلطة' => 'combination',
            'normal' => 'normal', 'عادية' => 'normal',
            'dry' => 'dry', 'جافة' => 'dry',
        ];

        return $aliases[$trimmed] ?? 'default';
    }

    /**
     * @return array{confirm_message: string, cta_label: string}
     */
    private function buildSkinRecommendationCopy(string $baseType, bool $sensitive, bool $isAr): array
    {
        if ($baseType === 'default') {
            return [
                'confirm_message' => $isAr
                    ? ($sensitive
                        ? 'مجموعة متوازنة تناسب معظم أنواع البشرة الحساسة، وفق تقييم KCODE.'
                        : 'مجموعة متوازنة تناسب مختلف أنواع البشرة، وفق تقييم KCODE.')
                    : ($sensitive
                        ? 'Balanced picks suited for sensitive skin across all types, evaluated by KCODE.'
                        : 'Balanced daily essentials suited across skin types, evaluated by KCODE.'),
                'cta_label' => $isAr ? 'عرض جميع المنتجات' : 'Browse All Products',
            ];
        }

        $arNames = ['oily' => 'الدهنية', 'combination' => 'المختلطة', 'normal' => 'العادية', 'dry' => 'الجافة'];
        $enNames = ['oily' => 'Oily', 'combination' => 'Combination', 'normal' => 'Normal', 'dry' => 'Dry'];

        if ($isAr) {
            $label = $arNames[$baseType] ?? $baseType;
            $sensText = $sensitive ? ' والحساسة' : '';

            return [
                'confirm_message' => "اخترنا لك منتجات تناسب البشرة {$label}{$sensText}، وفق تقييم KCODE.",
                'cta_label'       => "عرض جميع المنتجات المناسبة للبشرة {$label}{$sensText}",
            ];
        }

        $label = $enNames[$baseType] ?? ucfirst($baseType);
        $sensPrefix = $sensitive ? 'Sensitive ' : '';

        return [
            'confirm_message' => "Recommended products for {$sensPrefix}{$label} skin, based on KCODE’s evaluation.",
            'cta_label'       => "Browse {$sensPrefix}{$label} Skin Products",
        ];
    }
}
