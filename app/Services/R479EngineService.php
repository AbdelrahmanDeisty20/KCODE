<?php

namespace App\Services;

use App\Models\Product;
use App\Services\Quiz\R479DatasetLoader;
use App\Services\Quiz\R479ScheduleBuilder;
use App\Services\Quiz\R479SupplementSelector;
use App\Models\ProductRecommendationRule;
use App\Models\QuizEngineConfig;
use App\Models\Setting;
use App\Support\StaticCache;

class R479EngineService
{
    public const VERSION = 'KCODE-R479-handoff';

    public const ROLE_ORDER = [
        'cleanser',
        'toner',
        'treatment1',
        'treatment2',
        'moisturizer',
        'sunscreen',
    ];

    public const FIELDS = [
        'acne'       => ['Acne'],
        'pores'      => ['Pores'],
        'blackheads' => ['Blackheads'],
        'dark_spots' => ['Pigmentation PIH'],
        'dullness'   => ['Radiance'],
        'redness'    => ['Redness PIE'],
        'dryness'    => ['Barrier', 'Hydration'],
        'lines'      => ['Lines'],
        'maintain'   => ['Hydration', 'Barrier', 'Radiance'],
        'oil'        => ['Oil Control'],
        'eyes'       => ['Eye Dark Circles'],
    ];

    public const EXFOLIATORS = [
        'KC0010', 'KC0046', 'KC0063', 'KC0177', 'KC0180', 'KC0181',
        'KC0040', 'KC0083', 'KC0085', 'KC0109', 'KC0012', 'KC0014',
        'KC0052', 'KC0126', 'KC0175', 'KC0259',
    ];

    public const GOAL_LABELS_AR = [
        'acne'       => 'الحبوب',
        'pores'      => 'مظهر المسام',
        'blackheads' => 'الرؤوس السوداء',
        'dark_spots' => 'البقع الداكنة',
        'dullness'   => 'البهتان',
        'redness'    => 'الاحمرار',
        'dryness'    => 'الجفاف ودعم الحاجز',
        'lines'      => 'الخطوط الدقيقة',
        'maintain'   => 'العناية العامة',
        'oil'        => 'الدهون واللمعان',
    ];

    public const GOAL_LABELS_EN = [
        'acne'       => 'Acne & Breakouts',
        'pores'      => 'Pore Appearance',
        'blackheads' => 'Blackheads',
        'dark_spots' => 'Dark Spots',
        'dullness'   => 'Dullness',
        'redness'    => 'Redness',
        'dryness'    => 'Dryness & Barrier Support',
        'lines'      => 'Fine Lines',
        'maintain'   => 'General Daily Care',
        'oil'        => 'Excess Oil & Shine',
        'eyes'       => 'Under-Eye Puffiness',
    ];

    public const TREATMENT_GOAL_DISPLAY_AR = [
        'acne'       => 'الحبوب',
        'pores'      => 'مظهر المسام',
        'blackheads' => 'الرؤوس السوداء',
        'dark_spots' => 'البقع الداكنة',
        'dullness'   => 'إشراقة البشرة',
        'redness'    => 'الاحمرار',
        'dryness'    => 'الجفاف ودعم حاجز البشرة',
        'lines'      => 'الخطوط الدقيقة',
        'maintain'   => 'ترطيب البشرة ونضارتها',
        'oil'        => 'الدهون الزائدة واللمعان',
        'eyes'       => 'الهالات تحت العين',
    ];

    public const TREATMENT_GOAL_DISPLAY_EN = [
        'acne'       => 'Breakouts',
        'pores'      => 'Pore Appearance',
        'blackheads' => 'Blackheads',
        'dark_spots' => 'Dark Spots',
        'dullness'   => 'Skin Radiance',
        'redness'    => 'Redness',
        'dryness'    => 'Dryness & Skin Barrier',
        'lines'      => 'Fine Lines',
        'maintain'   => 'Hydration & Glow',
        'oil'        => 'Excess Oil & Shine',
        'eyes'       => 'Under-Eye Dark Circles',
    ];

