<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ChatbotSuggestion;
use App\Models\Concern;
use App\Models\Faq;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\ShippingPolicy;
use App\Models\SkinType;
use App\Models\SubCategory;
use App\Support\StaticCache;
use Database\Seeders\Support\PresetRoutineEnglishBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ImportApprovedEnglishPackSeeder extends Seeder
{
    private const BANNED_AUTOMATED_PHRASES = [
        'not established in reviewed images',
        'crafted for step',
        'this description will be updated',
    ];

    private const QUIZ_OPTION_CODE_MAP = [
        'q1' => [
            '1' => 'acne',
            '2' => 'pores',
            '3' => 'blackheads',
            '4' => 'dark_spots',
            '5' => 'dullness',
            '6' => 'redness',
            '7' => 'dryness',
            '8' => 'lines',
            '9' => 'maintain',
        ],
        'q4' => [
            '10' => 'none',
            '11' => 'acne',
            '12' => 'pores',
            '13' => 'blackheads',
            '14' => 'dark_spots',
            '15' => 'dullness',
            '16' => 'redness',
            '17' => 'dryness',
            '18' => 'lines',
            '19' => 'excess_oil',
            '20' => 'eye_dark_circles',
        ],
        'skin_type' => [
            '21' => 'oily',
            '22' => 'combination',
            '23' => 'normal',
            '24' => 'dry',
        ],
        'sensitivity' => [
            '25' => 'yes',
            '26' => 'no',
        ],
    ];

    /**
     * Non-destructively import all client-approved English translations from
     * `01_EN.json` and `02_Routines_APPROVED.json` into English fields only,
     * preserving all Arabic content, prices, stock, and database IDs.
     */
    public function run(): void
    {
        $enPath = base_path('database/seeders/data/en_pack/01_EN.json');
        $rtPath = base_path('database/seeders/data/en_pack/02_Routines_APPROVED.json');

        if (!File::exists($enPath) || !File::exists($rtPath)) {
            throw new RuntimeException('Approved EN translation pack files not found in database/seeders/data/en_pack/.');
        }

        $enPack = json_decode(File::get($enPath), true);
        $rtPack = json_decode(File::get($rtPath), true);

        if (!is_array($enPack) || !is_array($rtPack)) {
            throw new RuntimeException('Invalid JSON inside approved EN translation pack files.');
        }

        $this->assertNoBannedPhrases($enPack['strings'] ?? []);
        $this->assertNoBannedPhrases($rtPack['by_english_key'] ?? []);

        $productsCount = 0;
        $routinesCount = 0;

        DB::transaction(function () use ($enPack, $rtPack, &$productsCount, &$routinesCount): void {
            $productsCount = $this->importProducts($enPack);
            $routinesCount = $this->importRoutines($rtPack);
            $this->importTaxonomyAndSkinTypes($enPack);
            $this->importQuizTranslations($enPack);
            $this->importFaqsChatbotAndShipping($enPack);
        });

        StaticCache::flushAll();
        $this->command?->info("Imported approved EN pack cleanly: {$productsCount} products, {$routinesCount} routines.");
    }

    /**
     * Reject any record containing banned internal-draft or automated template phrases before import.
     *
     * @param  array<string, mixed>  $keyMap
     */
    private function assertNoBannedPhrases(array $keyMap): void
    {
        foreach ($keyMap as $key => $value) {
            if (!is_string($value)) {
                continue;
            }
            $lower = mb_strtolower($value);
            foreach (self::BANNED_AUTOMATED_PHRASES as $phrase) {
                if (str_contains($lower, $phrase)) {
                    throw new RuntimeException("Rejected EN import string [{$key}]: contains banned phrase '{$phrase}'.");
                }
            }
        }
    }

    /**
     * Resolve a key from `strings` via `aliases` without touching keys listed in `preserve_only`.
     */
    private function resolvePackString(array $enPack, ?string $key, int $depth = 0): ?string
    {
        if (empty($key) || $depth > 5) {
            return null;
        }

        $aliases = $enPack['aliases'] ?? [];
        if (isset($aliases[$key])) {
            return $this->resolvePackString($enPack, (string) $aliases[$key], $depth + 1);
        }

        if (isset($enPack['preserve_only'][$key])) {
            return null;
        }

        $value = $enPack['strings'][$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function importProducts(array $enPack): int
    {
        $productsMeta = $enPack['products'] ?? [];
        $bindings = $enPack['bindings'] ?? [];
        $r479Path = base_path('database/seeders/data/r479_products.json');
        $r479Products = File::exists($r479Path) ? (json_decode(File::get($r479Path), true) ?? []) : [];
        $count = 0;

        foreach ($productsMeta as $sku => $meta) {
            $product = Product::with('brand')->where('sku', $sku)->first();
            if (!$product) {
                continue;
            }

            $binding = $bindings[$sku] ?? [];
            $r479TimingAr = $r479Products[$sku]['usage_tiles'][0]['text'] ?? null;
            $this->applyProductTranslations($product, $sku, $meta, $binding, $enPack, is_string($r479TimingAr) ? trim($r479TimingAr) : null);
            $product->save();
            $count++;
        }

        return $count;
    }

    private function applyProductTranslations(Product $product, string $sku, array $meta, array $binding, array $enPack, ?string $r479TimingAr = null): void
    {
        $shortDesc = $this->resolvePackString($enPack, "product.{$sku}.short_description_en");
        $description = $this->resolvePackString($enPack, $binding['summary'] ?? "product.{$sku}.description_en")
            ?? $this->resolvePackString($enPack, "product.{$sku}.description_en")
            ?? $shortDesc;

        if ($shortDesc !== null) {
            $product->brief_insight_en = $shortDesc;
        }
        if ($description !== null) {
            $product->description_en = $description;
            $product->why_kcode_en = $description;
        }

        if ($role = $this->resolvePackString($enPack, "product.{$sku}.role_en")) {
            $product->role_en = $role;
        }
        if ($texture = $this->resolvePackString($enPack, "product.{$sku}.texture_en")) {
            $product->texture_en = $texture;
        }

        $caution = $this->resolvePackString($enPack, $binding['caution'] ?? "product.{$sku}.usage.caution_en")
            ?? $this->resolvePackString($enPack, "product.{$sku}.limitations_notes_en");
        $limitations = $this->resolvePackString($enPack, "product.{$sku}.limitations_notes_en") ?? $caution;

        if ($limitations !== null) {
            $product->limitations_notes_en = $limitations;
        }
        if ($caution !== null || $limitations !== null) {
            $product->safety_notes_en = $caution ?? $limitations;
        }

        $seoDesc = $this->resolvePackString($enPack, $binding['meta_description'] ?? "product.{$sku}.seo.description_en")
            ?? $this->resolvePackString($enPack, "product.{$sku}.seo.description_en")
            ?? $shortDesc;
        if ($seoDesc !== null) {
            $product->meta_description_en = $seoDesc;
            $product->og_description_en = $seoDesc;
        }

        if ($seoTitle = $this->resolvePackString($enPack, "product.{$sku}.seo.title_en")) {
            $product->seo_meta_title_en = $seoTitle;
            $product->og_title_en = $seoTitle;
        }

        // Explicit display overrides documented in 00_START_HERE.html (KC0029 & KC0076)
        if (in_array($sku, ['KC0029', 'KC0076'], true) && !empty($meta['display_name_en'])) {
            $displayName = trim((string) $meta['display_name_en']);
            $brandName = trim((string) ($product->brand?->name_en ?: ($meta['brand'] ?? '')));
            $sizeDisplay = trim((string) ($meta['size_display_en'] ?? ''));

            $fullTitle = ($brandName !== '' && !str_starts_with(strtolower($displayName), strtolower($brandName)))
                ? "{$brandName} {$displayName}"
                : $displayName;

            $product->name_en = $displayName;
            $product->short_name_en = $displayName;
            $product->en_product_title_seo = "{$fullTitle} | KCODE";
            $product->seo_meta_title_en = "{$fullTitle} | KCODE";
            $product->og_title_en = "{$fullTitle} | KCODE";
            $product->image_alt_en = $sizeDisplay !== '' ? "{$fullTitle}, {$sizeDisplay}" : $fullTitle;

            // Keep Arabic SEO titles & alt synced with updated brand/product naming without altering Arabic size
            $product->ar_product_title_seo = "{$fullTitle} | KCODE";
            $product->seo_meta_title_ar = "{$fullTitle} | KCODE";
            $product->og_title_ar = "{$fullTitle} | KCODE";
            $arSize = trim((string) ($product->size ?? ''));
            $product->image_alt_ar = $arSize !== '' ? "{$fullTitle}, {$arSize}" : $fullTitle;

            // Only clean name_ar / short_name_ar if they still carry the stale English/Panthenol/(4EA) strings
            if ($sku === 'KC0029') {
                foreach (['name_ar', 'short_name_ar'] as $arCol) {
                    if (is_string($product->{$arCol}) && str_contains($product->{$arCol}, '(4EA)')) {
                        $product->{$arCol} = $displayName;
                    }
                }
            } elseif ($sku === 'KC0076') {
                foreach (['name_ar', 'short_name_ar'] as $arCol) {
                    if (is_string($product->{$arCol}) && str_contains($product->{$arCol}, 'Panthenol')) {
                        $product->{$arCol} = $displayName;
                    }
                }
            }
        }

        $this->applyProductBenefitsAndUsageJson($product, $sku, $meta, $binding, $enPack, $description, $caution, $r479TimingAr);
        $this->applyProductFaqsJson($product, $binding, $enPack);
        $this->applyProductRoutineStepsJson($product, $sku, $binding, $enPack);
    }

    private function applyProductBenefitsAndUsageJson(
        Product $product,
        string $sku,
        array $meta,
        array $binding,
        array $enPack,
        ?string $description,
        ?string $caution,
        ?string $r479TimingAr = null
    ): void {
        $benefits = [];
        for ($i = 1; $i <= 3; $i++) {
            $title = $this->resolvePackString($enPack, "product.{$sku}.formula_insights.item{$i}.title_en");
            $text = $this->resolvePackString($enPack, "product.{$sku}.formula_insights.item{$i}.text_en");
            if ($title !== null && $text !== null) {
                $benefits[] = ['title' => $title, 'text' => $text];
            }
        }
        if ($benefits !== []) {
            $product->en_key_benefits = $benefits;
        }

        $usageJson = is_array($product->usage_instructions_json) ? $product->usage_instructions_json : [];
        $existingTiles = is_array($usageJson['tiles'] ?? null) ? $usageJson['tiles'] : [];
        $labelKeys = $binding['usage_labels'] ?? [];

        $slotMap = [
            0 => ['label_field' => 'timing_label_en', 'text_field' => 'timing_en', 'note_field' => 'timing_note_en'],
            1 => ['label_field' => 'amount_label_en', 'text_field' => 'amount_en', 'note_field' => 'amount_note_en'],
            2 => ['label_field' => 'application_label_en', 'text_field' => 'application_method_en', 'note_field' => 'application_note_en'],
            3 => ['label_field' => 'gradual_start_label_en', 'text_field' => 'gradual_start_en', 'note_field' => 'gradual_start_note_en'],
        ];

        $enLines = [];
        for ($idx = 0; $idx < 4; $idx++) {
            $tileNum = $idx + 1;
            $label = $this->resolvePackString($enPack, $labelKeys[$idx] ?? null) ?? ($existingTiles[$idx]['label_en'] ?? null);
            $main = $this->resolvePackString($enPack, "product.{$sku}.usage.tile{$tileNum}.main_en") ?? ($existingTiles[$idx]['text_en'] ?? null);
            $sub = $this->resolvePackString($enPack, "product.{$sku}.usage.tile{$tileNum}.sub_en") ?? ($existingTiles[$idx]['note_en'] ?? null);

            $fields = $slotMap[$idx];
            if ($label !== null) {
                $usageJson[$fields['label_field']] = $label;
            }
            if ($main !== null) {
                $usageJson[$fields['text_field']] = $main;
            }
            if ($sub !== null) {
                $usageJson[$fields['note_field']] = $sub;
            }

            if ($idx === 0 && $main !== null) {
                $product->usage_frequency_en = $main;
            }

            $tile = is_array($existingTiles[$idx] ?? null) ? $existingTiles[$idx] : [];
            if ($label !== null) $tile['label_en'] = $label;
            if ($main !== null) $tile['text_en'] = $main;
            if ($sub !== null) $tile['note_en'] = $sub;
            $existingTiles[$idx] = $tile;

            if ($label !== null && $main !== null) {
                $enLines[] = $sub ? "{$label} — {$main}. {$sub}" : "{$label} — {$main}";
            }
        }
        $usageJson['tiles'] = array_values($existingTiles);

        if ($caution !== null) {
            $usageJson['caution_en'] = $caution;
            $enLines[] = "Caution — {$caution}";
        }
        if ($enLines !== []) {
            $product->how_to_use_en = implode("\n", $enLines);
        }

        if (!empty($binding['before_usage'])) {
            $beforeUsageEn = $this->resolvePackString($enPack, (string) $binding['before_usage']);
            if ($beforeUsageEn !== null) {
                $usageJson['before_usage_en'] = $beforeUsageEn;
            }
        }

        if (!empty($binding['timing_icon_override'])) {
            $usageJson['timing_icon_override'] = $binding['timing_icon_override'];
        } else {
            unset($usageJson['timing_icon_override']);
        }

        if (!empty($meta['size_display_en'])) {
            $usageJson['size_display_en'] = trim((string) $meta['size_display_en']);
        }

        // Guard against English leaking into usage_frequency_ar or usageJson['timing'] in DB (e.g. KC0076 on Live)
        $hasArabicText = static fn (?string $val): bool => is_string($val) && preg_match('/[\x{0600}-\x{06FF}]/u', $val) === 1;
        $arTimingFromJson = $hasArabicText($usageJson['timing'] ?? null)
            ? $usageJson['timing']
            : ($hasArabicText($existingTiles[0]['text'] ?? null) ? $existingTiles[0]['text'] : null);
        $canonicalTimingAr = $arTimingFromJson ?: ($hasArabicText($r479TimingAr) ? $r479TimingAr : 'صباحًا ومساءً');

        if (!$hasArabicText($product->usage_frequency_ar)) {
            $product->usage_frequency_ar = $canonicalTimingAr;
        }
        if (!$hasArabicText($usageJson['timing'] ?? null)) {
            $usageJson['timing'] = $canonicalTimingAr;
        }

        $extraSpecs = [];
        foreach ([
            'exfoliant'      => "product.{$sku}.exfoliant_en",
            'application_area' => "product.{$sku}.application_area_en",
            'botanical_oil'  => "product.{$sku}.botanical_oil_en",
            'essential_oil'  => "product.{$sku}.essential_oil_en",
            'essential_oils' => "product.{$sku}.essential_oils_en",
        ] as $specKey => $strKey) {
            if ($val = $this->resolvePackString($enPack, $strKey)) {
                $extraSpecs[$specKey] = $val;
            }
        }
        if ($extraSpecs !== []) {
            $usageJson['extra_specs_en'] = $extraSpecs;
        }

        $verdict = is_array($usageJson['verdict'] ?? null) ? $usageJson['verdict'] : [];
        if ($description !== null) {
            $verdict['note_en'] = $description;
        }
        if ($sensStatus = $this->resolvePackString($enPack, "product.{$sku}.sensitive_status_en")) {
            $verdict['sensitive_status_en'] = $sensStatus;
        }
        if ($sensGuidance = $this->resolvePackString($enPack, "product.{$sku}.sensitive_guidance_en")) {
            $verdict['sensitive_guidance_en'] = $sensGuidance;
        }
        if ($fragrance = $this->resolvePackString($enPack, "product.{$sku}.fragrance_en")) {
            $verdict['fragrance_en'] = $fragrance;
        }
        if ($skinDisplay = $this->resolvePackString($enPack, "product.{$sku}.skin_types.display_en")) {
            $verdict['skin_fit_value_en'] = $skinDisplay;
        }
        unset($verdict['summary_html_en']);
        $usageJson['verdict'] = $verdict;

        $product->usage_instructions_json = $usageJson;
    }

    private function applyProductFaqsJson(Product $product, array $binding, array $enPack): void
    {
        $faqBindings = $binding['faq'] ?? [];
        if ($faqBindings === []) {
            return;
        }

        $existingFaqs = is_array($product->product_faqs_json) ? $product->product_faqs_json : [];
        foreach ($faqBindings as $idx => $pair) {
            $qEn = $this->resolvePackString($enPack, $pair['question'] ?? null);
            $aEn = $this->resolvePackString($enPack, $pair['answer'] ?? null);

            if ($qEn === null || $aEn === null) {
                continue;
            }

            $entry = is_array($existingFaqs[$idx] ?? null)
                ? $existingFaqs[$idx]
                : ['id' => 'faq_' . ($idx + 1)];
            $entry['question_en'] = $qEn;
            $entry['answer_en'] = $aEn;
            $existingFaqs[$idx] = $entry;
        }

        $product->product_faqs_json = array_values($existingFaqs);
    }

    private function applyProductRoutineStepsJson(Product $product, string $sku, array $binding, array $enPack): void
    {
        $stepBindings = $binding['routine_steps'] ?? [];
        $existingSteps = $product->routine_steps_json;

        if ($stepBindings === [] || !is_array($existingSteps) || $existingSteps === []) {
            return;
        }

        foreach ($stepBindings as $idx => $sb) {
            if (!isset($existingSteps[$idx]) || !is_array($existingSteps[$idx])) {
                continue;
            }

            $titleEn = $this->resolvePackString($enPack, $sb['title'] ?? null);
            $noteKey = $sb['note'] ?? null;
            $noteEn = $noteKey !== null
                ? $this->resolvePackString($enPack, $noteKey)
                : ($this->resolvePackString($enPack, "product.{$sku}.routine.step" . ($idx + 1) . '.note_en'));

            if ($titleEn !== null) {
                $existingSteps[$idx]['title_en'] = $titleEn;
            }
            if ($noteEn !== null) {
                $existingSteps[$idx]['subtitle_en'] = $noteEn;
            }
        }

        $product->routine_steps_json = $existingSteps;
    }

    private function importRoutines(array $rtPack): int
    {
        $routinesMeta = $rtPack['routines'] ?? [];
        $ek = $rtPack['by_english_key'] ?? [];
        $count = 0;

        foreach ($routinesMeta as $rid => $rMeta) {
            $isForMen = ($rMeta['route_family'] ?? '') === 'men-preset-routines';
            $slug = (string) ($rMeta['slug'] ?? '');

            $routine = PresetRoutine::where('is_for_men', $isForMen)
                ->where('slug', $slug)
                ->first()
                ?? PresetRoutine::find((int) $rid);

            if (!$routine) {
                continue;
            }

            $get = fn (string $suffix): ?string => isset($ek["routine.{$rid}.{$suffix}"]) && is_string($ek["routine.{$rid}.{$suffix}"])
                ? trim($ek["routine.{$rid}.{$suffix}"])
                : null;

            foreach ([
                'title_en'       => 'title',
                'subtitle_en'    => 'subtitle',
                'description_en' => 'description',
                'card_note_en'   => 'card_note',
                'audience_en'    => 'audience',
                'badge_en'       => 'badge',
                'skin_type_en'   => 'skin_type',
                'goal_en'        => 'goal',
                'how_to_use_en'  => 'how_to_use',
            ] as $column => $suffix) {
                if (($val = $get($suffix)) !== null) {
                    $routine->{$column} = $val;
                }
            }

            $timing = is_array($routine->timing_json) ? $routine->timing_json : [];
            if ($am = $get('timing.am')) $timing['am_en'] = $am;
            if ($pm = $get('timing.pm')) $timing['pm_en'] = $pm;
            $routine->timing_json = $timing;

            $cover = is_array($routine->cover_json) ? $routine->cover_json : [];
            if ($coverAlt = $get('cover.alt')) {
                $cover['alt_en'] = $coverAlt;
                $routine->cover_json = $cover;
            }

            $benefits = [];
            for ($i = 0; $i < 4; $i++) {
                if ($b = $get("benefits.{$i}")) $benefits[] = $b;
            }
            if ($benefits !== []) $routine->benefits_en_json = $benefits;

            $offers = [];
            for ($i = 0; $i < 6; $i++) {
                if ($o = $get("what_it_offers.{$i}")) $offers[] = $o;
            }
            if ($offers !== []) $routine->what_it_offers_en_json = $offers;

            $this->applyRoutineComplementaryJson($routine, (string) $rid, $ek);
            $this->applyRoutineUsageGuideJson($routine, (string) $rid, $slug, $isForMen, $ek);
            $routine->save();

            $this->applyRoutineItemsTranslations($routine, (string) $rid, $slug, $rMeta['items'] ?? [], $ek);
            $count++;
        }

        return $count;
    }

    private function applyRoutineComplementaryJson(PresetRoutine $routine, string $rid, array $ek): void
    {
        $comps = $routine->complementary_products_json;
        if (!is_array($comps) || $comps === []) {
            return;
        }

        foreach ($comps as $idx => $comp) {
            if (!is_array($comp)) {
                continue;
            }
            $prefix = "routine.{$rid}.complementary_products.{$idx}";
            if (isset($ek["{$prefix}.step"])) $comp['step_en'] = $ek["{$prefix}.step"];
            if (isset($ek["{$prefix}.why_selected"])) {
                $comp['why_en'] = $ek["{$prefix}.why_selected"];
                $comp['reason_en'] = $ek["{$prefix}.why_selected"];
            }
            if (isset($ek["{$prefix}.application"])) {
                $comp['application_en'] = $ek["{$prefix}.application"];
            }
            $comps[$idx] = $comp;
        }

        $routine->complementary_products_json = $comps;
    }

    private function applyRoutineUsageGuideJson(PresetRoutine $routine, string $rid, string $slug, bool $isForMen, array $ek): void
    {
        $guide = is_array($routine->usage_guide_json) ? $routine->usage_guide_json : [];
        if ($guide === []) {
            return;
        }

        if ($isForMen) {
            foreach ($guide['morning_steps'] ?? [] as $idx => $step) {
                $prefix = "routine.{$rid}.usage_guide.morning_steps.{$idx}";
                if (isset($ek["{$prefix}.role_en"])) $step['role_en'] = $ek["{$prefix}.role_en"];
                if (isset($ek["{$prefix}.instruction_en"])) $step['instruction_en'] = $ek["{$prefix}.instruction_en"];
                $guide['morning_steps'][$idx] = $step;
            }

            if (isset($guide['evening_variants'][0]) && is_array($guide['evening_variants'][0])) {
                $vPrefix = "routine.{$rid}.usage_guide.evening_variants.0";
                if (isset($ek["{$vPrefix}.label_en"])) {
                    $guide['evening_variants'][0]['label_en'] = $ek["{$vPrefix}.label_en"];
                }
                foreach ($guide['evening_variants'][0]['steps'] ?? [] as $idx => $step) {
                    $sPrefix = "{$vPrefix}.steps.{$idx}";
                    if (isset($ek["{$sPrefix}.role_en"])) $step['role_en'] = $ek["{$sPrefix}.role_en"];
                    if (isset($ek["{$sPrefix}.instruction_en"])) $step['instruction_en'] = $ek["{$sPrefix}.instruction_en"];
                    $guide['evening_variants'][0]['steps'][$idx] = $step;
                }
            }

            $notesEn = [];
            for ($i = 0; $i < 4; $i++) {
                if (isset($ek["routine.{$rid}.usage_guide.notes_en.{$i}"])) {
                    $notesEn[] = $ek["routine.{$rid}.usage_guide.notes_en.{$i}"];
                }
            }
            if ($notesEn !== []) {
                $guide['notes_en'] = $notesEn;
            }

            $routine->usage_guide_json = $guide;
            return;
        }

        // Women / preset routine
        if (isset($ek["routine.{$rid}.usage_guide.am_title"])) $guide['am_title_en'] = $ek["routine.{$rid}.usage_guide.am_title"];
        if (isset($ek["routine.{$rid}.usage_guide.pm_title"])) $guide['pm_title_en'] = $ek["routine.{$rid}.usage_guide.pm_title"];
        if (isset($ek["routine.{$rid}.usage_guide.pm_standard_label"])) $guide['pm_standard_label_en'] = $ek["routine.{$rid}.usage_guide.pm_standard_label"];
        if (isset($ek["routine.{$rid}.usage_guide.night_notes"])) $guide['night_notes_en'] = $ek["routine.{$rid}.usage_guide.night_notes"];

        // Conditional step rule for routine 235 (daily): KC0080 is evening-only
        if ($rid === '235' || $slug === 'daily') {
            $filteredAm = array_values(array_filter(
                $guide['am_steps'] ?? [],
                fn ($s) => is_array($s) && ($s['sku'] ?? null) !== 'KC0080'
            ));
            foreach ($filteredAm as $i => $s) {
                $filteredAm[$i]['step_number'] = $i + 1;
            }
            $guide['am_steps'] = $filteredAm;
        }

        foreach (['am_steps', 'pm_standard_steps'] as $section) {
            foreach ($guide[$section] ?? [] as $idx => $step) {
                $guide[$section][$idx] = $this->applyWomenStepTranslations($step, "routine.{$rid}.usage_guide.{$section}.{$idx}", $ek);
            }
        }

        $guideStepsBySku = [];
        foreach ($guide['am_steps'] ?? [] as $s) {
            if (is_array($s) && !empty($s['sku'])) {
                $guideStepsBySku[$s['sku']] = $s;
            }
        }
        foreach ($guide['pm_standard_steps'] ?? [] as $s) {
            if (is_array($s) && !empty($s['sku'])) {
                $guideStepsBySku[$s['sku']] = $s;
            }
        }

        foreach ($guide['pm_variants'] ?? [] as $vIdx => $variant) {
            if (!is_array($variant)) {
                continue;
            }
            if (($variant['id'] ?? null) === 'mask') {
                // Localize mask variant metadata and every step (including Overnight Mask)
                $hasToner = false;
                $hasEssence = false;
                foreach ($variant['steps'] ?? [] as $s) {
                    $roleText = strtolower((string) (($s['role'] ?? '') . ' ' . ($s['role_en'] ?? '')));
                    if (str_contains($roleText, 'toner') || str_contains($roleText, 'التونر')) {
                        $hasToner = true;
                    }
                    if (str_contains($roleText, 'essence') || str_contains($roleText, 'الإسنس')) {
                        $hasEssence = true;
                    }
                }

                if ($slug === 'pigmentation' || $rid === '231') {
                    $maskNoteDefault = 'On mask nights, the overnight mask replaces your night moisturizer as the final evening step after cleansing and the ANUA serum (on a night without Retino-Mela).';
                    if (is_string($variant['note'] ?? null) && str_contains($variant['note'], 'بعد التنظيف والسيروم')) {
                        $variant['note'] = str_replace(
                            'بعد التنظيف والسيروم.',
                            'بعد التنظيف وسيروم ANUA (في ليلة من دون Retino-Mela).',
                            $variant['note']
                        );
                    }
                } elseif ($hasToner) {
                    $maskNoteDefault = 'On mask nights, the overnight mask replaces your night moisturizer as the final evening step after cleansing, toner, and serum.';
                    if (is_string($variant['note'] ?? null) && str_contains($variant['note'], 'بعد التنظيف والسيروم')) {
                        $variant['note'] = str_replace(
                            'بعد التنظيف والسيروم.',
                            'بعد التنظيف والتونر والسيروم.',
                            $variant['note']
                        );
                    }
                } elseif ($hasEssence) {
                    $maskNoteDefault = 'On mask nights, the overnight mask replaces your night moisturizer as the final evening step after cleansing, essence, and serum.';
                    if (is_string($variant['note'] ?? null) && str_contains($variant['note'], 'بعد التنظيف والسيروم')) {
                        $variant['note'] = str_replace(
                            'بعد التنظيف والسيروم.',
                            'بعد التنظيف والإسنس والسيروم.',
                            $variant['note']
                        );
                    }
                } else {
                    $maskNoteDefault = 'On mask nights, use the overnight mask in place of your night moisturizer.';
                }

                $variant['label_en'] = $variant['label_en'] ?? 'Mask Night (Instead of Moisturizer)';
                $variant['badge_en'] = $variant['badge_en'] ?? '2–3 times weekly (instead of night moisturizer)';
                if (($slug === 'pigmentation' || $rid === '231' || $hasToner || $hasEssence)
                    && (is_string($variant['note_en'] ?? null) && str_contains($variant['note_en'], 'after cleansing and serum')
                        || empty($variant['note_en']))
                ) {
                    $variant['note_en'] = $maskNoteDefault;
                } else {
                    $variant['note_en'] = $variant['note_en'] ?? $maskNoteDefault;
                }
                $variant['steps'] = array_map(
                    fn ($step) => is_array($step) ? $this->localizeMaskVariantStep($step, $guideStepsBySku) : $step,
                    $variant['steps'] ?? []
                );
                $guide['pm_variants'][$vIdx] = $variant;
                continue;
            }

            $vPrefix = "routine.{$rid}.usage_guide.pm_variants.{$vIdx}";
            if (isset($ek["{$vPrefix}.label"])) $variant['label_en'] = $ek["{$vPrefix}.label"];
            if (isset($ek["{$vPrefix}.badge"])) $variant['badge_en'] = $ek["{$vPrefix}.badge"];
            if (isset($ek["{$vPrefix}.note"])) $variant['note_en'] = $ek["{$vPrefix}.note"];
            foreach ($variant['steps'] ?? [] as $sIdx => $step) {
                $variant['steps'][$sIdx] = $this->applyWomenStepTranslations($step, "{$vPrefix}.steps.{$sIdx}", $ek);
            }
            $guide['pm_variants'][$vIdx] = $variant;
        }

        $routine->usage_guide_json = $guide;
    }

    private function localizeMaskVariantStep(array $step, array $guideStepsBySku): array
    {
        $sku = (string) ($step['sku'] ?? '');
        $roleAr = (string) ($step['role'] ?? '');
        $needsEn = static fn (?string $val): bool => $val === null || trim($val) === '' || preg_match('/[\x{0600}-\x{06FF}]/u', $val) === 1;

        if ($sku !== '' && !str_contains($roleAr, 'ماسك') && isset($guideStepsBySku[$sku])) {
            $ref = $guideStepsBySku[$sku];
            foreach (['role_en', 'application_en', 'frequency_en', 'starter_guide_en'] as $field) {
                if (isset($ref[$field]) && !$needsEn($ref[$field])) {
                    $step[$field] = $ref[$field];
                }
            }
        }

        if ($needsEn($step['role_en'] ?? null)) {
            $step['role_en'] = PresetRoutineEnglishBuilder::translateRole($roleAr)
                ?? ('Step ' . ($step['step_number'] ?? 1));
        }

        if ($needsEn($step['application_en'] ?? null) && !empty($step['application'])) {
            $appEn = PresetRoutineEnglishBuilder::translateApplication((string) $step['application']);
            if ($appEn !== null) {
                $step['application_en'] = $appEn;
            }
        }

        if ($needsEn($step['frequency_en'] ?? null) && !empty($step['frequency'])) {
            $freqEn = PresetRoutineEnglishBuilder::translateFrequency((string) $step['frequency']);
            if ($freqEn !== null) {
                $step['frequency_en'] = $freqEn;
            }
        }

        if (!isset($step['starter_guide_en']) || preg_match('/[\x{0600}-\x{06FF}]/u', (string) $step['starter_guide_en']) === 1) {
            $starterEn = !empty($step['starter_guide'])
                ? PresetRoutineEnglishBuilder::translateStarterGuide((string) $step['starter_guide'])
                : '';
            if ($starterEn !== null) {
                $step['starter_guide_en'] = $starterEn;
            }
        }

        return $step;
    }

    private function applyWomenStepTranslations(array $step, string $prefix, array $ek): array
    {
        if (isset($ek["{$prefix}.role"])) $step['role_en'] = $ek["{$prefix}.role"];
        if (isset($ek["{$prefix}.application"])) $step['application_en'] = $ek["{$prefix}.application"];
        if (isset($ek["{$prefix}.frequency"])) $step['frequency_en'] = $ek["{$prefix}.frequency"];
        if (isset($ek["{$prefix}.starter_guide"])) $step['starter_guide_en'] = $ek["{$prefix}.starter_guide"];

        return $step;
    }

    private function applyRoutineItemsTranslations(PresetRoutine $routine, string $rid, string $slug, array $itemSkus, array $ek): void
    {
        $items = $routine->items()->with('product')->orderBy('display_order')->get();
        $bySku = $items->keyBy(fn ($it) => $it->product?->sku ?? '');

        foreach ($itemSkus as $idx => $sku) {
            $item = $bySku->get($sku) ?? $items->get($idx);
            if (!$item) {
                continue;
            }

            $prefix = "routine.{$rid}.items.{$idx}";
            foreach ([
                'step_name_en'     => 'step_name',
                'use_time_en'      => 'use_time',
                'reason_en'        => 'reason',
                'frequency_en'     => 'frequency',
                'application_en'   => 'application',
                'starter_guide_en' => 'starter_guide',
            ] as $column => $suffix) {
                if (isset($ek["{$prefix}.{$suffix}"])) {
                    $item->{$column} = $ek["{$prefix}.{$suffix}"];
                }
            }

            // Enforce evening-only flags for KC0080 in routine 235 (daily)
            if (($rid === '235' || $slug === 'daily') && $sku === 'KC0080') {
                $item->morning = false;
                $item->night = true;
                $item->use_time_ar = 'مساءً فقط';
                $item->use_time_en = $ek["{$prefix}.use_time"] ?? 'Evening only';
            }

            $item->save();
        }
    }

    private function importTaxonomyAndSkinTypes(array $enPack): void
    {
        // 1. Categories (storefront plural EN labels + EN descriptions)
        $categoryMap = [
            1  => ['ar' => ['غسول'],             'en' => ['Cleanser', 'Cleansers'],             'desc' => 'home.source.050'],
            2  => ['ar' => ['تونر'],             'en' => ['Toner', 'Toners'],                   'desc' => 'home.source.053'],
            3  => ['ar' => ['إسنس'],             'en' => ['Essence', 'Essences'],               'desc' => 'home.source.056'],
            4  => ['ar' => ['سيروم وأمبول', 'السيروم'], 'en' => ['Serum', 'Serums & ampoules'], 'desc' => 'home.source.059'],
            5  => ['ar' => ['مرطب'],             'en' => ['Moisturizer', 'Moisturizers'],       'desc' => 'home.source.062'],
            6  => ['ar' => ['واقي شمس'],         'en' => ['Sunscreen', 'Sunscreens'],           'desc' => 'home.source.065'],
            7  => ['ar' => ['العناية بالعين'],   'en' => ['Eye Care', 'Eye care'],              'desc' => 'home.source.068'],
            8  => ['ar' => ['مقشر'],             'en' => ['Exfoliator', 'Exfoliants'],          'desc' => 'home.source.071'],
            9  => ['ar' => ['ماسكات', 'ماسك'],   'en' => ['Mask', 'Masks'],                     'desc' => 'home.source.074'],
            10 => ['ar' => ['العناية بالجسم'],   'en' => ['Body Care', 'Body care'],            'desc' => 'home.source.077'],
        ];

        foreach ($categoryMap as $catId => $meta) {
            $nameEn = $this->resolvePackString($enPack, "shop.taxonomy.category_id.{$catId}.name");
            $descEn = $this->resolvePackString($enPack, $meta['desc']);
            if ($nameEn === null) {
                continue;
            }

            $category = Category::whereIn('name_ar', $meta['ar'])->first()
                ?? Category::whereIn('name_en', $meta['en'])->first();

            if ($category) {
                $category->name_en = $nameEn;
                if ($descEn !== null) {
                    $category->description_en = $descEn;
                }
                $category->save();
            }
        }

        // 2. SubCategories (8, 9, 29, 33, 46): fix both dirty AR labels and EN names
        $subLegacyMap = [
            8  => ['ar' => ['أقراص تونر جل'],              'en' => ['Toner Pad']],
            9  => ['ar' => ['تونر خفيف للعناية بالمسام'],  'en' => []],
            29 => ['ar' => ['إسنس مرطّب بالمكوّنات المخمّرة'], 'en' => []],
            33 => ['ar' => ['فيها 18 لصقة بقطر 10 مم'],    'en' => ['Hydrocolloid Patch']],
            46 => ['ar' => ['بالهارتليف'],                 'en' => ['Micellar Water']],
        ];

        foreach ($enPack['actions']['sub_category_label_pairs'] ?? [] as $pair) {
            $subId = (int) ($pair['sub_category_id'] ?? 0);
            $arLabel = trim((string) ($pair['ar_label'] ?? ''));
            $enName = $this->resolvePackString($enPack, $pair['en_key'] ?? null);
            if ($arLabel === '' || $enName === null) {
                continue;
            }

            $arCandidates = array_values(array_unique(array_merge([$arLabel], $subLegacyMap[$subId]['ar'] ?? [])));
            $enCandidates = array_values(array_unique(array_merge([$enName], $subLegacyMap[$subId]['en'] ?? [])));

            $canonical = $subId > 0 ? SubCategory::find($subId) : null;
            $matched = SubCategory::whereIn('name_ar', $arCandidates)->first()
                ?? SubCategory::whereIn('name_en', $enCandidates)->first();

            $subCategory = $canonical ?? $matched;
            if ($subCategory && $canonical && $matched && $matched->id !== $canonical->id) {
                Product::where('sub_category_id', $matched->id)->update(['sub_category_id' => $canonical->id]);
                $matched->delete();
            }

            if ($subCategory) {
                $subCategory->name_ar = $arLabel;
                $subCategory->name_en = $enName;
                $subCategory->save();
            }
        }

        $this->reconcileAndCleanSubCategories();

        // 3. Concerns (IDs 1..9 + optional 10..11)
        $concernMap = [
            1  => ['ar' => ['الحبوب والبثور'],              'en' => ['Acne & Blemishes', 'Breakouts']],
            2  => ['ar' => ['المسام والرؤوس السوداء'],       'en' => ['Pores & Blackheads', 'Pores & blackheads']],
            3  => ['ar' => ['التصبغات وآثار الحبوب'],       'en' => ['Pigmentation & Dark Spots', 'Dark spots & post-acne marks']],
            4  => ['ar' => ['الحساسية والاحمرار'],           'en' => ['Redness & Irritation', 'Sensitivity & redness']],
            5  => ['ar' => ['ضعف حاجز البشرة'],              'en' => ['Skin Barrier', 'Skin barrier support']],
            6  => ['ar' => ['الجفاف والترطيب'],             'en' => ['Dryness & Hydration', 'Dryness & hydration']],
            7  => ['ar' => ['البهتان والإشراقة'],            'en' => ['Dullness & Lack of Glow', 'Dull skin']],
            8  => ['ar' => ['الخطوط الدقيقة والتجاعيد'],     'en' => ['Wrinkles & Fine Lines', 'Fine lines & wrinkles']],
            9  => ['ar' => ['العناية بمحيط العين'],          'en' => ['Eye Contour Concerns', 'Eye care']],
            10 => ['ar' => ['العناية بالشوائب والمسام'],     'en' => ['Blemish & Pore Care', 'Blackheads & clogged pores']],
            11 => ['ar' => ['تقليل الإفرازات الدهنية'],      'en' => ['Oil Reduction', 'Excess oil & shine']],
        ];

        $totalConcerns = Concern::count();
        foreach ($concernMap as $concernId => $meta) {
            $nameEn = $this->resolvePackString($enPack, "shop.taxonomy.concern_id.{$concernId}.name");
            if ($nameEn === null) {
                continue;
            }

            $concern = Concern::whereIn('name_ar', $meta['ar'])->first()
                ?? Concern::whereIn('name_en', $meta['en'])->first()
                ?? ($totalConcerns >= 9 ? Concern::find($concernId) : null);

            if ($concern) {
                $concern->name_en = $nameEn;
                $concern->save();
            }
        }

        // 4. Skin Types: keep name_en ('Oily', etc.) intact for catalog queries; update description_en only
        $skinTypeDescKeys = [
            'Oily'        => 'quiz.skin_type.option.21.description',
            'Combination' => 'quiz.skin_type.option.22.description',
            'Normal'      => 'quiz.skin_type.option.23.description',
            'Dry'         => 'quiz.skin_type.option.24.description',
        ];
        foreach ($skinTypeDescKeys as $skinNameEn => $strKey) {
            if ($descEn = $this->resolvePackString($enPack, $strKey)) {
                SkinType::where('name_en', $skinNameEn)->update(['description_en' => $descEn]);
            }
        }
    }

    private function importQuizTranslations(array $enPack): void
    {
        $questionOrder = ['q1' => 1, 'q4' => 2, 'skin_type' => 3, 'sensitivity' => 4];

        foreach ($questionOrder as $key => $stepNumber) {
            $question = QuizQuestion::where('key', $key)->orWhere('step_number', $stepNumber)->first();
            if (!$question) {
                continue;
            }

            $question->step_number = $stepNumber;
            if ($stepLabel = $this->resolvePackString($enPack, "quiz.{$key}.step_label")) {
                $question->step_label_en = $stepLabel;
            }
            if ($title = $this->resolvePackString($enPack, "quiz.{$key}.title")) {
                $question->title_en = $title;
            }
            if ($desc = $this->resolvePackString($enPack, "quiz.{$key}.description")) {
                $question->description_en = $desc;
            }
            if ($helper = $this->resolvePackString($enPack, "quiz.{$key}.helper")) {
                $question->helper_en = $helper;
            }
            $question->save();

            $optionCodes = self::QUIZ_OPTION_CODE_MAP[$key] ?? [];
            foreach ($optionCodes as $optNum => $code) {
                $option = QuizOption::where('quiz_question_id', $question->id)
                    ->where('code', $code)
                    ->first();
                if (!$option) {
                    continue;
                }

                if ($optTitle = $this->resolvePackString($enPack, "quiz.{$key}.option.{$optNum}.title")) {
                    $option->title_en = $optTitle;
                }
                if ($key === 'skin_type') {
                    if ($optDesc = $this->resolvePackString($enPack, "quiz.{$key}.option.{$optNum}.description")) {
                        $option->description_en = $optDesc;
                    }
                }
                $option->save();
            }
        }
    }

    private function importFaqsChatbotAndShipping(array $enPack): void
    {
        $shipping = $enPack['actions']['shipping'] ?? [];
        $deliveryAr = trim((string) ($shipping['delivery_ar'] ?? ''));
        $deliveryEn = $this->resolvePackString($enPack, $shipping['delivery_en_key'] ?? 'home.source.023');

        // 1. FAQs 1..6 (non-destructive in-place update preserving IDs and sort order)
        $faqMap = [
            1 => ['ar' => 'هل منتجات KCODE أصلية؟', 'q_key' => 'home.source.155', 'a_key' => 'home.faq.1.answer'],
            2 => ['ar' => 'ما الذي يميّز اختيار المنتجات في KCODE؟', 'q_key' => 'home.source.156', 'a_key' => 'home.faq.2.answer'],
            3 => ['ar' => 'كيف يساعدني تحليل البشرة؟', 'q_key' => 'home.source.157', 'a_key' => 'home.faq.3.answer'],
            4 => ['ar' => 'ماذا لو كانت بشرتي حساسة؟', 'q_key' => 'home.source.158', 'a_key' => 'home.faq.4.answer'],
            5 => ['ar' => 'هل يجب أن أشتري الروتين كاملًا؟', 'q_key' => 'home.source.159', 'a_key' => 'home.faq.5.answer'],
            6 => ['ar' => 'متى يصل طلبي؟', 'q_key' => 'home.source.160', 'a_key' => $shipping['faq_en_key'] ?? 'home.faq.6.answer'],
        ];

        foreach ($faqMap as $sortOrder => $meta) {
            $faq = Faq::where('sort_order', $sortOrder)->orWhere('question_ar', $meta['ar'])->first();
            if (!$faq) {
                continue;
            }

            if ($qEn = $this->resolvePackString($enPack, $meta['q_key'])) {
                $faq->question_en = $qEn;
            }
            if ($aEn = $this->resolvePackString($enPack, $meta['a_key'])) {
                $faq->answer_en = $aEn;
            }
            if ($sortOrder === 6 && $deliveryAr !== '') {
                $faq->answer_ar = "نوصّل {$deliveryAr}";
            }
            $faq->save();
        }

        // 2. Chatbot suggestions 1..5
        $chatbotMap = [
            1 => ['ar' => 'ما هو الروتين المناسب للبشرة الجافة في الشتاء؟', 'key' => 'chatbot.suggestion_winter_dry_skin'],
            2 => ['ar' => 'أفضل سيروم لتفتيح التصبغات والبقع الداكنة؟',      'key' => 'chatbot.suggestion_pigmentation_serum'],
            3 => ['ar' => 'طريقة استخدام واقي الشمس بالشكل الصحيح؟',         'key' => 'chatbot.suggestion_sunscreen_application'],
            4 => ['ar' => 'علاج حب الشباب والحد من إفرازات الدهون؟',        'key' => 'chatbot.suggestion_acne_excess_oil'],
            5 => ['ar' => 'ترتيب خطوات الروتين المسائي قبل النوم؟',          'key' => 'chatbot.suggestion_bedtime_order'],
        ];

        foreach ($chatbotMap as $sortOrder => $meta) {
            $suggestion = ChatbotSuggestion::where('sort_order', $sortOrder)
                ->orWhere('question_ar', $meta['ar'])
                ->first();
            if (!$suggestion) {
                continue;
            }

            if ($qEn = $this->resolvePackString($enPack, $meta['key'])) {
                $suggestion->question_en = $qEn;
                $suggestion->save();
            }
        }

        // 3. Shipping Policy Oman card
        $policy = ShippingPolicy::where('is_active', true)->first();
        if ($policy && is_array($policy->content_ar) && is_array($policy->content_en)) {
            $ar = $policy->content_ar;
            $en = $policy->content_en;

            if (isset($ar['cards'][0]['title']) && str_contains($ar['cards'][0]['title'], 'عُمان') && $deliveryAr !== '') {
                $ar['cards'][0]['subtitle'] = "توصيل سريع {$deliveryAr}";
            }
            if (isset($en['cards'][0]['title']) && str_contains($en['cards'][0]['title'], 'Oman') && $deliveryEn !== null) {
                $en['cards'][0]['subtitle'] = $deliveryEn;
            }

            $policy->content_ar = $ar;
            $policy->content_en = $en;
            $policy->save();
        }
    }

    /**
     * Canonical bilingual names for all official KCODE sub-categories (keyed by lowercase EN name).
     * Shared by both fresh ProductSeeder runs and idempotent ImportApprovedEnglishPackSeeder cleanups.
     *
     * @return array<string, array{ar: string, en: string, category_en?: string}>
     */
    public static function canonicalSubCategoryLabels(): array
    {
        return [
            'toner pads'               => ['ar' => 'وسادات تونر',                 'en' => 'Toner pads',                  'category_en' => 'Toners'],
            'toner'                    => ['ar' => 'تونر',                        'en' => 'Toner',                       'category_en' => 'Toners'],
            'essence'                  => ['ar' => 'إسنس',                        'en' => 'Essence',                     'category_en' => 'Essences'],
            'hydrocolloid pimple patches' => ['ar' => 'لصقات هيدروكولويد للحبوب', 'en' => 'Hydrocolloid pimple patches', 'category_en' => 'Spot Treatment'],
            'micellar cleansing water' => ['ar' => 'ماء تنظيف ميسيلار',           'en' => 'Micellar cleansing water',    'category_en' => 'Cleansers'],
            'active spot patch'        => ['ar' => 'لصقات موضعية للحبوب',         'en' => 'Active Spot Patch',           'category_en' => 'Spot Treatment'],
            'cleansing balm'           => ['ar' => 'بلسم منظف',                   'en' => 'Cleansing Balm',              'category_en' => 'Cleansers'],
            'cleansing bar'            => ['ar' => 'لوح تنظيف للوجه',             'en' => 'Cleansing Bar',               'category_en' => 'Cleansers'],
            'cleansing foam'           => ['ar' => 'غسول رغوي',                   'en' => 'Cleansing Foam',              'category_en' => 'Cleansers'],
            'cleansing gel'            => ['ar' => 'غسول جل',                     'en' => 'Cleansing Gel',               'category_en' => 'Cleansers'],
            'cleansing oil'            => ['ar' => 'زيت تنظيف',                   'en' => 'Cleansing Oil',               'category_en' => 'Cleansers'],
            'cleansing powder'         => ['ar' => 'بودرة تنظيف مقشرة',           'en' => 'Cleansing Powder',            'category_en' => 'Cleansers'],
            'exfoliating liquid'       => ['ar' => 'سائل مقشر',                   'en' => 'Exfoliating Liquid',          'category_en' => 'Exfoliants'],
            'exfoliating pad'          => ['ar' => 'وسادات تقشير',                'en' => 'Exfoliating Pad',             'category_en' => 'Exfoliants'],
            'exfoliating serum'        => ['ar' => 'سيروم مقشر',                  'en' => 'Exfoliating Serum',           'category_en' => 'Exfoliants'],
            'peeling gel'              => ['ar' => 'جل تقشير',                    'en' => 'Peeling Gel',                 'category_en' => 'Exfoliants'],
            'eye balm'                 => ['ar' => 'بلسم للعين',                  'en' => 'Eye Balm',                    'category_en' => 'Eye care'],
            'eye cream'                => ['ar' => 'كريم للعين',                  'en' => 'Eye Cream',                   'category_en' => 'Eye care'],
            'eye patch'                => ['ar' => 'لصقات تحت العين',             'en' => 'Eye Patch',                   'category_en' => 'Eye care'],
            'eye serum'                => ['ar' => 'سيروم للعين',                 'en' => 'Eye Serum',                   'category_en' => 'Eye care'],
            'melting patch'            => ['ar' => 'لصقات ذائبة',                 'en' => 'Melting Patch',               'category_en' => 'Masks'],
            'overnight mask'           => ['ar' => 'ماسك ليلي',                   'en' => 'Overnight Mask',              'category_en' => 'Masks'],
            'overnight mask (peel-off)' => ['ar' => 'ماسك ليلي يُقشّر صباحاً',    'en' => 'Overnight Mask (Peel-off)',   'category_en' => 'Masks'],
            'sheet/hydrogel mask'      => ['ar' => 'ماسك ورقي وهيدروجيل',         'en' => 'Sheet/Hydrogel Mask',         'category_en' => 'Masks'],
            'wash-off clay mask'       => ['ar' => 'ماسك طيني يُشطف',             'en' => 'Wash-off Clay Mask',          'category_en' => 'Masks'],
            'bi-phase cream mist'      => ['ar' => 'رذاذ كريمي ثنائي الطبقة',     'en' => 'Bi-phase Cream Mist',         'category_en' => 'Toners'],
            'capsule mist'             => ['ar' => 'رذاذ كبسولات مرطب',           'en' => 'Capsule Mist',                'category_en' => 'Toners'],
            'serum mist'               => ['ar' => 'سيروم رذاذ',                  'en' => 'Serum Mist',                  'category_en' => 'Toners'],
            'soothing mist'            => ['ar' => 'رذاذ مهدئ',                   'en' => 'Soothing Mist',               'category_en' => 'Toners'],
            'capsule cream'            => ['ar' => 'كريم كبسولات',                'en' => 'Capsule Cream',               'category_en' => 'Moisturizers'],
            'cream'                    => ['ar' => 'كريم مرطب',                   'en' => 'Cream',                       'category_en' => 'Moisturizers'],
            'lotion'                   => ['ar' => 'لوشن مرطب',                   'en' => 'Lotion',                      'category_en' => 'Moisturizers'],
            'spicule cream'            => ['ar' => 'كريم سبيكيول',                'en' => 'Spicule Cream',               'category_en' => 'Moisturizers'],
            'booster'                  => ['ar' => 'معزز للبشرة',                 'en' => 'Booster',                     'category_en' => 'Serums & ampoules'],
            'oil'                      => ['ar' => 'زيت للبشرة',                  'en' => 'Oil',                         'category_en' => 'Serums & ampoules'],
            'serum'                    => ['ar' => 'سيروم',                       'en' => 'Serum',                       'category_en' => 'Serums & ampoules'],
            'spicule shot'             => ['ar' => 'سيروم سبيكيول',                'en' => 'Spicule Shot',                'category_en' => 'Serums & ampoules'],
            'sun cream'                => ['ar' => 'كريم واقي شمس',               'en' => 'Sun Cream',                   'category_en' => 'Sunscreens'],
            'sun essence'              => ['ar' => 'إسنس واقي شمس',               'en' => 'Sun Essence',                 'category_en' => 'Sunscreens'],
            'sun gel'                  => ['ar' => 'جل واقي شمس',                 'en' => 'Sun Gel',                     'category_en' => 'Sunscreens'],
            'sun serum'                => ['ar' => 'سيروم واقي شمس',              'en' => 'Sun Serum',                   'category_en' => 'Sunscreens'],
            'sun stick'                => ['ar' => 'ستيك واقي شمس',               'en' => 'Sun Stick',                   'category_en' => 'Sunscreens'],
            'exfoliating toner'        => ['ar' => 'تونر مقشر',                   'en' => 'Exfoliating Toner',           'category_en' => 'Toners'],
            'toner mist'               => ['ar' => 'تونر رذاذ',                   'en' => 'Toner Mist',                  'category_en' => 'Toners'],
            'body cleanser'            => ['ar' => 'غسول للجسم',                  'en' => 'Body Cleanser',               'category_en' => 'Body care'],
            'body exfoliating spray'   => ['ar' => 'بخاخ مقشر للجسم',             'en' => 'Body Exfoliating Spray',      'category_en' => 'Body care'],
            'body peeling treatment'   => ['ar' => 'مقشر للجسم',                  'en' => 'Body Peeling Treatment',      'category_en' => 'Body care'],
            'body wash'                => ['ar' => 'سائل استحمام للجسم',          'en' => 'Body Wash',                   'category_en' => 'Body care'],
            'neck cream'               => ['ar' => 'كريم للرقبة',                 'en' => 'Neck Cream',                  'category_en' => 'Body care'],
            'lip mask'                 => ['ar' => 'ماسك للشفاه',                 'en' => 'Lip Mask',                    'category_en' => 'Masks'],
            'lip serum'                => ['ar' => 'سيروم للشفاه',                'en' => 'Lip Serum',                   'category_en' => 'Serums & ampoules'],
        ];
    }

    /**
     * Deduplicate repeated sub_categories (e.g. duplicate 'Toner' / 'Active Spot Patch')
     * and replace generic/sentence-long Arabic labels with canonical sub-category titles.
     */
    private function reconcileAndCleanSubCategories(): void
    {
        $canonicalMap = self::canonicalSubCategoryLabels();
        $aliasToCanonicalKey = [
            'toner pad'          => 'toner pads',
            'hydrocolloid patch' => 'hydrocolloid pimple patches',
            'micellar water'     => 'micellar cleansing water',
        ];
        $protectedIds = [8, 9, 29, 33, 46];

        $spotCategoryId = Category::where('name_en', 'Spot Treatment')->value('id');
        $categoriesByEnLower = Category::all()->keyBy(fn (Category $c) => strtolower(trim((string) $c->name_en)));

        $grouped = SubCategory::withCount('products')->orderBy('id')->get()->groupBy(function (SubCategory $sub) use ($aliasToCanonicalKey) {
            $rawLower = strtolower(trim((string) $sub->name_en));

            return $aliasToCanonicalKey[$rawLower] ?? $rawLower;
        });

        foreach ($grouped as $canonicalKey => $rows) {
            $meta = $canonicalMap[$canonicalKey] ?? null;

            if ($rows->count() > 1) {
                $expectedCategoryId = null;
                if ($meta && !empty($meta['category_en'])) {
                    $catKey = strtolower($meta['category_en']);
                    $expectedCategoryId = $categoriesByEnLower->get($catKey)?->id;
                }

                $keeper = $rows->first(fn (SubCategory $r) => in_array((int) $r->id, $protectedIds, true))
                    ?? ($expectedCategoryId ? $rows->firstWhere('category_id', $expectedCategoryId) : null)
                    ?? $rows->sortByDesc('products_count')->first()
                    ?? $rows->first();

                $dupIds = $rows->where('id', '!=', $keeper->id)->pluck('id')->all();
                if ($dupIds !== []) {
                    Product::whereIn('sub_category_id', $dupIds)->update(['sub_category_id' => $keeper->id]);
                    SubCategory::whereIn('id', $dupIds)->delete();
                }
            } else {
                $keeper = $rows->first();
            }

            if (!$keeper) {
                continue;
            }

            if ($meta) {
                $dirty = false;
                if ($keeper->name_ar !== $meta['ar']) {
                    $keeper->name_ar = $meta['ar'];
                    $dirty = true;
                }
                if ($keeper->name_en !== $meta['en']) {
                    $keeper->name_en = $meta['en'];
                    $dirty = true;
                }
                if ($canonicalKey === 'active spot patch' && $spotCategoryId && (int) $keeper->category_id !== (int) $spotCategoryId) {
                    $keeper->category_id = $spotCategoryId;
                    $dirty = true;
                }
                if ($dirty) {
                    $keeper->save();
                }
            }
        }
    }
}
