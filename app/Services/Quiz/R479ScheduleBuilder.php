<?php

namespace App\Services\Quiz;

use App\Models\Product;
use App\Models\Setting;
use App\Services\R479EngineService;
use App\Support\BilingualText;

class R479ScheduleBuilder
{
    public function __construct(private R479EngineService $engine) {}


    /**
     * Resolve display_role_ar when a fallback SKU is used outside the 728 full-stock matrix.
     */
    public function resolveDisplayRoleAr(string $sku, array $roles, array $effectiveGoals): string
    {
        if (in_array('cleanser', $roles, true)) {
            return 'الغسول';
        }
        if (in_array('moisturizer', $roles, true)) {
            return 'المرطب';
        }
        if (in_array('sunscreen', $roles, true)) {
            return 'واقي الشمس';
        }
        if (in_array('supplement', $roles, true)) {
            return 'عناية مكمّلة';
        }

        $labelsForSku = $this->engine->getDatasetValue('displayLabels')[$sku] ?? [];
        if (count($labelsForSku) === 1) {
            return $labelsForSku[0];
        }

        if ($roles === ['toner']) {
            return 'التونر';
        }

        // Treatment role label
        [$primary, $secondary] = $effectiveGoals;
        $goalNames = [];
        if (in_array('treatment1', $roles, true) && $primary) {
            $goalNames[] = R479EngineService::TREATMENT_GOAL_DISPLAY_AR[$primary] ?? $primary;
        }
        if (in_array('treatment2', $roles, true) && $secondary && $secondary !== $primary) {
            $goalNames[] = R479EngineService::TREATMENT_GOAL_DISPLAY_AR[$secondary] ?? $secondary;
        }
        $goalNames = array_values(array_unique($goalNames));

        $cat = strtolower($this->engine->getDatasetValue('masterBySku')[$sku]['Category'] ?? 'serum');
        $prefix = match (true) {
            in_array('toner', $roles, true) || str_contains($cat, 'toner') => 'تونر',
            str_contains($cat, 'eye') => 'كريم عين',
            str_contains($cat, 'cream') || str_contains($cat, 'moisturizer') => 'كريم',
            str_contains($cat, 'ampoule') => 'أمبول',
            str_contains($cat, 'oil') => 'زيت',
            default => 'سيروم',
        };

        if (!empty($goalNames)) {
            return $prefix . ' للعناية بـ' . implode(' و', $goalNames);
        }

        return $labelsForSku[0] ?? 'العناية المركّزة';
    }