    protected ?array $contract = null;
    protected ?array $catalog = null;
    protected ?array $catalogBySku = null;
    protected ?array $masterBySku = null;
    protected ?array $productsContent = null;
    protected ?array $supplementRegistry = null;
    protected ?array $purposes = null;
    protected ?array $excludedExfoliatorCases = null;
    protected ?array $usagePolicies = null;
    protected ?array $usageShort = null;
    protected ?array $displayLabels = null;
    protected ?array $uiMatrix = null;

    protected function loadData(): void
    {
        if ($this->catalog !== null) {
            return;
        }

        $dataset = (new R479DatasetLoader())->load();

        $this->contract = $dataset['contract'];
        $this->catalog = $dataset['catalog'];
        $this->catalogBySku = $dataset['catalogBySku'];
        $this->masterBySku = $dataset['masterBySku'];
        $this->productsContent = [];
        $this->supplementRegistry = $dataset['supplementRegistry'];
        $this->purposes = $dataset['purposes'];
        $this->excludedExfoliatorCases = $dataset['excludedExfoliatorCases'];
        $this->usagePolicies = $dataset['usagePolicies'];
        $this->usageShort = $dataset['usageShort'];
        $this->displayLabels = $dataset['displayLabels'];
        $this->uiMatrix = $dataset['uiMatrix'];
    }

    public function getContract(): array
    {
        $this->loadData();
        return $this->contract;
    }

    public function validateAnswers(array $a): void
    {
        $this->loadData();
        $requiredKeys = ['primary', 'secondary', 'skin', 'sensitive'];
        if (count(array_diff($requiredKeys, array_keys($a))) > 0 || count($a) !== 4) {
            throw new \InvalidArgumentException('invalid fields');
        }
        if (
            !in_array($a['primary'], $this->contract['primary'], true)
            || ($a['secondary'] !== null && !in_array($a['secondary'], $this->contract['secondary'], true))
            || $a['primary'] === $a['secondary']
        ) {
            throw new \InvalidArgumentException('invalid goals');
        }
        if (!in_array($a['skin'], $this->contract['skin'], true) || !is_bool($a['sensitive'])) {
            throw new \InvalidArgumentException('invalid eligibility answers');
        }
    }

    public function goalKey(array $p, string $goal): array
    {
        $fields = self::FIELDS[$goal] ?? [];
        $res = [];
        foreach ($fields as $f) {
            $res[] = (float) ($p['scores'][$f] ?? 0.0);
        }
        return $res;
    }

    /**
     * Compare two products by descending score tuple, descending tolerance, ascending SKU.
     */
    public function compareRank(array $valsA, float $tolA, string $skuA, array $valsB, float $tolB, string $skuB): int
    {
        $len = max(count($valsA), count($valsB));
        for ($i = 0; $i < $len; $i++) {
            $va = $valsA[$i] ?? 0.0;
            $vb = $valsB[$i] ?? 0.0;
            if ($va !== $vb) {
                return $vb <=> $va; // descending
            }
        }
        if ($tolA !== $tolB) {
            return $tolB <=> $tolA; // descending
        }
        return strcmp($skuA, $skuB); // ascending
    }

