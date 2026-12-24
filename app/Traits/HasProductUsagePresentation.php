<?php

namespace App\Traits;

trait HasProductUsagePresentation
{
    /**
     * Resolve raw usage_instructions_json merged with catalog seed tiles if empty.
     *
     * @return array{raw: array<string, mixed>, tiles: array<int, array<string, mixed>>}
     */
    protected function resolveRawUsageSource(): array
    {
        $raw = is_array($this->usage_instructions_json) ? $this->usage_instructions_json : [];
        $tiles = is_array($raw['tiles'] ?? null) ? $raw['tiles'] : [];

        return ['raw' => $raw, 'tiles' => $tiles];
    }

    protected function translateUsageTileLabelEn(?string $rawLabel, string $fallback): string
    {
        $direct = $this->firstNonArabic([$rawLabel]);
        if ($direct !== null) {
            return $direct;
        }

        $label = trim((string) $rawLabel);
        $map = [
            'التوقيت والترتيب' => 'Timing & Order',
            'التوقيت والتكرار' => 'Timing & Frequency',
            'التوقيت' => 'Timing',
            'الكمية والتوزيع' => 'Amount & Application',
            'الكمية حسب البشرة' => 'Amount by Skin Type',
            'الكمية' => 'Amount',
            'طريقة التطبيق' => 'Application Method',
            'طريقة الوضع' => 'Application',
            'التوزيع والامتصاص' => 'Distribution & Absorption',
            'الترتيب والترطيب' => 'Routine Order & Moisture',
            'التطبيق' => 'Application',
            'المدة وإكمال الروتين' => 'Duration & Routine Completion',
            'احتياطات الاستخدام' => 'Precautions',
            'الحماية والتثبيت' => 'Sun Protection',
            'التدرّج' => 'Gradual Start',
            'التدرج' => 'Gradual Start',
            'بعد الكريم' => 'Next Step',
            'صباحًا' => 'Morning',
            'صباحاً' => 'Morning',
            'العناية المصاحبة' => 'Complementary Care',
        ];

        return $map[$label] ?? $fallback;
    }

