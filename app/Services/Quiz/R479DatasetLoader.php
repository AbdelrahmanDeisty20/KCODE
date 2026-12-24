<?php

namespace App\Services\Quiz;

use App\Models\ProductRecommendationRule;
use App\Models\QuizEngineConfig;
use App\Support\StaticCache;

class R479DatasetLoader
{
    /**
     * Build and cache the complete R479 rules dataset from Dashboard models.
     *
     * @return array<string, mixed>
     */
    public function load(): array
    {
        return StaticCache::remember('quiz_engine', 'dataset', function () {
            $configs = QuizEngineConfig::all()
                ->mapWithKeys(fn (QuizEngineConfig $cfg) => [$cfg->key => $cfg->payload])
                ->all();

            $rules = ProductRecommendationRule::query()
                ->whereNotNull('sku')
                ->orderBy('sku')
                ->get();

            $catalog = [];
            $catalogBySku = [];
            $masterBySku = [];
            $supplementsRaw = [];
            $purposes = [];
            $usagePolicies = [];
            $usageShort = [];
            $displayLabels = [];

            foreach ($rules as $rule) {
                $sku = $rule->sku;

                if ($rule->is_catalog_eligible) {
                    $entry = [
                        'sku' => $sku,
                        'roles' => $rule->roles ?? [],
                        'fit' => [
                            'oily' => (float) $rule->fit_oily,
                            'combination' => (float) $rule->fit_combination,
                            'normal' => (float) $rule->fit_normal,
                            'dry' => (float) $rule->fit_dry,
                        ],
                        'tolerance' => (float) $rule->tolerance,
                        'scores' => $rule->scores ?? [],
                    ];
                    if (!empty($rule->allowed_goals)) {
                        $entry['allowed_goals'] = $rule->allowed_goals;
                    }
                    $catalog[] = $entry;
                    $catalogBySku[$sku] = $entry;
                }

                $masterBySku[$sku] = [
                    'Category' => $rule->routine_role ?? '',
                    'Conflict Groups' => $rule->conflict_groups ?? '',
                ];

                if ($rule->supplement_kind !== null) {
                    $supplementsRaw[] = [
                        'order' => $rule->supplement_order ?? PHP_INT_MAX,
                        'sku' => $sku,
                        'kind' => $rule->supplement_kind,
                        'goals' => $rule->supplement_goals ?? [],
                    ];
                }

                if ($rule->exfoliator_purposes !== null && $rule->exfoliator_purposes !== '') {
                    $purposes[$sku] = $rule->exfoliator_purposes;
                }
                if (!empty($rule->usage_policy)) {
                    $usagePolicies[$sku] = $rule->usage_policy;
                }
                if ($rule->usage_short_ar !== null) {
                    $usageShort[$sku] = $rule->usage_short_ar;
                }
                if (!empty($rule->display_labels)) {
                    $displayLabels[$sku] = $rule->display_labels;
                }
            }

            usort($supplementsRaw, fn (array $a, array $b) => $a['order'] <=> $b['order'] ?: strcmp($a['sku'], $b['sku']));
            $supplementRegistry = array_map(
                fn (array $s) => ['sku' => $s['sku'], 'kind' => $s['kind'], 'goals' => $s['goals']],
                $supplementsRaw
            );

            return [
                'contract' => $configs['quiz_contract'] ?? ['primary' => [], 'secondary' => [], 'skin' => []],
                'catalog' => $catalog,
                'catalogBySku' => $catalogBySku,
                'masterBySku' => $masterBySku,
                'supplementRegistry' => $supplementRegistry,
                'purposes' => $purposes,
                'excludedExfoliatorCases' => $configs['approved_exfoliator_exclusions'] ?? [],
                'usagePolicies' => $usagePolicies,
                'usageShort' => $usageShort,
                'displayLabels' => $displayLabels,
                'uiMatrix' => $configs['scenario_role_overrides'] ?? [],
            ];
        });
    }
}