    /**
     * Exact port of runtime/engine.py::select()
     */
    public function selectCore(array $a, array $unavailable = [], bool $toner = true): array
    {
        $this->validateAnswers($a);
        $unavailableSet = array_flip($unavailable);
        $skin = $a['skin'];
        $sensitive = $a['sensitive'];

        $pool = array_values(array_filter($this->catalog, function (array $p) use ($unavailableSet, $skin, $sensitive) {
            if (isset($unavailableSet[$p['sku']])) {
                return false;
            }
            if (($p['fit'][$skin] ?? 0) < 60) {
                return false;
            }
            if ($sensitive && ($p['tolerance'] ?? 0) < 60) {
                return false;
            }
            return true;
        }));

        // Preserve maintenance + secondary normalization
        $primary = $a['primary'];
        $secondary = $a['secondary'];
        if ($primary === 'maintain' && $secondary !== null) {
            $primary = $secondary;
            $secondary = null;
        }

        $picks = [];
        $trace = [];
        $missing = [];

        $pick = function (string $role, array $ps, callable $keyFn) use (&$picks, &$trace, &$missing) {
            if (empty($ps)) {
                $missing[] = $role;
                return;
            }
            usort($ps, function (array $x, array $y) use ($keyFn) {
                return $this->compareRank(
                    $keyFn($x),
                    (float) $x['tolerance'],
                    $x['sku'],
                    $keyFn($y),
                    (float) $y['tolerance'],
                    $y['sku']
                );
            });
            $winner = $ps[0];
            $picks[$role] = $winner['sku'];
            $trace[$role] = [
                'rank_values' => $keyFn($winner),
                'eligible_candidates' => count($ps),
            ];
        };

        foreach ([['treatment1', $primary], ['treatment2', $secondary]] as [$role, $g]) {
            if ($g === null) {
                continue;
            }
            $scope = $g === 'blackheads' ? 'blackheads_treatment' : ($g === 'eyes' ? 'eye_treatment' : 'face_treatment');
            $ps = array_values(array_filter($pool, function (array $p) use ($scope, $g) {
                if (!in_array($scope, $p['roles'], true)) {
                    return false;
                }
                if (!empty($p['allowed_goals']) && !in_array($g, $p['allowed_goals'], true)) {
                    return false;
                }
                $gk = $this->goalKey($p, $g);
                return ($gk[0] ?? 0) > 0;
            }));
            $pick($role, $ps, fn (array $p) => $this->goalKey($p, $g));
        }

        if ($secondary !== null) {
            $tops = [];
            foreach ([$primary, $secondary] as $g) {
                $scope = $g === 'blackheads' ? 'blackheads_treatment' : ($g === 'eyes' ? 'eye_treatment' : 'face_treatment');
                $ps = array_values(array_filter($pool, function (array $p) use ($scope, $g) {
                    if (!in_array($scope, $p['roles'], true)) {
                        return false;
                    }
                    if (!empty($p['allowed_goals']) && !in_array($g, $p['allowed_goals'], true)) {
                        return false;
                    }
                    $gk = $this->goalKey($p, $g);
                    return ($gk[0] ?? 0) > 0;
                }));
                $best = null;
                foreach ($ps as $p) {
                    $gk = $this->goalKey($p, $g);
                    if ($best === null || $gk > $best) {
                        $best = $gk;
                    }
                }
                $topSkus = [];
                foreach ($ps as $p) {
                    if ($this->goalKey($p, $g) === $best) {
                        $topSkus[$p['sku']] = true;
                    }
                }
                $tops[] = $topSkus;
            }
            $common = array_intersect_key($tops[0], $tops[1]);
            if (!empty($common)) {
                $commonPool = array_values(array_filter($pool, fn (array $p) => isset($common[$p['sku']])));
                usort($commonPool, fn (array $x, array $y) => $this->compareRank([], (float) $x['tolerance'], $x['sku'], [], (float) $y['tolerance'], $y['sku']));
                $winnerSku = $commonPool[0]['sku'];
                $picks['treatment1'] = $winnerSku;
                $picks['treatment2'] = $winnerSku;
            }
        }

        // Approved pair review: retain primary winner, avoid a second retinoid (KC0122 + KC0242)
        $t1 = $picks['treatment1'] ?? null;
        $t2 = $picks['treatment2'] ?? null;
        if (($t1 === 'KC0122' && $t2 === 'KC0242') || ($t1 === 'KC0242' && $t2 === 'KC0122')) {
            $namesBySku = Product::whereIn('sku', array_column($pool, 'sku'))
                ->pluck('name_en', 'sku')
                ->all();

            $ps = array_values(array_filter($pool, function (array $p) use ($secondary, $namesBySku) {
                if (!in_array('face_treatment', $p['roles'], true)) {
                    return false;
                }
                $lowerName = strtolower($namesBySku[$p['sku']] ?? '');
                foreach (['retinol', 'retinal', 'retino'] as $term) {
                    if (str_contains($lowerName, $term)) {
                        return false;
                    }
                }
                if (!empty($p['allowed_goals']) && !in_array($secondary, $p['allowed_goals'], true)) {
                    return false;
                }
                $gk = $this->goalKey($p, (string) $secondary);
                return ($gk[0] ?? 0) > 0;
            }));
            if (empty($ps)) {
                unset($picks['treatment2'], $trace['treatment2']);
            }
            $pick('treatment2', $ps, fn (array $p) => $this->goalKey($p, (string) $secondary));
        }

        foreach (['cleanser', 'moisturizer', 'sunscreen'] as $role) {
            $keyFn = function (array $p) use ($role, $skin) {
                if ($role === 'moisturizer') {
                    return [
                        (float) $p['fit'][$skin],
                        (float) $p['scores']['Hydration'],
                        (float) $p['scores']['Barrier'],
                    ];
                }
                return [
                    (float) $p['fit'][$skin],
                    (float) $p['tolerance'],
                ];
            };
            $ps = array_values(array_filter($pool, fn (array $p) => in_array($role, $p['roles'], true)));
            $pick($role, $ps, $keyFn);
        }

        if ($toner) {
            $pickedSkus = array_values($picks);
            $existing = null;
            foreach ($pool as $p) {
                if (in_array($p['sku'], $pickedSkus, true) && in_array('toner', $p['roles'], true)) {
                    $existing = $p;
                    break;
                }
            }
            if ($existing) {
                $picks['toner'] = $existing['sku'];
                $trace['toner'] = ['reason' => 'same product serves treatment and toner'];
            } else {
                $goals = array_values(array_filter([$primary, $secondary], fn ($g) => $g && !in_array($g, ['eyes', 'blackheads'], true)));
                if (empty($goals)) {
                    $goals = ['maintain'];
                }
                $keyFn = function (array $p) use ($goals) {
                    $vals = [];
                    foreach ($goals as $g) {
                        foreach ($this->goalKey($p, $g) as $v) {
                            $vals[] = $v;
                        }
                    }
                    return $vals;
                };
                $ps = array_values(array_filter($pool, function (array $p) use ($goals) {
                    if (!in_array('toner', $p['roles'], true)) {
                        return false;
                    }
                    foreach ($goals as $g) {
                        if (($this->goalKey($p, $g)[0] ?? 0) > 0) {
                            return true;
                        }
                    }
                    return false;
                }));
                $pick('toner', $ps, $keyFn);
            }
        }

        $uniqueProducts = array_values(array_unique(array_values($picks)));

        return [
            'answers' => $a,
            'effective_goals' => [$primary, $secondary],
            'picks' => $picks,
            'products' => $uniqueProducts,
            'missing' => $missing,
            'trace' => $trace,
        ];
    }