    /**
     * Build the 4 structured usage tile definitions for either Arabic or English.
     *
     * @return array<string, mixed>
     */
    protected function buildLocalizedUsageFields(array $raw, array $tiles, bool $isAr): array
    {
        $specs = [
            [
                'label_field' => 'timing_label',
                'text_field' => 'timing',
                'note_field' => 'timing_note',
                'ar_defaults' => ['التوقيت', $this->usage_frequency_ar ?: 'استخدام يومي', 'بعد التدرّج في الاستخدام.'],
                'en_defaults' => ['Timing', $this->english_usage_frequency, 'After gradually introducing into your routine.'],
            ],
            [
                'label_field' => 'amount_label',
                'text_field' => 'amount',
                'note_field' => 'amount_note',
                'ar_defaults' => ['الكمية', 'بضع قطرات', 'على المناطق المستهدفة.'],
                'en_defaults' => ['Amount', 'Moderate amount / A few drops', 'On targeted areas or entire face.'],
            ],
            [
                'label_field' => 'application_label',
                'text_field' => 'application_method',
                'note_field' => 'application_note',
                'ar_defaults' => ['طريقة الوضع', 'ربّت بلطف', 'حتى الامتصاص، قبل المرطب.'],
                'en_defaults' => ['Application', 'Gently pat onto skin', 'Until fully absorbed, before moisturizer.'],
            ],
            [
                'label_field' => 'gradual_start_label',
                'text_field' => 'gradual_start',
                'note_field' => 'gradual_start_note',
                'ar_defaults' => ['التدرّج', 'ابدأ تدريجيًا', 'وزِد التكرار حسب تحمّل بشرتك.'],
                'en_defaults' => ['Introduction', 'Start gradually', 'Increase frequency according to your skin tolerance.'],
            ],
        ];

        $output = [];
        $localizedTiles = [];

        foreach ($specs as $idx => $spec) {
            $tile = is_array($tiles[$idx] ?? null) ? $tiles[$idx] : [];
            $labelField = $spec['label_field'];
            $textField = $spec['text_field'];
            $noteField = $spec['note_field'];

            if ($isAr) {
                $label = !empty($raw[$labelField]) ? $raw[$labelField] : ($tile['label'] ?? $spec['ar_defaults'][0]);
                $text = !empty($raw[$textField]) ? $raw[$textField] : ($tile['text'] ?? ($tile['value'] ?? $spec['ar_defaults'][1]));
                $note = !empty($raw[$noteField]) ? $raw[$noteField] : ($tile['note'] ?? $spec['ar_defaults'][2]);
            } else {
                $label = $this->firstNonArabic([
                    $raw["{$labelField}_en"] ?? null,
                    $tile['label_en'] ?? null,
                ]) ?: $this->translateUsageTileLabelEn($tile['label'] ?? ($raw[$labelField] ?? null), $spec['en_defaults'][0]);

                $text = $this->firstNonArabic([
                    $raw["{$textField}_en"] ?? null,
                    $tile['text_en'] ?? null,
                    $tile['value_en'] ?? null,
                    $tile['text'] ?? null,
                    $tile['value'] ?? null,
                    $raw[$textField] ?? null,
                ]) ?: $spec['en_defaults'][1];

                $note = $this->firstNonArabic([
                    $raw["{$noteField}_en"] ?? null,
                    $tile['note_en'] ?? null,
                    $tile['note'] ?? null,
                    $raw[$noteField] ?? null,
                ]) ?: $spec['en_defaults'][2];
            }

            $output[$labelField] = $label;
            $output[$textField] = $text;
            $output[$noteField] = $note;

            $tileEntry = [
                'label' => $label,
                'text' => $text,
                'note' => $note,
            ];
            $override = $raw['timing_icon_override'] ?? null;
            if (is_array($override) && (int) ($override['tile'] ?? 0) === ($idx + 1) && !empty($override['icon'])) {
                $tileEntry['icon'] = $override['icon'];
            }

            $localizedTiles[] = $tileEntry;
        }

        if ($isAr && !empty($tiles)) {
            $override = $raw['timing_icon_override'] ?? null;
            if (is_array($override) && !empty($override['icon'])) {
                $tileIdx = max(0, ((int) ($override['tile'] ?? 1)) - 1);
                if (isset($tiles[$tileIdx]) && is_array($tiles[$tileIdx])) {
                    $tiles[$tileIdx]['icon'] = $override['icon'];
                }
            }
            $output['localized_tiles'] = $tiles;
        } else {
            $output['localized_tiles'] = $localizedTiles;
        }

        return $output;
    }

    /**
     * Format clean English multi-line usage instructions when how_to_use_en is unavailable.
     */
    public function formatEnglishHowToUseLines(): ?string
    {
        ['raw' => $raw, 'tiles' => $tiles] = $this->resolveRawUsageSource();
        if (empty($raw) && empty($tiles)) {
            return null;
        }

        $fields = $this->buildLocalizedUsageFields($raw, $tiles, false);
        $lines = [];
        foreach ($fields['localized_tiles'] as $tile) {
            if (!empty($tile['label']) && !empty($tile['text'])) {
                $lines[] = "{$tile['label']} — {$tile['text']}";
            }
        }

        return !empty($lines) ? implode("\n", $lines) : null;
    }

    protected function resolveEnglishSkinFitValue(): string
    {
        if ($this->relationLoaded('skinTypes') || $this->skinTypes()->exists()) {
            $names = $this->skinTypes
                ->map(fn ($skinType) => $this->firstNonArabic([$skinType->name_en ?? null, $skinType->name ?? null]))
                ->filter()
                ->values()
                ->all();

            if (!empty($names)) {
                return implode(' · ', $names);
            }
        }

        return 'Oily · Combination · Normal · Dry';
    }

