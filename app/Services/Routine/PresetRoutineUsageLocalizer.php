<?php

namespace App\Services\Routine;

use App\Support\BilingualText;

class PresetRoutineUsageLocalizer
{
    public function translateCommonRoleToEnglish(?string $role): ?string
    {
        if ($role === null || trim($role) === '') {
            return null;
        }
        $normalized = trim($role);
        $clean = BilingualText::cleanEnglish($normalized);
        if ($clean !== null) {
            return $clean;
        }

        $map = [
            'غسول' => 'Cleanser',
            'الغسول' => 'Cleanser',
            'التونر' => 'Toner',
            'تونر' => 'Toner',
            'الإسنس' => 'Essence',
            'الخلاصة المرطبة' => 'Essence',
            'السيروم' => 'Serum',
            'سيروم' => 'Serum',
            'المقشّر' => 'Exfoliator',
            'المقشر' => 'Exfoliator',
            'علاج خفيف' => 'Light Treatment',
            'بعد الحلاقة' => 'Post-Shave Care',
            'سيروم العين' => 'Eye Serum',
            'الماسك الليلي' => 'Overnight Mask',
            'مرطب' => 'Moisturizer',
            'المرطب' => 'Moisturizer',
            'واقي شمس' => 'Sunscreen',
            'واقي الشمس' => 'Sunscreen',
        ];

        return $map[$normalized] ?? null;
    }

    public function translateCommonFrequencyToEnglish(?string $freq): ?string
    {
        if ($freq === null || trim($freq) === '') {
            return null;
        }
        $normalized = trim($freq);
        $clean = BilingualText::cleanEnglish($normalized);
        if ($clean !== null) {
            return $clean;
        }

        $map = [
            'يوميًا.' => 'Daily.',
            'يومياً.' => 'Daily.',
            'يوميًا' => 'Daily',
            'يومياً' => 'Daily',
            'صباحًا.' => 'Morning.',
            'صباحاً.' => 'Morning.',
            'صباحًا ومساءً.' => 'Morning & evening.',
            'صباحاً ومساءً.' => 'Morning & evening.',
            'مساءً.' => 'Evening.',
            'بعد الحلاقة فقط.' => 'After shaving only.',
            'مرتين إلى ثلاث مرات أسبوعياً، بدلاً من المرطب الليلي.' => '2–3 times weekly, instead of your night moisturizer.',
            'مرتين إلى ثلاث مرات أسبوعيًا، بدلاً من المرطب الليلي.' => '2–3 times weekly, instead of your night moisturizer.',
            'مرتين إلى ثلاث مرات أسبوعياً، بدلًا من المرطب الليلي.' => '2–3 times weekly, instead of your night moisturizer.',
            'مرتين إلى ثلاث مرات أسبوعيًا، بدلًا من المرطب الليلي.' => '2–3 times weekly, instead of your night moisturizer.',
        ];

        return $map[$normalized] ?? null;
    }