    /**
     * Exact port of runtime/service.py::recommend() + UI enrichment & usage schedule
     */
    public function recommend(array $answers, array $unavailable = [], array $selectedSupplements = [], string $lang = 'ar'): array
    {
        $this->loadData();
        $this->validateAnswers($answers);
        $isEn = $this->scheduleBuilder()->isEnglishLocale($lang);

        $core = $this->selectCore($answers, $unavailable);
        $supplements = $this->chooseSupplements($answers, $core['products'], $unavailable);

        $scenarioKey = implode('|', [
            $answers['primary'],
            $answers['secondary'] ?? 'none',
            $answers['skin'],
            $answers['sensitive'] ? 'yes' : 'no',
        ]);

        // Pre-index UI matrix roles for this scenario if available
        $matrixRoleBySku = [];
        $variants = $this->uiMatrix['variants'] ?? [];
        foreach ($this->uiMatrix['paths'][$scenarioKey] ?? [] as $pIdx) {
            if (isset($variants[$pIdx])) {
                $mp = $variants[$pIdx];
                $matrixRoleBySku[$mp['sku']] = $mp;
            }
        }

        $neededSkus = array_values(array_unique(array_merge(
            array_values($core['picks']),
            array_column($supplements['addons'], 'sku')
        )));
        $productsBySku = !empty($neededSkus)
            ? Product::with(['brand', 'category'])->whereIn('sku', $neededSkus)->get()->keyBy('sku')
            : collect();

        $buildCard = function (string $sku, array $roles) use ($core, $matrixRoleBySku, $productsBySku, $isEn) {
            $dbProd = $productsBySku->get($sku);
            $usageJson = is_array($dbProd?->usage_instructions_json) ? $dbProd->usage_instructions_json : [];
            $matrixCard = $matrixRoleBySku[$sku] ?? null;
            $policy = $this->usagePolicies[$sku] ?? null;
            $shortAr = $this->usageShort[$sku] ?? null;
            $shortEn = $this->scheduleBuilder()->translateUsageShortToEn($shortAr, $sku, $roles);
            $displayRoleAr = $matrixCard['display_role_ar'] ?? $this->scheduleBuilder()->resolveDisplayRoleAr($sku, $roles, $core['effective_goals']);
            $displayRoleEn = $this->scheduleBuilder()->resolveDisplayRoleEn($sku, $roles, $core['effective_goals'], $displayRoleAr);
            $noticeAr = (string) ($usageJson['routine_usage_notice_ar'] ?? '');
            $noticeEn = $this->scheduleBuilder()->translateUsageNoticeToEn($noticeAr);

            if (is_array($policy) && $isEn && isset($policy['label'])) {
                $policy['label_ar'] = $policy['label'];
                $policy['label'] = $this->scheduleBuilder()->translatePolicyLabelToEn($policy['label'], $policy['family'] ?? 'daily');
            }

            $descAr = $dbProd?->description_ar ?? '';

            return [
                'sku' => $sku,
                'brand' => $dbProd?->brand?->name_en ?? '',
                'name' => $dbProd ? $dbProd->fixedFullName() : $sku,
                'size' => $dbProd?->size ?? '',
                'roles' => $roles,
                'routine_step_code' => $matrixCard['routine_step_code'] ?? ($roles[0] ?? 'step'),
                'display_role_ar' => $isEn ? $displayRoleEn : $displayRoleAr,
                'display_role_en' => $displayRoleEn,
                'description_ar' => $descAr,
                'chosen_for_ar' => $descAr,
                'usage' => is_array($usageJson['tiles'] ?? null) ? $usageJson['tiles'] : [],
                'usage_text_ar' => $dbProd?->how_to_use_ar ?? '',
                'usage_short_ar' => $isEn ? ($shortEn ?? '') : ($shortAr ?? ''),
                'usage_short_en' => $shortEn ?? '',
                'usage_policy' => $policy,
                'usage_notice_ar' => $isEn ? $noticeEn : $noticeAr,
                'usage_notice_en' => $noticeEn,
                'frequency' => $dbProd?->usage_frequency_ar ?? '',
                'usage_status' => 'reviewed_product_directions',
                'guide_status' => isset($this->usageShort[$sku]) ? 'reviewed_short_copy' : 'individual_product_directions_only',
            ];
        };

        $cards = [];
        foreach (self::ROLE_ORDER as $role) {
            $sku = $core['picks'][$role] ?? null;
            if ($sku && !in_array($sku, array_column($cards, 'sku'), true)) {
                $assignedRoles = [];
                foreach (self::ROLE_ORDER as $r) {
                    if (($core['picks'][$r] ?? null) === $sku) {
                        $assignedRoles[] = $r;
                    }
                }
                $cards[] = $buildCard($sku, $assignedRoles);
            }
        }

        $additions = [];
        $masks = ['KC0184', 'KC0185', 'KC0189', 'KC0207'];
        foreach ($supplements['addons'] as $x) {
            $item = $buildCard($x['sku'], ['supplement']);
            $item['kind'] = $x['kind'];
            $item['reason_ar'] = $isEn ? ($x['reason_en'] ?? 'Optional routine support') : $x['reason'];
            $item['reason_en'] = $x['reason_en'] ?? 'Optional routine support';
            $item['optional'] = true;
            $item['conditional_puffiness'] = $x['conditional_puffiness'];
            $item['general_support'] = $x['general_support'];

            $roleAr = 'عناية مكمّلة';
            $roleEn = 'Optional Support';
            if (in_array($x['sku'], $masks, true)) {
                $roleAr = 'القناع';
                $roleEn = 'Hydrating Mask';
            } elseif ($x['sku'] === 'KC0173') {
                $roleAr = 'لصقات العين';
                $roleEn = 'Under-Eye Patches';
            } elseif ($x['sku'] === 'KC0153') {
                $roleAr = 'لصقات الحبوب';
                $roleEn = 'Blemish Patches';
            }
            $item['display_role_ar'] = $isEn ? $roleEn : $roleAr;
            $item['display_role_en'] = $roleEn;
            $item['routine_step_code'] = 'supplement';
            $additions[] = $item;
        }

        // Support dynamic supplement schedule recalculation (F04)
        $scheduleItems = $cards;
        if (!empty($selectedSupplements)) {
            foreach ($additions as $addition) {
                if (in_array($addition['sku'], $selectedSupplements, true)) {
                    $scheduleItems[] = $addition;
                }
            }
        }

        $schedule = $this->scheduleBuilder()->buildUsageSchedule($scheduleItems, $lang);

        return [
            'schema_version' => '1',
            'rules_version' => self::VERSION,
            'scenario_key' => $scenarioKey,
            'answers' => $answers,
            'core' => $cards,
            'supplements' => $additions,
            'missing_roles' => $core['missing'],
            'selection_complete' => empty($core['missing']),
            'usage_schedule' => $schedule,
        ];
    }

