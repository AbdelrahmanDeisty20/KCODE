<?php

namespace App\Services\Quiz;

use App\Models\Setting;
use App\Services\R479EngineService;

class R479SupplementSelector
{
    public function __construct(private R479EngineService $engine) {}

    public function exfoliationCheck(string $sku, array $coreSkus, array $goals): ?string
    {
        if (!in_array($sku, R479EngineService::EXFOLIATORS, true)) {
            return null;
        }
        $coreSet = array_flip($coreSkus);
        if (in_array($sku, ['KC0010', 'KC0046', 'KC0063', 'KC0177', 'KC0180', 'KC0181'], true)) {
            if (isset($coreSet['KC0122'])) {
                return 'existing_retinol_salicylic_treatment_no_added_benefit_established';
            }
            foreach ($coreSkus as $k) {
                $conflictGroups = strtolower($this->engine->getDatasetValue('masterBySku')[$k]['Conflict Groups'] ?? '');
                if (str_contains($conflictGroups, 'spicule')) {
                    return 'spicule_exfoliator_pair_unverified';
                }
            }
        }
        $others = array_values(array_intersect($coreSkus, R479EngineService::EXFOLIATORS));
        sort($others);
        if (empty($others)) {
            return null;
        }
        $skuPurposes = array_filter(explode(' ', $this->engine->getDatasetValue('purposes')[$sku] ?? ''));
        $targets = array_values(array_intersect($skuPurposes, $goals));
        $covered = [];
        foreach ($others as $k) {
            foreach (array_filter(explode(' ', $this->engine->getDatasetValue('purposes')[$k] ?? '')) as $pGoal) {
                $covered[$pGoal] = true;
            }
        }
        foreach ($targets as $t) {
            if (!isset($covered[$t])) {
                return 'additional_exfoliation_pair_unverified';
            }
        }
        return 'duplicate_exfoliation_purpose';
    }

