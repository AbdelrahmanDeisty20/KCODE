<?php

namespace App\Services\Quiz;

use App\Models\Product;
use App\Models\Setting;
use App\Services\R479EngineService;
use App\Support\BilingualText;

class QuizDiagnosisService
{
    public function __construct(private R479EngineService $r479Engine) {}

    public function buildDiagnosis(array $answers, array $options, string $lang): array
    {
        $isEn = $this->r479Engine->isEnglishLocale($lang);
        $skinArMap = [
            'oily'        => 'دهنية',
            'combination' => 'مختلطة',
            'normal'      => 'عادية',
            'dry'         => 'جافة',
        ];
        $skinEnMap = [
            'oily'        => 'oily',
            'combination' => 'combination',
            'normal'      => 'normal',
            'dry'         => 'dry',
        ];

        $skinAr = $skinArMap[$answers['skin']] ?? 'متوازنة';
        $skinEn = $skinEnMap[$answers['skin']] ?? 'balanced';
        $sensPhraseAr = $answers['sensitive'] ? 'وتميل إلى التحسّس.' : 'ولا تتحسّس بسهولة.';
        $sensPhraseEn = $answers['sensitive'] ? 'and tends to get irritated easily.' : 'and does not irritate easily.';

        $primaryLabelAr = $options[1]?->title_ar ?? (R479EngineService::GOAL_LABELS_AR[$answers['primary']] ?? $answers['primary']);
        $primaryLabelEn = $options[1]?->title_en ?? (R479EngineService::GOAL_LABELS_EN[$answers['primary']] ?? $answers['primary']);

        $secondaryLabelAr = ($answers['secondary'] && isset($options[4]))
            ? $options[4]->title_ar
            : '';
        $secondaryLabelEn = ($answers['secondary'] && isset($options[4]))
            ? ($options[4]->title_en ?: (BilingualText::cleanEnglish($options[4]->title_ar) ?? (R479EngineService::GOAL_LABELS_EN[$answers['secondary']] ?? '')))
            : '';

        $skinPrefix = Setting::getForLocale(
            'routine_diagnosis_skin_prefix',
            $lang,
            $isEn ? 'Based on your answers, your skin is' : 'بحسب إجاباتك، بشرتك'
        );
        $sensPhrase = $answers['sensitive']
            ? Setting::getForLocale('routine_diagnosis_sensitive_yes', $lang, $isEn ? 'and tends to get irritated easily.' : 'وتميل إلى التحسّس.')
            : Setting::getForLocale('routine_diagnosis_sensitive_no', $lang, $isEn ? 'and does not irritate easily.' : 'ولا تتحسّس بسهولة.');

        $skinSummary = $isEn
            ? "{$skinPrefix} {$skinEn}, {$sensPhrase}"
            : "{$skinPrefix} {$skinAr}، {$sensPhrase}";

        $badges = [];
        if ($options[1]) {
            $badges[] = $isEn ? ($options[1]->title_en ?: $options[1]->title_ar) : $options[1]->title_ar;
        }
        if ($options[2]) {
            $skinTitle = $isEn ? ($options[2]->title_en ?: $options[2]->title_ar) : $options[2]->title_ar;
            $badges[] = ($isEn ? '' : 'بشرة ') . $skinTitle . ($isEn ? ' Skin' : '');
        }
        if ($answers['sensitive']) {
            $badges[] = $isEn ? 'Sensitive Skin' : 'تتهيّج بسهولة';
        }
        if ($answers['secondary'] && $options[4] && $options[4]->code !== 'none') {
            $badges[] = $isEn ? ($options[4]->title_en ?: $options[4]->title_ar) : $options[4]->title_ar;
        }

        $goalsSummary = $isEn
            ? array_values(array_filter([
                $skinSummary,
                BilingualText::cleanEnglish($options[1]?->description_en ?? null),
                ($answers['secondary'] && $options[4] && $options[4]->code !== 'none')
                    ? BilingualText::cleanEnglish($options[4]->description_en ?? null)
                    : null,
            ]))
            : array_values(array_filter([
                $skinSummary,
                $options[1]?->description_ar,
                ($answers['secondary'] && $options[4] && $options[4]->code !== 'none') ? $options[4]->description_ar : null,
            ]));

        return [
            'title'          => Setting::getForLocale('routine_diagnosis_title', $lang, $isEn ? 'Your Suggested Routine' : 'روتينك المقترح'),
            'skin_summary'   => $skinSummary,
            'focus_goal'     => $isEn ? $primaryLabelEn : $primaryLabelAr,
            'extra_concern'  => ($isEn ? $secondaryLabelEn : $secondaryLabelAr) ?: null,
            'badges'         => array_values(array_unique($badges)),
            'goals_summary'  => $goalsSummary,
            'consultation'   => [
                'title'       => Setting::getForLocale('routine_consultation_title', $lang, $isEn ? 'Would you like expert consultation?' : 'هل تودين استشارة خبيرة؟'),
                'description' => Setting::getForLocale(
                    'routine_consultation_desc',
                    $lang,
                    $isEn
                        ? 'KCODE advisors are available to answer your questions and further customize your routine.'
                        : 'مستشارو KCODE متواجدون للإجابة على استفساراتك وتخصيص الروتين أكثر.'
                ),
            ],
        ];
    }
    public function mapRoleToStepOrder(string $roleCode): int
    {
        return match ($roleCode) {
            'cleanser'   => 3,
            'toner'      => 5,
            'treatment1' => 9,
            'treatment2' => 11,
            'moisturizer'=> 15,
            'sunscreen'  => 18,
            default      => 10,
        };
    }