    private ?R479SupplementSelector $supplementSelector = null;
    private ?R479ScheduleBuilder $scheduleBuilder = null;

    private function supplementSelector(): R479SupplementSelector
    {
        return $this->supplementSelector ??= new R479SupplementSelector($this);
    }

    private function scheduleBuilder(): R479ScheduleBuilder
    {
        return $this->scheduleBuilder ??= new R479ScheduleBuilder($this);
    }

    public function ensureLoaded(): void
    {
        $this->loadData();
    }

    public function getDatasetValue(string $key): mixed
    {
        return $this->{$key};
    }

    public function chooseSupplements(array $a, array $coreIds = [], array $unavailable = []): array
    {
        return $this->supplementSelector()->chooseSupplements($a, $coreIds, $unavailable);
    }

    public function buildUsageSchedule(array $selectedItems, string $lang = 'ar'): array
    {
        return $this->scheduleBuilder()->buildUsageSchedule($selectedItems, $lang);
    }

    public function buildScheduleFromSkus(array $skus, string $lang = 'ar'): array
    {
        return $this->scheduleBuilder()->buildScheduleFromSkus($skus, $lang);
    }

    public function isEnglishLocale(?string $lang): bool
    {
        return $this->scheduleBuilder()->isEnglishLocale($lang);
    }

    public function containsArabic(?string $text): bool
    {
        return \App\Support\BilingualText::containsArabic($text);
    }

    public function translatePolicyLabelToEn(?string $labelAr, string $family = 'daily'): string
    {
        return $this->scheduleBuilder()->translatePolicyLabelToEn($labelAr, $family);
    }

    public function translateUsageNoticeToEn(?string $noticeAr): string
    {
        return $this->scheduleBuilder()->translateUsageNoticeToEn($noticeAr);
    }

    public function translateDisplayRoleToEn(?string $roleAr): ?string
    {
        return $this->scheduleBuilder()->translateDisplayRoleToEn($roleAr);
    }

    public function translateUsageShortToEn(?string $shortAr, string $sku = '', array $roles = []): ?string
    {
        return $this->scheduleBuilder()->translateUsageShortToEn($shortAr, $sku, $roles);
    }

    public function getCatalogUsageDefaults(): array
    {
        return $this->scheduleBuilder()->getCatalogUsageDefaults();
    }
}