    /**
     * Exact port of runtime/supplements.py::choose()
     */
    public function chooseSupplements(array $a, array $coreIds = [], array $unavailable = []): array
    {
        $this->engine->validateAnswers($a);
        $coreSet = array_flip($coreIds);
        $unavailableSet = array_flip($unavailable);
        $goals = array_values(array_filter([$a['primary'], $a['secondary']]));
        $skin = $a['skin'];
        $sensitive = $a['sensitive'];

        $eligible = [];
        $rejected = [];

        foreach ($this->engine->getDatasetValue('supplementRegistry') as $entry) {
            $s = $entry['sku'];
            $p = $this->engine->getDatasetValue('catalogBySku')[$s];
            $why = null;
            if (isset($coreSet[$s])) {
                $why = 'core_duplicate';
            } elseif (isset($unavailableSet[$s])) {
                $why = 'unavailable';
            } elseif (($p['fit'][$skin] ?? 0) < 60) {
                $why = 'skin_fit_below60';
            } elseif ($sensitive && ($p['tolerance'] ?? 0) < 60) {
                $why = 'tolerance_below60';
            } else {
                $why = $this->exfoliationCheck($s, $coreIds, $goals);
            }

            if ($why !== null) {
                $rejected[] = ['sku' => $s, 'reason' => $why];
                continue;
            }

            $sup = [];
            $keys = [];
            foreach ($goals as $g) {
                if ($g === 'eyes' && $entry['kind'] === 'eye_patch') {
                    $vals = [(float) $p['scores']['Eye Puffiness']];
                } elseif ($g === 'lines' && $entry['kind'] === 'eye_patch') {
                    $vals = [(float) $p['scores']['Lines']];
                } elseif (in_array($g, $entry['goals'], true) && isset(R479EngineService::FIELDS[$g])) {
                    $vals = $this->engine->goalKey($p, $g);
                } else {
                    $vals = [];
                }

                if (!empty($vals) && $vals[0] > 0) {
                    $sup[$g] = $vals;
                }
                if (!empty($vals)) {
                    foreach ($vals as $v) {
                        $keys[] = $v;
                    }
                } else {
                    $padCount = count(R479EngineService::FIELDS[$g] ?? ['Eye Puffiness']);
                    for ($i = 0; $i < $padCount; $i++) {
                        $keys[] = -1.0;
                    }
                }
            }

            $general = empty($sup) && $entry['kind'] === 'mask' && !in_array($s, R479EngineService::EXFOLIATORS, true);
            if (empty($sup) && !$general) {
                continue;
            }

            if ($entry['kind'] === 'eye_patch') {
                $targets = [];
                if (in_array('lines', $goals, true)) {
                    $targets[] = 'Lines';
                }
                if (in_array('eyes', $goals, true)) {
                    $targets[] = 'Eye Puffiness';
                }
                if (empty($targets)) {
                    continue;
                }
                $keys = array_map(fn ($f) => (float) $p['scores'][$f], $targets);
            }

            if ($general) {
                $reason = Setting::getForLocale(
                    'routine_support_general_mask_reason',
                    'ar',
                    'ماسك ترطيب عام اختياري؛ ليس علاجًا للمشكلة المختارة'
                );
                $reasonEn = Setting::getForLocale(
                    'routine_support_general_mask_reason',
                    'en',
                    'Optional general hydrating mask; not a targeted treatment for the selected concern'
                );
            } else {
                $parts = [];
                $partsEn = [];
                foreach (array_keys($sup) as $g) {
                    $parts[] = R479EngineService::GOAL_LABELS_AR[$g] ?? 'لمظهر الانتفاخ تحت العين، إذا كان موجودًا أيضًا';
                    $partsEn[] = R479EngineService::GOAL_LABELS_EN[$g] ?? 'under-eye puffiness if present';
                }
                $reason = 'دعم اختياري: ' . implode(' و', $parts);
                $reasonEn = 'Optional support: ' . implode(' & ', $partsEn);
            }

            if ($entry['kind'] === 'eye_patch' && in_array('lines', $goals, true)) {
                $reason = in_array('eyes', $goals, true)
                    ? 'عناية اختيارية للخطوط الدقيقة حول العين؛ ولمظهر الانتفاخ إذا كان موجودًا أيضًا'
                    : Setting::getForLocale(
                        'routine_support_eye_lines_reason',
                        'ar',
                        'عناية اختيارية للخطوط الدقيقة حول العين'
                    );
                $reasonEn = in_array('eyes', $goals, true)
                    ? 'Optional care for fine lines around the eye area; and for puffiness if also present'
                    : Setting::getForLocale(
                        'routine_support_eye_lines_reason',
                        'en',
                        'Optional care for fine lines around the eye area'
                    );
            }
            if ($entry['kind'] === 'acne_patch') {
                $reason = Setting::getForLocale(
                    'routine_support_acne_patch_reason',
                    'ar',
                    'للحبة السطحية المناسبة ذات الإفرازات؛ ليس للآثار أو الرؤوس السوداء'
                );
                $reasonEn = Setting::getForLocale(
                    'routine_support_acne_patch_reason',
                    'en',
                    'For suitable surface whitehead blemishes; not for post-acne marks or blackheads'
                );
            }

            $eligible[] = [
                'sku' => $s,
                'kind' => $entry['kind'],
                'supported' => $sup,
                'rank_values' => $keys,
                'general_support' => $general,
                'reason' => $reason,
                'reason_en' => $reasonEn,
                'optional' => true,
                'conditional_puffiness' => $entry['kind'] === 'eye_patch' && in_array('eyes', $goals, true),
            ];
        }

        $rankSort = function (array &$list) {
            usort($list, function (array $x, array $y) {
                return $this->engine->compareRank(
                    $x['rank_values'],
                    (float) $this->engine->getDatasetValue('catalogBySku')[$x['sku']]['tolerance'],
                    $x['sku'],
                    $y['rank_values'],
                    (float) $this->engine->getDatasetValue('catalogBySku')[$y['sku']]['tolerance'],
                    $y['sku']
                );
            });
        };

        $winners = [];
        foreach (['mask', 'eye_patch', 'acne_patch', 'essence', 'exfoliator', 'mist'] as $kind) {
            $ps = array_values(array_filter($eligible, fn (array $x) => $x['kind'] === $kind));
            if ($kind === 'mask') {
                $direct = array_values(array_filter($ps, fn (array $x) => !$x['general_support']));
                if (!empty($direct)) {
                    $ps = $direct;
                } else {
                    foreach ($ps as &$x) {
                        $sc = $this->engine->getDatasetValue('catalogBySku')[$x['sku']]['scores'];
                        $x['rank_values'] = [(float) $sc['Hydration'], (float) $sc['Barrier']];
                    }
                    unset($x);
                }
            }
            if (!empty($ps)) {
                $rankSort($ps);
                $winners[$kind] = $ps[0];
            }
        }

        $selected = [];
        foreach (['mask', 'eye_patch', 'acne_patch'] as $k) {
            if (isset($winners[$k])) {
                $selected[] = $winners[$k];
            }
        }

        $remaining = [];
        foreach ($winners as $k => $v) {
            if (!in_array($k, ['mask', 'eye_patch', 'acne_patch'], true)) {
                $remaining[] = $v;
            }
        }
        $rankSort($remaining);

        foreach ($remaining as $candidate) {
            if (count($selected) >= 3) {
                break;
            }
            if (in_array($candidate['kind'], ['essence', 'mist'], true)) {
                $hasFluid = false;
                foreach ($selected as $sel) {
                    if (in_array($sel['kind'], ['essence', 'mist'], true)) {
                        $hasFluid = true;
                        break;
                    }
                }
                if ($hasFluid) {
                    $rejected[] = ['sku' => $candidate['sku'], 'reason' => 'one_fluid_support_slot'];
                    continue;
                }
            }
            $selected[] = $candidate;
        }

        $selected = array_slice($selected, 0, 3);

        // Approved 16 exfoliator exclusions
        $isExcludedCase = false;
        foreach ($this->engine->getDatasetValue('excludedExfoliatorCases') as $ex) {
            if (
                $ex['primary'] === $a['primary']
                && $ex['secondary'] === $a['secondary']
                && $ex['skin'] === $a['skin']
                && $ex['sensitive'] === $a['sensitive']
            ) {
                $isExcludedCase = true;
                break;
            }
        }

        if ($isExcludedCase) {
            foreach ($selected as $x) {
                if ($x['kind'] === 'exfoliator') {
                    $rejected[] = ['sku' => $x['sku'], 'reason' => 'approved_16_case_exclusion_no_refill'];
                }
            }
            $selected = array_values(array_filter($selected, fn (array $x) => $x['kind'] !== 'exfoliator'));
        }

        return [
            'answers' => $a,
            'addons' => $selected,
            'candidates' => $eligible,
            'rejected' => $rejected,
            'category_winners' => $winners,
        ];
    }
}