    public function localizeUsageGuide(?array $usageGuide, string $lang, $routineModel): ?array
    {
        if (!is_array($usageGuide) || empty($usageGuide)) {
            return $usageGuide;
        }

        $productsBySku = $routineModel->items
            ->pluck('product')
            ->filter()
            ->keyBy('sku');

        if ($lang === 'ar') {
            return $usageGuide;
        }

        // Women routine usage_guide_json structure
        if (isset($usageGuide['am_steps']) || isset($usageGuide['pm_standard_steps']) || isset($usageGuide['pm_variants'])) {
            $result = $usageGuide;

            $result['am_title'] = BilingualText::cleanEnglish($usageGuide['am_title_en'] ?? null) ?? 'Morning Steps';
            $result['pm_title'] = BilingualText::cleanEnglish($usageGuide['pm_title_en'] ?? null) ?? 'Evening Steps';
            $result['pm_standard_label'] = BilingualText::cleanEnglish($usageGuide['pm_standard_label_en'] ?? null) ?? 'Regular Evening Routine';
            $result['night_notes'] = BilingualText::cleanEnglish($usageGuide['night_notes_en'] ?? null)
                ?? BilingualText::cleanEnglish($usageGuide['night_notes'] ?? null)
                ?? BilingualText::cleanEnglish($routineModel->card_note_en ?? null);

            if (!empty($usageGuide['am_steps']) && is_array($usageGuide['am_steps'])) {
                $result['am_steps'] = array_map(
                    fn ($step) => $this->localizeWomenUsageStep($step, $productsBySku),
                    $usageGuide['am_steps']
                );
            }

            if (!empty($usageGuide['pm_standard_steps']) && is_array($usageGuide['pm_standard_steps'])) {
                $result['pm_standard_steps'] = array_map(
                    fn ($step) => $this->localizeWomenUsageStep($step, $productsBySku),
                    $usageGuide['pm_standard_steps']
                );
            }

            if (!empty($usageGuide['pm_variants']) && is_array($usageGuide['pm_variants'])) {
                $result['pm_variants'] = array_map(function ($variant) use ($productsBySku) {
                    if (!is_array($variant)) {
                        return $variant;
                    }
                    $variant['label'] = BilingualText::cleanEnglish($variant['label_en'] ?? null)
                        ?? BilingualText::cleanEnglish($variant['label'] ?? null)
                        ?? 'Special Evening Routine';
                    $variant['badge'] = BilingualText::cleanEnglish($variant['badge_en'] ?? null)
                        ?? BilingualText::cleanEnglish($variant['badge'] ?? null);
                    $variant['note'] = BilingualText::cleanEnglish($variant['note_en'] ?? null)
                        ?? BilingualText::cleanEnglish($variant['note'] ?? null);
                    if (!empty($variant['steps']) && is_array($variant['steps'])) {
                        $variant['steps'] = array_map(
                            fn ($step) => $this->localizeWomenUsageStep($step, $productsBySku),
                            $variant['steps']
                        );
                        if (($variant['id'] ?? null) === 'mask' && is_string($variant['note'])) {
                            $hasTonerStep = collect($variant['steps'])->contains(
                                fn ($s) => is_array($s) && str_contains(strtolower((string) ($s['role'] ?? '')), 'toner')
                            );
                            if ($hasTonerStep && str_contains($variant['note'], 'after cleansing and serum')) {
                                $variant['note'] = str_replace(
                                    'after cleansing and serum',
                                    'after cleansing, toner, and serum',
                                    $variant['note']
                                );
                            }
                        }
                    }
                    return $variant;
                }, $usageGuide['pm_variants']);
            }

            return $result;
        }

        // Men routine usage_guide_json structure
        $result = $usageGuide;

        if (!empty($usageGuide['morning_steps']) && is_array($usageGuide['morning_steps'])) {
            $result['morning_steps'] = array_map(
                fn ($step) => $this->localizeMenUsageStep($step, $productsBySku),
                $usageGuide['morning_steps']
            );
        }

        if (!empty($usageGuide['evening_variants']) && is_array($usageGuide['evening_variants'])) {
            $result['evening_variants'] = array_map(function ($variant) use ($productsBySku) {
                if (!is_array($variant)) {
                    return $variant;
                }
                $labelEn = BilingualText::cleanEnglish($variant['label_en'] ?? null)
                    ?? BilingualText::cleanEnglish($variant['label'] ?? null)
                    ?? ((($variant['id'] ?? null) === 'default') ? 'Regular Evenings' : 'Special Evenings');
                $variant['label'] = $labelEn;
                $variant['label_en'] = $labelEn;
                $variant['label_ar'] = $labelEn;

                if (!empty($variant['steps']) && is_array($variant['steps'])) {
                    $variant['steps'] = array_map(
                        fn ($step) => $this->localizeMenUsageStep($step, $productsBySku),
                        $variant['steps']
                    );
                }

                return $variant;
            }, $usageGuide['evening_variants']);
        }

        $notesEn = BilingualText::pickLocalizedArray('en', $usageGuide['notes_ar'] ?? null, $usageGuide['notes_en'] ?? null);
        $result['notes'] = $notesEn;
        $result['notes_en'] = $notesEn;
        $result['notes_ar'] = $notesEn;

        return $result;
    }

    private function localizeWomenUsageStep(array $step, $productsBySku): array
    {
        $sku = $step['sku'] ?? null;
        $prod = $sku ? $productsBySku->get($sku) : null;

        $fixedName = $prod ? $prod->fixedFullName() : (BilingualText::cleanEnglish($step['name'] ?? $step['name_ar'] ?? null) ?? '');
        if ($fixedName !== '') {
            $step['name'] = $fixedName;
            $step['name_ar'] = $fixedName;
        }

        $step['role'] = BilingualText::cleanEnglish($step['role_en'] ?? null)
            ?? $this->translateCommonRoleToEnglish($step['role'] ?? null)
            ?? BilingualText::cleanEnglish($prod?->role_en ?? null)
            ?? ('Step ' . ($step['step_number'] ?? ''));

        $step['application'] = BilingualText::cleanEnglish($step['application_en'] ?? null)
            ?? BilingualText::cleanEnglish($step['application'] ?? null)
            ?? BilingualText::cleanEnglish($prod?->usage_frequency_en ?? null);

        $step['frequency'] = BilingualText::cleanEnglish($step['frequency_en'] ?? null)
            ?? $this->translateCommonFrequencyToEnglish($step['frequency'] ?? null)
            ?? BilingualText::cleanEnglish($prod?->usage_frequency_en ?? null)
            ?? 'Daily.';

        $starterEn = BilingualText::cleanEnglish($step['starter_guide_en'] ?? null)
            ?? BilingualText::cleanEnglish($step['starter_guide'] ?? null);
        $step['starter_guide'] = $starterEn ?? '';

        return $step;
    }

    private function localizeMenUsageStep(array $step, $productsBySku): array
    {
        $sku = $step['sku'] ?? null;
        $prod = $sku ? $productsBySku->get($sku) : null;

        $roleEn = BilingualText::cleanEnglish($step['role_en'] ?? null)
            ?? $this->translateCommonRoleToEnglish($step['role_ar'] ?? null)
            ?? BilingualText::cleanEnglish($prod?->role_en ?? null)
            ?? ('Step ' . ($step['step_number'] ?? ''));

        $instructionEn = BilingualText::cleanEnglish($step['instruction_en'] ?? null)
            ?? BilingualText::cleanEnglish($step['instruction'] ?? null)
            ?? BilingualText::cleanEnglish($step['instruction_ar'] ?? null)
            ?? '';

        $step['role'] = $roleEn;
        $step['role_en'] = $roleEn;
        $step['role_ar'] = $roleEn;

        $step['instruction'] = $instructionEn;
        $step['instruction_en'] = $instructionEn;
        $step['instruction_ar'] = $instructionEn;

        if ($prod) {
            $step['product_name'] = $prod->fixedFullName();
        }

        return $step;
    }
}