    public function mapPeriodToArabic(string $period, string $lang): string
    {
        if ($lang === 'en') {
            return match ($period) {
                'morning' => 'Morning',
                'evening' => 'Evening',
                default   => 'Morning & Evening',
            };
        }
        return match ($period) {
            'morning' => 'صباحًا',
            'evening' => 'مساءً',
            default   => 'صباحًا ومساءً',
        };
    }

    public function mapBadgeLabel(array $policy, string $lang): string
    {
        $original = trim($policy['label'] ?? '');
        $family = $policy['family'] ?? 'daily';
        $gradual = in_array($family, ['retinoid', 'exfoliant', 'gradual'], true);

        if ($lang === 'en') {
            return $gradual ? 'Start gradually' : 'Daily use';
        }

        if ($gradual) {
            return 'نبدأ بالتدرج';
        }
        if ($original === 'يومي بحسب التعليمات' || $original === 'استخدام يومي' || empty($original)) {
            // Invisible LTR mark \u{200E} ensures Vercel frontend does not suppress the badge
            return "استخدام يومي\u{200E}";
        }
        return $original;
    }

    /**
     * Recalculate usage schedule dynamically when supplements are added or removed (F04).
     */
    public function recalculateSchedule(array $skus, ?string $lang = null): array
    {
        $resolvedLang = $lang ?? $this->resolveLocale();
        $isEn = $this->r479Engine->isEnglishLocale($resolvedLang);
        $schedule = $this->r479Engine->buildScheduleFromSkus($skus, $resolvedLang);

        $normalizedSkus = array_values(array_unique(array_filter(array_map(fn ($s) => strtoupper(trim((string) $s)), $skus))));
        if (empty($normalizedSkus)) {
            return $schedule;
        }

        $productsBySku = Product::with('brand')->whereIn('sku', $normalizedSkus)->get()->keyBy('sku');
        return $this->applyDashboardProductOverridesToSchedule($schedule, $productsBySku, $isEn);
    }

    public function applyDashboardProductOverridesToSchedule(array $schedule, $productsBySku, bool $isEn): array
    {
        foreach (['morning', 'evening'] as $slotKey) {
            if (empty($schedule[$slotKey]['steps']) || !is_array($schedule[$slotKey]['steps'])) {
                continue;
            }
            $schedule[$slotKey]['steps'] = array_map(function (array $step) use ($productsBySku, $isEn) {
                $dbProd = !empty($step['sku']) ? $productsBySku->get($step['sku']) : null;
                if (!$dbProd) {
                    return $step;
                }

                $step['name'] = $dbProd->fixedFullName();
                if ($dbProd->brand?->name_en) {
                    $step['brand'] = $dbProd->brand->name_en;
                }

                $roleOverride = $this->resolveProductUsageOverride($dbProd, 'routine_role_ar', 'routine_role_en', $isEn);
                if ($roleOverride !== null) {
                    $step['display_role'] = $roleOverride;
                    $step['display_role_ar'] = $roleOverride;
                }

                $shortOverride = $this->resolveProductUsageOverride($dbProd, 'routine_usage_short_ar', 'routine_usage_short_en', $isEn);
                if ($shortOverride !== null) {
                    $step['usage_short'] = $shortOverride;
                    $step['usage_short_ar'] = $shortOverride;
                }

                $noticeOverride = $this->resolveProductUsageOverride($dbProd, 'routine_usage_notice_ar', 'routine_usage_notice_en', $isEn);
                if ($noticeOverride !== null) {
                    $step['usage_notice'] = $noticeOverride;
                    $step['usage_notice_ar'] = $noticeOverride;
                }

                return $step;
            }, $schedule[$slotKey]['steps']);
        }

        return $schedule;
    }

    public function resolveProductUsageOverride(Product $product, string $arKey, string $enKey, bool $isEn): ?string
    {
        $json = is_array($product->usage_instructions_json) ? $product->usage_instructions_json : [];
        if ($isEn) {
            return BilingualText::cleanEnglish($json[$enKey] ?? null);
        }

        $arVal = trim((string) ($json[$arKey] ?? ''));
        return $arVal !== '' ? $arVal : null;
    }

    public function resolveLocale(): string
    {
        $raw = request()->query('lang')
            ?? request()->header('lang')
            ?? request()->header('X-Language')
            ?? app()->getLocale()
            ?? 'ar';

        $normalized = strtolower(trim((string) $raw));
        return str_starts_with($normalized, 'en') ? 'en' : 'ar';
    }

    private function cleanEnglish(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '' || $this->r479Engine->containsArabic($trimmed)) {
            return null;
        }
        return $trimmed;
    }
}