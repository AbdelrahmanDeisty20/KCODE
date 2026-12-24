<?php

namespace App\Services\Routine;

use App\Support\BilingualText;
use App\Support\StaticCache;

class PresetRoutineService
{
    private ?PresetRoutineUsageLocalizer $usageLocalizer = null;

    private function usageLocalizer(): PresetRoutineUsageLocalizer
    {
        return $this->usageLocalizer ??= new PresetRoutineUsageLocalizer();
    }

    public function getPresetRoutines()
    {
        return $this->paginateCachedPresetRoutines(
            false,
            'تم جلب الروتينات المجهزة بنجاح.',
            'Preset routines retrieved successfully.'
        );
    }

    /**
     * Paginate cached preset routine cards without hitting the database per request.
     */
    private function paginateCachedPresetRoutines(bool $isForMen, string $messageAr, string $messageEn): array
    {
        $lang = $this->resolveLocale();
        $perPage = min(50, max(1, (int) request()->get('per_page', 10)));
        $genderKey = $isForMen ? 'men' : 'women';

        $items = collect(StaticCache::remember('preset_routines', "list_{$genderKey}_{$lang}", function () use ($isForMen, $lang) {
            $query = $isForMen
                ? \App\Models\PresetRoutine::forMen()
                : \App\Models\PresetRoutine::forWomen();

            $routines = $query->where('status', 'active')
                ->orderBy('id')
                ->with('items.product')
                ->get();

            $formatted = [];
            foreach ($routines as $routineModel) {
                $formatted[] = $this->formatPresetRoutine($routineModel, $lang, false);
            }

            return $formatted;
        }));

        if (request()->boolean('random')) {
            $items = $items->shuffle()->values();
        }

        $paginated = StaticCache::paginateCollection($items, $perPage);

        return [
            'status' => true,
            'message' => $lang === 'ar' ? $messageAr : $messageEn,
            'data' => array_values($paginated->items()),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
                'has_more_pages' => $paginated->hasMorePages(),
            ],
        ];
    }

    /**
     * Get single preset routine details by ID or slug (served from StaticCache).
     */
    public function getPresetRoutineDetails($routineId = null)
    {
        $lang = $this->resolveLocale();
        $lookup = trim((string) ($routineId ?: request()->get('routine_id') ?: request()->get('id') ?: ''));

        $resolvedId = null;
        if ($lookup !== '') {
            $idMap = StaticCache::remember('preset_routines', 'active_lookup_map', function () {
                $rows = \App\Models\PresetRoutine::where('status', 'active')
                    ->select(['id', 'slug'])
                    ->get();

                $map = [];
                foreach ($rows as $row) {
                    $map['id:' . $row->id] = (int) $row->id;
                    if (!empty($row->slug)) {
                        $map['slug:' . $row->slug] = (int) $row->id;
                    }
                }

                return $map;
            });

            $resolvedId = is_numeric($lookup)
                ? ($idMap['id:' . (int) $lookup] ?? ($idMap['slug:' . $lookup] ?? null))
                : ($idMap['slug:' . $lookup] ?? null);
        }

        $payload = $resolvedId !== null
            ? StaticCache::remember('preset_routines', "detail_{$resolvedId}_{$lang}", function () use ($resolvedId, $lang) {
                $routineModel = \App\Models\PresetRoutine::where('status', 'active')
                    ->where('id', $resolvedId)
                    ->with([
                        'items.product' => fn ($q) => $q->withCount('reviews')->withAvg('reviews', 'rating')->with('brand'),
                    ])
                    ->first();

                return $routineModel ? $this->formatPresetRoutine($routineModel, $lang, true) : null;
            })
            : null;

        if (!$payload) {
            return [
                'status' => false,
                'code' => 404,
                'message' => $lang === 'ar' ? 'الروتين المجهّز غير موجود.' : 'Preset routine not found.',
                'data' => null,
            ];
        }

        return [
            'status' => true,
            'message' => $lang === 'ar' ? 'تم جلب تفاصيل الروتين بنجاح.' : 'Routine details retrieved successfully.',
            'data' => $payload,
        ];
    }

    /**
     * Format a single PresetRoutine model.
     */
    private function formatPresetRoutine($routineModel, $lang, $includeItems = false)
    {
        $items = [];
        $totalPrice = 0;
        $previewImages = [];

        foreach ($routineModel->items as $itemModel) {
            $prod = $itemModel->product;
            if (!$prod)
                continue;

            $totalPrice += (float) $prod->price;
            $prodImage = $prod->image_path ?: $prod->image;
            if ($prodImage) {
                $previewImages[] = $prodImage;
            }

            if ($includeItems) {
                $brandImage = $prod->brand ? ($prod->brand->image_path ?: $prod->brand->image) : null;
                $useTimeValue = $this->localizeUseTime($itemModel, $lang);
                $items[] = [
                    'display_order' => (int) $itemModel->display_order,
                    'step_name' => $this->localizeStepName($itemModel, $prod, $lang),
                    'morning' => (bool) $itemModel->morning,
                    'night' => (bool) $itemModel->night,
                    'use_time' => $useTimeValue,
                    'use_time_ar' => $useTimeValue,
                    'reason' => $this->localizeItemReason($itemModel, $prod, $lang),
                    'frequency' => $this->localizeItemFrequency($itemModel, $prod, $lang),
                    'application' => $this->pickLocalized($lang, $itemModel->application_ar, $itemModel->application_en),
                    'starter_guide' => $this->pickLocalized($lang, $itemModel->starter_guide_ar, $itemModel->starter_guide_en),
                    'product' => [
                        'id' => $prod->id,
                        'name' => $prod->fixedFullName(),
                        'name_ar' => $prod->name_ar,
                        'short_name' => $prod->fixedShortName(),
                        'sku' => $prod->sku,
                        'price' => (float) $prod->price,
                        'size' => $prod->localizedSize(),
                        'image' => $prodImage,
                        'average_rating' => (float) $prod->average_rating,
                        'num_reviews' => (int) $prod->num_reviews,
                        'brand' => $prod->brand ? [
                            'id' => $prod->brand->id,
                            'name' => $prod->brand->name_en,
                            'image' => $brandImage,
                        ] : null,
                    ]
                ];
            }
        }

        $titleLocalized = $this->pickLocalized($lang, $routineModel->title_ar, $routineModel->title_en, $routineModel->title_en ?: '');
        $defaultBadge = $lang === 'en'
            ? ($routineModel->is_for_men ? "Men's Care Routine" : 'Selected by KCODE Formulation Review')
            : ($routineModel->is_for_men ? 'عناية مخصصة للرجال' : 'مختارة وفق مراجعة KCODE للمركبات');

        $cover = $routineModel->cover;
        if (is_array($cover)) {
            $cover['alt'] = $lang === 'en'
                ? (BilingualText::cleanEnglish($cover['alt_en'] ?? null) ?? ($titleLocalized ?: ''))
                : ($cover['alt'] ?? ($routineModel->title_ar ?? ''));
        }

        $res = [
            'id' => $routineModel->id,
            'routine_id' => $routineModel->id,
            'slug' => $routineModel->slug,
            'title' => $titleLocalized,
            'subtitle' => $this->pickLocalized($lang, $routineModel->subtitle_ar, $routineModel->subtitle_en),
            'description' => $this->pickLocalized($lang, $routineModel->description_ar, $routineModel->description_en),
            'badge' => $this->pickLocalized($lang, $routineModel->badge_ar, $routineModel->badge_en, $defaultBadge),
            'skin_type' => $this->pickLocalized($lang, $routineModel->skin_type_ar, $routineModel->skin_type_en),
            'goal' => $this->pickLocalized($lang, $routineModel->goal_ar, $routineModel->goal_en),
            'card_note' => $this->pickLocalized($lang, $routineModel->card_note_ar, $routineModel->card_note_en),
            'audience' => $this->pickLocalized($lang, $routineModel->audience_ar, $routineModel->audience_en),
            'timing' => $this->localizeTiming($routineModel->timing_json, $lang),
            'image' => $routineModel->cover_image_url,
            'cover_image' => $routineModel->cover_image_url,
            'cover' => $cover,
            'total_price' => round($totalPrice, 2),
            'products_count' => $routineModel->items->count(),
            'benefits' => $this->pickLocalizedArray($lang, $routineModel->benefits_json, $routineModel->benefits_en_json),
            'preview_images' => $previewImages,
        ];

        if ($includeItems) {
            $complementary = [];
            if (!empty($routineModel->complementary_products_json)) {
                $compIds = array_values(array_filter(array_column($routineModel->complementary_products_json, 'product_id')));
                $compSkus = array_values(array_filter(array_column($routineModel->complementary_products_json, 'sku')));
                $compProducts = (!empty($compIds) || !empty($compSkus))
                    ? \App\Models\Product::with('brand')
                        ->where(function ($q) use ($compIds, $compSkus) {
                            if (!empty($compIds)) {
                                $q->whereIn('id', $compIds);
                            }
                            if (!empty($compSkus)) {
                                $q->orWhereIn('sku', $compSkus);
                            }
                        })
                        ->get()
                    : collect();
                $compById = $compProducts->keyBy('id');
                $compBySku = $compProducts->keyBy('sku');

                foreach ($routineModel->complementary_products_json as $comp) {
                    $prodModel = null;
                    if (!empty($comp['product_id'])) {
                        $prodModel = $compById->get($comp['product_id']);
                    } elseif (!empty($comp['sku'])) {
                        $prodModel = $compBySku->get($comp['sku']);
                    }
                    if ($prodModel) {
                        $whySelectedAr = $comp['why'] ?? $comp['reason'] ?? $comp['support_copy'] ?? ($prodModel->brief_insight_ar ?: $prodModel->why_kcode);
                        $nameForms = array_values(array_filter([
                            strtolower(trim((string) $prodModel->name_en)),
                            strtolower(trim((string) $prodModel->fixedFullName())),
                            strtolower(trim((string) $prodModel->short_name_en)),
                            strtolower(trim((string) $prodModel->fixedShortName())),
                        ]));
                        $isProductNameOnly = static function (?string $text) use ($nameForms): bool {
                            if ($text === null) {
                                return true;
                            }
                            $lower = strtolower(trim($text));
                            return $lower === '' || in_array($lower, $nameForms, true);
                        };

                        $whySelectedEn = null;
                        foreach (['why_en', 'reason_en', 'support_copy_en', 'why', 'reason', 'support_copy'] as $field) {
                            $candidate = BilingualText::cleanEnglish($comp[$field] ?? null);
                            if (!$isProductNameOnly($candidate)) {
                                $whySelectedEn = $candidate;
                                break;
                            }
                        }

                        if ($whySelectedEn === null) {
                            $whySelectedEn = BilingualText::cleanEnglish($prodModel->brief_insight_en ?? null);
                        }

                        $noteLocalized = $this->pickLocalized(
                            $lang,
                            $comp['note'] ?? null,
                            $comp['note_en'] ?? $comp['note'] ?? null
                        );

                        $stepLocalized = $lang === 'en'
                            ? (BilingualText::cleanEnglish($comp['step_en'] ?? $comp['step'] ?? null)
                                ?? BilingualText::cleanEnglish($prodModel->role_en ?? null)
                                ?? 'Complementary Product')
                            : ($comp['step'] ?? ($prodModel->role_ar ?: 'منتج مكمل'));

                        $compEntry = [
                            'product_id' => $prodModel->id,
                            'sku' => $prodModel->sku,
                            'name' => $prodModel->fixedFullName(),
                            'short_name' => $prodModel->fixedShortName(),
                            'name_ar' => $prodModel->name_ar,
                            'brand' => $prodModel->brand?->name_en,
                            'image' => $prodModel->image_path ?: $prodModel->image,
                            'price' => (float) $prodModel->price,
                            'size' => $prodModel->localizedSize(),
                            'why_selected' => $lang === 'en' ? $whySelectedEn : $whySelectedAr,
                            'note' => $noteLocalized,
                            'step' => $stepLocalized,
                        ];

                        if (isset($comp['application']) || isset($comp['application_en'])) {
                            $compEntry['application'] = $this->pickLocalized(
                                $lang,
                                $comp['application'] ?? null,
                                $comp['application_en'] ?? $comp['application'] ?? null
                            );
                        }

                        $complementary[] = $compEntry;
                    } else {
                        $fallbackEntry = [
                            'product_id' => null,
                            'sku' => $comp['sku'] ?? null,
                            'name' => BilingualText::cleanEnglish($comp['name'] ?? null) ?? ($comp['name'] ?? ''),
                            'name_ar' => $comp['name'] ?? '',
                            'why_selected' => $this->pickLocalized(
                                $lang,
                                $comp['why'] ?? $comp['reason'] ?? $comp['support_copy'] ?? null,
                                $comp['why_en'] ?? $comp['reason_en'] ?? $comp['support_copy_en'] ?? $comp['why'] ?? $comp['reason'] ?? null
                            ),
                            'note' => $this->pickLocalized(
                                $lang,
                                $comp['note'] ?? null,
                                $comp['note_en'] ?? $comp['note'] ?? null
                            ),
                            'step' => $lang === 'en'
                                ? (BilingualText::cleanEnglish($comp['step_en'] ?? $comp['step'] ?? null) ?? 'Complementary Product')
                                : ($comp['step'] ?? 'منتج مكمل'),
                        ];
                        if (isset($comp['application']) || isset($comp['application_en'])) {
                            $fallbackEntry['application'] = $this->pickLocalized(
                                $lang,
                                $comp['application'] ?? null,
                                $comp['application_en'] ?? $comp['application'] ?? null
                            );
                        }
                        $complementary[] = $fallbackEntry;
                    }
                }
            }

            $usageGuide = $routineModel->usage_guide_json;

            $res['what_it_offers'] = $this->pickLocalizedArray($lang, $routineModel->what_it_offers_json, $routineModel->what_it_offers_en_json);
            $res['how_to_use'] = $this->pickLocalized($lang, $routineModel->how_to_use_ar, $routineModel->how_to_use_en);
            $res['usage_guide'] = $this->usageLocalizer()->localizeUsageGuide($usageGuide, $lang, $routineModel);
            $res['complementary_products'] = $complementary;
            $res['items'] = $items;
        }

        return $res;
    }

    /**
     * Resolve effective storefront language ('ar' or 'en').
     */
    private function resolveLocale(): string
    {
        $raw = request()->query('lang')
            ?? request()->header('lang')
            ?? request()->header('X-Language')
            ?? app()->getLocale()
            ?? 'ar';

        $normalized = strtolower(trim((string) $raw));
        return str_starts_with($normalized, 'en') ? 'en' : 'ar';
    }

    /**
     * Detect Arabic Unicode characters to prevent Arabic text leaking into English responses.
     */
    private function containsArabic(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }
        return (bool) preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $text);
    }

    /**
     * Return trimmed string only when non-empty and free of Arabic script.
     */
    private function cleanEnglish(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '' || BilingualText::containsArabic($trimmed)) {
            return null;
        }
        return $trimmed;
    }

    /**
     * Pick localized string for the active language with zero Arabic leakage in English mode.
     */
    private function pickLocalized(string $lang, ?string $arValue, ?string $enValue, ?string $enFallback = null): ?string
    {
        if ($lang === 'ar') {
            $trimmedAr = $arValue !== null ? trim($arValue) : '';
            if ($trimmedAr !== '') {
                return $trimmedAr;
            }
            $trimmedEn = $enValue !== null ? trim($enValue) : '';
            return $trimmedEn !== '' ? $trimmedEn : null;
        }

        return BilingualText::cleanEnglish($enValue) ?? BilingualText::cleanEnglish($enFallback);
    }

    /**
     * Pick localized string array (e.g., benefits / what_it_offers / notes).
     */
    private function pickLocalizedArray(string $lang, ?array $arItems, ?array $enItems): array
    {
        $arList = is_array($arItems) ? array_values(array_filter(array_map('strval', $arItems), fn (string $v) => trim($v) !== '')) : [];
        if ($lang === 'ar') {
            return $arList;
        }

        $enList = is_array($enItems)
            ? array_values(array_filter(array_map(fn ($v) => BilingualText::cleanEnglish((string) $v), $enItems)))
            : [];

        if (!empty($enList)) {
            return $enList;
        }

        // Fallback only if legacy column stored English entries (never emit Arabic in EN mode).
        return array_values(array_filter(array_map(fn (string $v) => BilingualText::cleanEnglish($v), $arList)));
    }

    private function localizeTiming(?array $timing, string $lang): ?array
    {
        if (!is_array($timing) || empty($timing)) {
            return null;
        }

        if ($lang === 'ar') {
            return [
                'am' => $timing['am'] ?? ($timing['am_en'] ?? null),
                'pm' => $timing['pm'] ?? ($timing['pm_en'] ?? null),
            ];
        }

        $amEn = BilingualText::cleanEnglish($timing['am_en'] ?? null)
            ?? BilingualText::cleanEnglish($timing['am'] ?? null);
        $pmEn = BilingualText::cleanEnglish($timing['pm_en'] ?? null)
            ?? BilingualText::cleanEnglish($timing['pm'] ?? null);

        return [
            'am' => $amEn,
            'pm' => $pmEn,
        ];
    }

    private function localizeUseTime($itemModel, string $lang): string
    {
        if ($lang === 'ar') {
            if (!empty($itemModel->use_time_ar)) {
                return $itemModel->use_time_ar;
            }
            if ($itemModel->morning && $itemModel->night) {
                return 'صباحاً ومساءً';
            }
            return $itemModel->morning ? 'صباحاً فقط' : 'مساءً فقط';
        }

        $explicitEn = BilingualText::cleanEnglish($itemModel->use_time_en ?? null);
        if ($explicitEn !== null) {
            return $explicitEn;
        }

        $arNormalized = trim((string) ($itemModel->use_time_ar ?? ''));
        $map = [
            'صباحاً ومساءً' => 'Morning & Evening',
            'صباحًا ومساءً' => 'Morning & Evening',
            'صباحاً' => 'Morning',
            'صباحًا' => 'Morning',
            'صباحاً فقط' => 'Morning only',
            'صباحًا فقط' => 'Morning only',
            'مساءً' => 'Evening',
            'مساءً فقط' => 'Evening only',
        ];
        if (isset($map[$arNormalized])) {
            return $map[$arNormalized];
        }

        if ($itemModel->morning && $itemModel->night) {
            return 'Morning & Evening';
        }
        return $itemModel->morning ? 'Morning only' : 'Evening only';
    }

    private function localizeStepName($itemModel, $prod, string $lang): string
    {
        if ($lang === 'ar') {
            return $itemModel->step_name_ar ?: ('الخطوة ' . $itemModel->display_order);
        }

        return BilingualText::cleanEnglish($itemModel->step_name_en ?? null)
            ?? $this->usageLocalizer()->translateCommonRoleToEnglish($itemModel->step_name_ar ?? null)
            ?? BilingualText::cleanEnglish($prod->role_en ?? null)
            ?? ('Step ' . $itemModel->display_order);
    }

    private function localizeItemReason($itemModel, $prod, string $lang): ?string
    {
        if ($lang === 'ar') {
            return $itemModel->reason_ar ?: ($prod->brief_insight_ar ?: $prod->why_kcode);
        }

        return BilingualText::cleanEnglish($itemModel->reason_en ?? null)
            ?? BilingualText::cleanEnglish($prod->brief_insight_en ?? null)
            ?? BilingualText::cleanEnglish($prod->why_kcode_en ?? null);
    }

    private function localizeItemFrequency($itemModel, $prod, string $lang): string
    {
        if ($lang === 'ar') {
            return $itemModel->frequency_ar ?: ($prod->usage_frequency_ar ?: 'التكرار يومياً.');
        }

        return BilingualText::cleanEnglish($itemModel->frequency_en ?? null)
            ?? $this->usageLocalizer()->translateCommonFrequencyToEnglish($itemModel->frequency_ar ?? null)
            ?? BilingualText::cleanEnglish($prod->usage_frequency_en ?? null)
            ?? 'Daily.';
    }


    /**
     * Re-run preset routine seeder and return fresh routines when seeder is installed.
     */
    public function generatePresetRoutines()
    {
        if (!class_exists(\Database\Seeders\PresetRoutineSeeder::class)) {
            return [
                'status' => false,
                'code' => 404,
                'message' => 'Preset routine seeder is not installed.',
            ];
        }

        (new \Database\Seeders\PresetRoutineSeeder())->run();
        StaticCache::forget('preset_routines', 'sitemap');

        return $this->getPresetRoutines();
    }

    /**
     * Get Men's Simple Preset Routines from StaticCache with pagination.
     */
    public function getMenPresetRoutines()
    {
        return $this->paginateCachedPresetRoutines(
            true,
            'تم جلب روتينات الرجال المجهزة بنجاح.',
            'Men preset routines retrieved successfully.'
        );
    }

    /**
     * Generate Men's Simple Preset Routines using seeder when installed.
     */
    public function generateMenPresetRoutines()
    {
        if (!class_exists(\Database\Seeders\MenPresetRoutineSeeder::class)) {
            return [
                'status' => false,
                'code' => 404,
                'message' => 'Men preset routine seeder is not installed.',
            ];
        }

        (new \Database\Seeders\MenPresetRoutineSeeder())->run();
        StaticCache::forget('preset_routines', 'sitemap');

        return $this->getMenPresetRoutines();
    }
}