    /**
     * Exact port of frontend/presentation.js::usagePlan() & guide()
     */
    public function buildUsageSchedule(array $selectedItems, string $lang = 'ar'): array
    {
        $isEn = $this->isEnglishLocale($lang);
        $itemsWithPolicy = array_values(array_filter($selectedItems, fn (array $p) => !empty($p['usage_policy'])));

        $sortByOrder = function (array $list): array {
            usort($list, function (array $a, array $b) {
                $oa = (int) ($a['usage_policy']['order'] ?? 0);
                $ob = (int) ($b['usage_policy']['order'] ?? 0);
                if ($oa !== $ob) {
                    return $oa <=> $ob;
                }
                return strcmp($a['sku'], $b['sku']);
            });
            return $list;
        };

        $morning = [];
        $evening = [];

        foreach ($itemsWithPolicy as $p) {
            $period = $p['usage_policy']['period'] ?? 'both';
            $family = $p['usage_policy']['family'] ?? 'daily';

            if ($period === 'morning' || ($period === 'both' && $family !== 'gradual')) {
                $morning[] = $p;
            }
            if ($period === 'evening' || ($period === 'both' && $family !== 'gradual')) {
                $evening[] = $p;
            }
            // Azelaic / gradual with period=both: show once in the morning
            if ($family === 'gradual' && $period === 'both') {
                $morning[] = $p;
            }
        }

        $morning = $sortByOrder($morning);
        $evening = $sortByOrder($evening);

        $retinoids = array_values(array_filter($itemsWithPolicy, fn (array $p) => ($p['usage_policy']['family'] ?? '') === 'retinoid'));
        $exfoliants = array_values(array_filter($itemsWithPolicy, fn (array $p) => ($p['usage_policy']['family'] ?? '') === 'exfoliant'));

        $separateNights = (count($retinoids) + count($exfoliants)) > 1;
        $defaultConflictNote = $isEn
            ? 'Exfoliant & Retinoid: Use on separate nights, never together. Do not combine two retinoids.'
            : 'المقشّر والريتينويد: ليالٍ منفصلة، وليس معًا. لا تجمع ريتينويدين.';
        $eveningNote = $separateNights
            ? Setting::getForLocale('routine_separate_nights_warning', $lang, $defaultConflictNote)
            : '';

        $formatStep = function (array $p) use ($isEn): array {
            $displayRole = $isEn
                ? (BilingualText::cleanEnglish($p['display_role_en'] ?? null)
                    ?? $this->translateDisplayRoleToEn($p['display_role_ar'] ?? null)
                    ?? 'Skincare Step')
                : ($p['display_role_ar'] ?? '');

            $usageShort = $isEn
                ? (BilingualText::cleanEnglish($p['usage_short_en'] ?? null)
                    ?? $this->translateUsageShortToEn($p['usage_short_ar'] ?? $p['usage_text_ar'] ?? null, $p['sku'] ?? '')
                    ?? '')
                : ($p['usage_short_ar'] ?? $p['usage_text_ar'] ?? '');

            $usageNotice = $isEn
                ? (BilingualText::cleanEnglish($p['usage_notice_en'] ?? null)
                    ?? $this->translateUsageNoticeToEn($p['usage_notice_ar'] ?? null))
                : ($p['usage_notice_ar'] ?? '');

            return [
                'sku' => $p['sku'],
                'brand' => $p['brand'],
                'name' => $p['name'],
                'display_role' => $displayRole,
                'display_role_ar' => $displayRole,
                'usage_short' => $usageShort,
                'usage_short_ar' => $usageShort,
                'usage_notice' => $usageNotice,
                'usage_notice_ar' => $usageNotice,
                'order' => $p['usage_policy']['order'] ?? 0,
                'family' => $p['usage_policy']['family'] ?? 'daily',
                'label' => '', // Empty per canonical R479 spec so redundant inline badge is not rendered in usage view
            ];
        };

        return [
            'morning' => [
                'slot' => 'morning',
                'label' => Setting::getForLocale('routine_slot_morning_label', $lang, $isEn ? 'Morning' : 'صباحًا'),
                'note' => '',
                'steps' => array_map($formatStep, $morning),
            ],
            'evening' => [
                'slot' => 'evening',
                'label' => Setting::getForLocale('routine_slot_evening_label', $lang, $isEn ? 'Evening' : 'مساءً'),
                'note' => $eveningNote,
                'steps' => array_map($formatStep, $evening),
            ],
            'separate_nights_warning' => $eveningNote ?: null,
        ];
    }