    protected function localizeVerdict(?array $verdict, bool $isAr): ?array
    {
        if ($verdict === null && $isAr) {
            return null;
        }

        if ($isAr) {
            return $verdict;
        }

        if (empty($verdict)) {
            return null;
        }

        $note = $this->firstNonArabic([
            $verdict['note_en'] ?? null,
            $verdict['note'] ?? null,
        ]) ?: $this->english_description;

        $skinFitValue = $this->firstNonArabic([
            $verdict['skin_fit_value_en'] ?? null,
            $verdict['skin_fit_value'] ?? null,
        ]) ?: $this->resolveEnglishSkinFitValue();

        $skinFitGuidance = $this->firstNonArabic([
            $verdict['skin_fit_guidance_en'] ?? null,
            $verdict['skin_fit_guidance'] ?? null,
        ]) ?: '';

        $sensitiveStatus = $this->english_sensitive_status;
        $sensitiveGuidance = $this->english_sensitive_guidance;
        $fragrance = $this->english_fragrance;
        $actives = $this->firstNonArabic([
            $verdict['actives_en'] ?? null,
            $verdict['actives'] ?? null,
            $this->primary_keyword_en,
        ]) ?: $this->fixedShortName();

        $summaryHtml = $this->firstNonArabic([$verdict['summary_html_en'] ?? null]);
        if ($summaryHtml === null && !empty($verdict['summary_html'])) {
            $guidanceHtml = $sensitiveGuidance
                ? '<p class="fit-guidance">' . e($sensitiveGuidance) . '</p>'
                : '';

            $summaryHtml = '<article class="kcode-verdict" aria-labelledby="verdict-title">'
                . '<div class="verdict-top"><h2 id="verdict-title" class="verdict-label"><bdi>KCODE</bdi> Summary</h2></div>'
                . '<div class="verdict-body"><p class="verdict-note master-copy">' . e($note) . '</p>'
                . '<div class="verdict-audience" aria-label="Skin compatibility">'
                . '<div class="fit-item"><span class="fit-label">Suitable Skin Types</span><strong class="fit-value">' . e($skinFitValue) . '</strong></div>'
                . '<section class="fit-item fit-sensitive" aria-label="For Sensitive Skin"><div class="sensitive-head"><span class="fit-label">For Sensitive Skin</span><strong class="fit-value fit-status">' . e($sensitiveStatus) . '</strong></div>' . $guidanceHtml . '</section>'
                . '</div></div></article>';
        }

        return [
            'note' => $note,
            'skin_fit_value' => $skinFitValue,
            'skin_fit_guidance' => $skinFitGuidance,
            'sensitive_status' => $sensitiveStatus,
            'sensitive_guidance' => $sensitiveGuidance,
            'fragrance' => $fragrance,
            'actives' => $actives,
            'summary_html' => $summaryHtml,
        ];
    }

    /**
     * Get structured 4-tile usage instructions (Timing, Amount, Method, Gradual Introduction).
     */
    public function getUsageInstructionsAttribute(): ?array
    {
        ['raw' => $raw, 'tiles' => $tiles] = $this->resolveRawUsageSource();
        if (empty($raw) && empty($tiles)) {
            return null;
        }

        $isAr = $this->isArabicLocale();
        $fields = $this->buildLocalizedUsageFields($raw, $tiles, $isAr);
        $localizedTiles = $fields['localized_tiles'];
        unset($fields['localized_tiles']);

        $caution = $isAr
            ? ($raw['caution'] ?? $this->limitations_notes)
            : ($this->firstNonArabic([$raw['caution_en'] ?? null, $raw['caution'] ?? null]) ?: $this->english_limitations_notes);

        $extraUsage = [
            'caution' => $caution,
            'tiles' => $localizedTiles,
            'benefits' => $this->key_benefits,
            'verdict' => $this->localizeVerdict($raw['verdict'] ?? null, $isAr),
            'raw_how_to_use' => $this->how_to_use,
        ];

        if (!empty($raw['timing_icon_override']['icon'])) {
            $extraUsage['timing_icon'] = $raw['timing_icon_override']['icon'];
        }

        $beforeUsage = $isAr
            ? ($raw['before_usage'] ?? null)
            : ($this->firstNonArabic([$raw['before_usage_en'] ?? null, $raw['before_usage'] ?? null]));
        if (!empty($beforeUsage)) {
            $extraUsage['before_usage'] = $beforeUsage;
        }

        return array_merge($fields, $extraUsage);
    }
}