    /**
     * Build usage schedule directly from an arbitrary list of SKUs (core + supplements).
     */
    public function buildScheduleFromSkus(array $skus, string $lang = 'ar'): array
    {
        $this->engine->ensureLoaded();
        $isEn = $this->isEnglishLocale($lang);
        $items = [];
        $masks = ['KC0184', 'KC0185', 'KC0189', 'KC0207'];

        $normalizedSkus = array_values(array_unique(array_filter(array_map(fn ($s) => strtoupper(trim((string) $s)), $skus))));
        $productsBySku = !empty($normalizedSkus)
            ? Product::with('brand')->whereIn('sku', $normalizedSkus)->get()->keyBy('sku')
            : collect();

        foreach ($skus as $sku) {
            $sku = strtoupper(trim($sku));
            $dbProd = $productsBySku->get($sku);
            $usageJson = is_array($dbProd?->usage_instructions_json) ? $dbProd->usage_instructions_json : [];
            $p = $this->engine->getDatasetValue('masterBySku')[$sku] ?? [];
            $policy = $this->engine->getDatasetValue('usagePolicies')[$sku] ?? null;
            $shortAr = $this->engine->getDatasetValue('usageShort')[$sku] ?? null;

            $displayRoleAr = 'العناية';
            $displayRoleEn = 'Skincare Step';
            if (in_array($sku, $masks, true)) {
                $displayRoleAr = 'القناع';
                $displayRoleEn = 'Hydrating Mask';
            } elseif ($sku === 'KC0173') {
                $displayRoleAr = 'لصقات العين';
                $displayRoleEn = 'Under-Eye Patches';
            } elseif ($sku === 'KC0078') {
                $displayRoleAr = 'سيروم العين';
                $displayRoleEn = 'Eye Serum';
            } elseif ($sku === 'KC0153') {
                $displayRoleAr = 'لصقات الحبوب';
                $displayRoleEn = 'Blemish Patches';
            } elseif ($sku === 'KC0094' || $sku === 'KC0219') {
                $displayRoleAr = 'بلسم التنظيف';
                $displayRoleEn = 'Cleansing Balm';
            } elseif (!empty($p['Category'])) {
                $rolesMapAr = [
                    'Cleanser' => 'الغسول',
                    'Toner' => 'التونر',
                    'Serum' => 'السيروم',
                    'Moisturizer' => 'المرطب',
                    'Sunscreen' => 'واقي الشمس',
                ];
                $displayRoleAr = $rolesMapAr[$p['Category']] ?? $p['Category'];
                $displayRoleEn = $p['Category'];
            }

            $shortTextAr = $shortAr ?? ($dbProd?->how_to_use_ar ?? '');
            $shortTextEn = $this->translateUsageShortToEn($shortTextAr, $sku) ?? '';
            $noticeAr = (string) ($usageJson['routine_usage_notice_ar'] ?? '');
            $noticeEn = $this->translateUsageNoticeToEn($noticeAr);

            $items[] = [
                'sku' => $sku,
                'brand' => $dbProd?->brand?->name_en ?? '',
                'name' => $dbProd ? $dbProd->fixedFullName() : $sku,
                'display_role_ar' => $isEn ? $displayRoleEn : $displayRoleAr,
                'display_role_en' => $displayRoleEn,
                'usage_short_ar' => $isEn ? $shortTextEn : $shortTextAr,
                'usage_short_en' => $shortTextEn,
                'usage_notice_ar' => $isEn ? $noticeEn : $noticeAr,
                'usage_notice_en' => $noticeEn,
                'usage_policy' => $policy,
            ];
        }

        return $this->buildUsageSchedule($items, $lang);
    }

    public function isEnglishLocale(?string $lang): bool
    {
        $normalized = strtolower(trim((string) ($lang ?? '')));
        return str_starts_with($normalized, 'en');
    }

    public function containsArabic(?string $text): bool
    {
        if ($text === null || $text === '') {
            return false;
        }
        return (bool) preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}]/u', $text);
    }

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

    public function translatePolicyLabelToEn(?string $labelAr, string $family = 'daily'): string
    {
        $k = trim((string) $labelAr);
        if ($k !== '' && !BilingualText::containsArabic($k)) {
            return $k;
        }
        $map = [
            'يومي بحسب التعليمات' => 'Daily as directed',
            'ليالٍ منفصلة بالتدرج' => 'Separate nights, gradually',
            'يبدأ تدريجيًا' => 'Start gradually',
            'مرة إلى مرتين أسبوعيًا' => '1–2 times weekly',
            'مساءً بالتدرج' => 'Evenings, gradually',
        ];
        if (isset($map[$k])) {
            return $map[$k];
        }
        return in_array($family, ['retinoid', 'exfoliant', 'gradual'], true)
            ? 'Start gradually'
            : 'Daily use';
    }

    public function translateUsageNoticeToEn(?string $noticeAr): string
    {
        $k = trim((string) $noticeAr);
        if ($k === '') {
            return '';
        }
        if (!BilingualText::containsArabic($k)) {
            return $k;
        }
        $map = [
            'للمعتادين على الريتينول، وليس الخيار الأول للمبتدئين. ابدأ بالتدرّج، وجرّبه على مساحة صغيرة قبل استخدامه على الوجه. أوقف الاستخدام عند ظهور تهيّج مستمر.'
                => 'For experienced retinol users, not a first-line choice for beginners. Introduce gradually and patch-test on a small area before full-face application. Discontinue if persistent irritation occurs.',
        ];
        return $map[$k] ?? '';
    }

    public function resolveDisplayRoleEn(string $sku, array $roles, array $effectiveGoals, string $displayRoleAr): string
    {
        $translated = $this->translateDisplayRoleToEn($displayRoleAr);
        if ($translated !== null) {
            return $translated;
        }

        if (in_array('cleanser', $roles, true)) {
            return 'Cleanser';
        }
        if (in_array('moisturizer', $roles, true)) {
            return 'Moisturizer';
        }
        if (in_array('sunscreen', $roles, true)) {
            return 'Sunscreen';
        }
        if (in_array('supplement', $roles, true)) {
            return 'Optional Support';
        }
        if ($roles === ['toner']) {
            return 'Toner';
        }

        [$primary, $secondary] = $effectiveGoals;
        $goalNames = [];
        if (in_array('treatment1', $roles, true) && $primary) {
            $goalNames[] = R479EngineService::TREATMENT_GOAL_DISPLAY_EN[$primary] ?? $primary;
        }
        if (in_array('treatment2', $roles, true) && $secondary && $secondary !== $primary) {
            $goalNames[] = R479EngineService::TREATMENT_GOAL_DISPLAY_EN[$secondary] ?? $secondary;
        }
        $goalNames = array_values(array_unique($goalNames));

        $cat = strtolower($this->engine->getDatasetValue('masterBySku')[$sku]['Category'] ?? 'serum');
        $prefix = match (true) {
            in_array('toner', $roles, true) || str_contains($cat, 'toner') => 'Toner',
            str_contains($cat, 'eye') => 'Eye Cream',
            str_contains($cat, 'cream') || str_contains($cat, 'moisturizer') => 'Cream',
            str_contains($cat, 'ampoule') => 'Ampoule',
            str_contains($cat, 'oil') => 'Face Oil',
            default => 'Serum',
        };

        if (!empty($goalNames)) {
            return $prefix . ' for ' . implode(' & ', $goalNames);
        }

        return 'Targeted Care';
    }

    public function translateDisplayRoleToEn(?string $roleAr): ?string
    {
        $k = trim((string) $roleAr);
        if ($k === '') {
            return null;
        }
        if (!BilingualText::containsArabic($k)) {
            return $k;
        }

        $map = [
            'الغسول' => 'Cleanser',
            'التونر' => 'Toner',
            'المرطب' => 'Moisturizer',
            'واقي الشمس' => 'Sunscreen',
            'عناية مكمّلة' => 'Optional Support',
            'القناع' => 'Hydrating Mask',
            'لصقات العين' => 'Under-Eye Patches',
            'سيروم العين' => 'Eye Serum',
            'لصقات الحبوب' => 'Blemish Patches',
            'بلسم التنظيف' => 'Cleansing Balm',
            'العناية المركّزة' => 'Targeted Care',
            'العناية' => 'Skincare Step',
            'تونر للعناية بـالرؤوس السوداء' => 'Toner for Blackheads',
            'سيروم للعناية بـالاحمرار' => 'Serum for Redness',
            'سيروم للعناية بـالاحمرار والحبوب' => 'Serum for Redness & Breakouts',
            'سيروم للعناية بـالحبوب' => 'Serum for Breakouts',
            'سيروم للعناية بـالحبوب والاحمرار' => 'Serum for Breakouts & Redness',
            'سيروم للعناية بـالدهون الزائدة واللمعان' => 'Serum for Excess Oil & Shine',
            'سيروم للعناية بـمظهر المسام' => 'Serum for Pore Appearance',
            'سيروم للعناية بـمظهر المسام والدهون الزائدة واللمعان' => 'Serum for Pores, Oil & Shine',
            'سيروم للعناية بـإشراقة البشرة' => 'Serum for Skin Radiance',
            'سيروم للعناية بـإشراقة البشرة والبقع الداكنة' => 'Serum for Radiance & Dark Spots',
            'سيروم للعناية بـالبقع الداكنة' => 'Serum for Dark Spots',
            'سيروم للعناية بـالبقع الداكنة وإشراقة البشرة' => 'Serum for Dark Spots & Radiance',
            'أمبول للعناية بـإشراقة البشرة' => 'Ampoule for Skin Radiance',
            'سيروم للعناية بـالجفاف ودعم حاجز البشرة' => 'Serum for Dryness & Skin Barrier',
            'سيروم للعناية بـترطيب البشرة ونضارتها' => 'Serum for Hydration & Glow',
            'بوستر للعناية بـالخطوط الدقيقة' => 'Booster for Fine Lines',
            'كريم للعناية بـالخطوط الدقيقة' => 'Cream for Fine Lines',
            'زيت للعناية بـالخطوط الدقيقة' => 'Face Oil for Fine Lines',
            'كريم عين للعناية بـالهالات تحت العين' => 'Eye Cream for Dark Circles',
            'سيروم للعناية بـالخطوط الدقيقة' => 'Serum for Fine Lines',
        ];

        if (isset($map[$k])) {
            return $map[$k];
        }

        // Handle dynamic "<prefix> للعناية بـ<goal1> و<goal2>" combinations safely
        if (str_contains($k, 'للعناية بـ')) {
            [$rawPrefix, $rawRest] = explode('للعناية بـ', $k, 2);
            $prefixMap = [
                'سيروم' => 'Serum',
                'تونر' => 'Toner',
                'كريم عين' => 'Eye Cream',
                'كريم' => 'Cream',
                'أمبول' => 'Ampoule',
                'بوستر' => 'Booster',
                'زيت' => 'Face Oil',
            ];
            $enPrefix = $prefixMap[trim($rawPrefix)] ?? 'Targeted Care';
            $translatedGoals = [];
            foreach (R479EngineService::TREATMENT_GOAL_DISPLAY_AR as $code => $arGoal) {
                if (str_contains($rawRest, $arGoal)) {
                    $translatedGoals[] = R479EngineService::TREATMENT_GOAL_DISPLAY_EN[$code] ?? $code;
                }
            }
            if (!empty($translatedGoals)) {
                return $enPrefix . ' for ' . implode(' & ', array_unique($translatedGoals));
            }
            return $enPrefix;
        }

        return null;
    }

    public function translateUsageShortToEn(?string $shortAr, string $sku = '', array $roles = []): ?string
    {
        $k = trim((string) $shortAr);
        if ($k === '') {
            return null;
        }
        if (!BilingualText::containsArabic($k)) {
            return $k;
        }

        $map = [
            'دلّك على بشرة مبللة ثم اشطف بالماء الفاتر.'
                => 'Massage onto damp skin, then rinse with lukewarm water.',
            'بعد التنظيف، على المناطق المطلوبة دون فرك. ابدأ بتكرار منخفض؛ استخدمه في ليلة منفصلة عن الريتينويد والمقشرات الأخرى.'
                => 'After cleansing, apply to targeted areas without rubbing. Start infrequently and use on a separate night from retinoids and other exfoliants.',
            'ضع كمية قليلة قبل المرطب. ابدأ بتكرار منخفض وزده بحسب التحمل.'
                => 'Apply a small amount before moisturizer. Start infrequently and build up as tolerated.',
            'وزّع كمية مناسبة بعد خطوات العناية لترطيب البشرة.'
                => 'Apply an appropriate amount after your skincare steps to hydrate the skin.',
            'آخر خطوة صباحًا؛ جدّد كل ساعتين أثناء التعرض للشمس وبعد التعرّق أو السباحة.'
                => 'Final morning step; reapply every 2 hours during sun exposure and after swimming or sweating.',
            'اختياري، مرة إلى مرتين أسبوعيًا: بعد التونر أو السيروم، اتركه 3–4 ساعات أو طوال الليل. أضف مرطبًا عند الحاجة.'
                => 'Optional, 1–2 times weekly: after toner or serum, leave on for 3–4 hours or overnight. Add moisturizer if needed.',
            'عند الحاجة: ضع اللصقة على الحبة النظيفة والجافة قبل المستحضرات، وبدّلها عند ابيضاضها.'
                => 'As needed: stick a patch onto a clean, dry blemish before applying skincare, and replace once it turns white.',
            'ضع كمية قليلة قبل المرطب وربّت حتى الامتصاص.'
                => 'Apply a small amount before moisturizer and pat gently until absorbed.',
            'كمية صغيرة مساءً، مع التدرّج بحسب التحمل. لا تجمعه مع مقشّر أو ريتينويد آخر في الليلة نفسها.'
                => 'Apply a small amount in the evening, increasing gradually as tolerated. Do not layer with an exfoliant or another retinoid on the same night.',
            'بعد التونر وقبل السيروم والمرطب، ربّت بلطف دون فرك.'
                => 'After toner and before serum and moisturizer, pat gently without rubbing.',
            'اختياري، مرة إلى مرتين أسبوعيًا: بعد المرطب، اترك الماسك نحو ساعة ثم أزله.'
                => 'Optional, 1–2 times weekly: after moisturizer, leave the mask on for about an hour, then remove.',
            'ضع كمية قليلة صباحًا قبل المرطب وواقي الشمس، وابدأ بالتدرّج.'
                => 'Apply a small amount in the morning before moisturizer and sunscreen, starting gradually.',
            'عند الحاجة: رشّ من نحو 20 سم مع إغلاق العينين، ثم ربّت بلطف.'
                => 'As needed: mist from about 20 cm away with eyes closed, then pat gently.',
            'اختياري: بعد التونر، اتركها تحت العين 10–20 دقيقة ثم أزلها. لا تنم بها.'
                => 'Optional: after toner, place under the eyes for 10–20 minutes, then remove. Do not sleep with patches on.',
            'للمعتادين على الريتينول، وليس الخيار الأول للمبتدئين. جرّبه على مساحة صغيرة، وابدأ بقطرة إلى قطرتين مساءً بالتدرّج. لا تجمعه مع ريتينويد آخر أو مقشّر أو فيتامين C عالي التركيز. أوقفه عند تهيّج مستمر.'
                => 'For experienced retinol users, not a first-line option for beginners. Patch-test first and start with 1–2 drops in the evening gradually. Avoid pairing with another retinoid, exfoliant, or high-strength vitamin C. Stop if persistent irritation occurs.',
            'ربّت بكمية قليلة حول العين، بعيدًا عن حافة الجفن.'
                => 'Pat a small amount gently around the eye contour, away from the lash line.',
            'بعد التنظيف، دون فرك. ابدأ بالتدرّج؛ لا تجمعه مع مقشّر آخر أو ريتينويد في الليلة نفسها.'
                => 'Apply after cleansing without rubbing. Start gradually and avoid pairing with another exfoliant or retinoid on the same night.',
            'بعد التنظيف، ربّت بلطف حتى الامتصاص.'
                => 'After cleansing, pat gently until absorbed.',
            'صباحًا أو مساءً، وزّع قطرة إلى قطرتين بعد التنظيف والتونر، وربّت بلطف ثم ضع المرطب. استخدم واقي الشمس صباحًا.'
                => 'Morning or evening, spread 1–2 drops after cleansing and toning, pat gently, and apply moisturizer. Use sunscreen in the morning.',
        ];

        if (isset($map[$k])) {
            return $map[$k];
        }

        // Category/role fallback if a new product uses non-standard text
        if (in_array('cleanser', $roles, true)) {
            return 'Massage onto damp skin, then rinse cleanly with lukewarm water.';
        }
        if (in_array('sunscreen', $roles, true)) {
            return 'Apply generously as your final morning step and reapply every 2 hours outdoors.';
        }
        if (in_array('moisturizer', $roles, true)) {
            return 'Apply evenly over face and neck after serums to lock in hydration.';
        }
        if (in_array('toner', $roles, true)) {
            return 'After cleansing, pat gently onto skin until absorbed.';
        }

        return null;
    }

    /**
     * Expose canonical per-SKU Dashboard usage defaults for non-destructive seeding/backfill.
     */
    public function getCatalogUsageDefaults(): array
    {
        $this->engine->ensureLoaded();
        $out = [];
        $allSkus = array_values(array_unique(array_merge(
            array_keys($this->engine->getDatasetValue('catalogBySku') ?? []),
            array_keys($this->engine->getDatasetValue('usageShort') ?? []),
            array_keys($this->engine->getDatasetValue('usagePolicies') ?? []),
            array_keys($this->engine->getDatasetValue('displayLabels') ?? [])
        )));

        $productsBySku = !empty($allSkus)
            ? Product::whereIn('sku', $allSkus)->get(['sku', 'usage_instructions_json'])->keyBy('sku')
            : collect();

        foreach ($allSkus as $sku) {
            $dbProd = $productsBySku->get($sku);
            $usageJson = is_array($dbProd?->usage_instructions_json) ? $dbProd->usage_instructions_json : [];
            $policy = $this->engine->getDatasetValue('usagePolicies')[$sku] ?? [];
            $shortAr = $this->engine->getDatasetValue('usageShort')[$sku] ?? '';
            $shortEn = $shortAr !== '' ? ($this->translateUsageShortToEn($shortAr, $sku) ?? '') : '';
            $labels = $this->engine->getDatasetValue('displayLabels')[$sku] ?? [];
            $roleAr = count($labels) === 1 ? $labels[0] : '';
            $roleEn = $roleAr !== '' ? ($this->translateDisplayRoleToEn($roleAr) ?? '') : '';

            $badgeAr = trim((string) ($policy['label'] ?? ''));
            $badgeEn = $badgeAr !== '' ? $this->translatePolicyLabelToEn($badgeAr, $policy['family'] ?? 'daily') : '';
            $noticeAr = trim((string) ($usageJson['routine_usage_notice_ar'] ?? ''));
            $noticeEn = $noticeAr !== '' ? $this->translateUsageNoticeToEn($noticeAr) : '';

            $entry = array_filter([
                'routine_role_ar' => $roleAr,
                'routine_role_en' => $roleEn,
                'routine_usage_short_ar' => $shortAr,
                'routine_usage_short_en' => $shortEn,
                'routine_usage_badge_ar' => $badgeAr,
                'routine_usage_badge_en' => $badgeEn,
                'routine_usage_notice_ar' => $noticeAr,
                'routine_usage_notice_en' => $noticeEn,
            ], fn ($v) => $v !== '');

            if (!empty($entry)) {
                $out[$sku] = $entry;
            }
        }

        return $out;
    }
}