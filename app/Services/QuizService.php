<?php

namespace App\Services;

use App\Http\Resources\API\PRODUCT\ProductListResource;
use App\Http\Resources\API\QUIZ\QuizQuestionResource;
use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentConcern;
use App\Models\AssessmentGoal;
use App\Models\Concern;
use App\Models\Product;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\Routine;
use App\Models\RoutineGoal;
use App\Models\RoutineProduct;
use App\Models\RoutineStep;
use App\Models\Setting;
use App\Models\SkinType;
use App\Services\ActivityLogger;
use App\Services\Quiz\QuizAnswerResolver;
use App\Services\Quiz\QuizDiagnosisService;
use App\Support\BilingualText;
use App\Support\StaticCache;

class QuizService
{
    protected R479EngineService $r479Engine;
    private ?QuizAnswerResolver $answerResolver = null;
    private ?QuizDiagnosisService $diagnosisService = null;

    public function __construct(?R479EngineService $r479Engine = null)
    {
        $this->r479Engine = $r479Engine ?? new R479EngineService();
    }

    /**
     * Get all questions with options ordered by step_number (cached).
     */
    public function getquestions(): array
    {
        $questions = StaticCache::remember('quiz_questions', 'all_with_options', function () {
            return QuizQuestion::with('options')->orderBy('step_number', 'asc')->get();
        });
        if ($questions->isEmpty()) {
            return [
                'status' => false,
                'message' => __('messages.no_questions_available'),
                'data' => [],
            ];
        }

        return [
            'status' => true,
            'message' => __('messages.questions_fetched_successfully'),
            'data' => QuizQuestionResource::collection($questions),
        ];
    }


    private function answerResolver(): QuizAnswerResolver
    {
        return $this->answerResolver ??= new QuizAnswerResolver();
    }

    private function diagnosisService(): QuizDiagnosisService
    {
        return $this->diagnosisService ??= new QuizDiagnosisService($this->r479Engine);
    }

    public function resolveAnswers(array $data): array
    {
        return $this->answerResolver()->resolveAnswers($data);
    }

    /**
     * Save Assessment and recommend custom skincare routine using the canonical R479 Engine.
     */
    public function saveAssessment(array $data): array
    {
        $user = auth('sanctum')->user();
        $lang = $this->diagnosisService()->resolveLocale();

        $resolved = $this->resolveAnswers($data);
        $r479Answers = $resolved['answers'];

        if (empty($r479Answers['skin'])) {
            return [
                'status' => false,
                'message' => __('messages.skin_type_required'),
            ];
        }

        if (empty($r479Answers['primary'])) {
            return [
                'status' => false,
                'message' => __('messages.routine_goal_required'),
            ];
        }

        if ($resolved['explicit_secondary_conflict']) {
            return [
                'status' => false,
                'message' => $lang === 'ar'
                    ? 'لا يمكن اختيار نفس الهدف الأساسي كمشكلة إضافية.'
                    : 'Secondary concern cannot be identical to the primary goal.',
            ];
        }

        try {
            $this->r479Engine->validateAnswers($r479Answers);
        } catch (\InvalidArgumentException $e) {
            return [
                'status' => false,
                'message' => $lang === 'ar'
                    ? 'يرجى التأكد من صحة إجابات تحليل البشرة.'
                    : 'Invalid quiz answers provided.',
            ];
        }

        // Ensure skin_type_id exists in DB for foreign key
        $skinTypeId = $resolved['skin_type_id'];
        if (!$skinTypeId) {
            $skinModel = SkinType::whereRaw('LOWER(name_en) = ?', [$r479Answers['skin']])->first() ?? SkinType::first();
            $skinTypeId = $skinModel?->id;
        }

        if ($user && $skinTypeId) {
            $user->update(['skin_type_id' => $skinTypeId]);
        }

        $scenarioKey = implode('|', [
            $r479Answers['primary'],
            $r479Answers['secondary'] ?? 'none',
            $r479Answers['skin'],
            $r479Answers['sensitive'] ? 'yes' : 'no',
        ]);

        // 1. Save Assessment
        $assessment = Assessment::create([
            'user_id'             => $user ? $user->id : null,
            'skin_type_id'        => $skinTypeId,
            'primary_goal_code'   => $r479Answers['primary'],
            'secondary_goal_code' => $r479Answers['secondary'],
            'is_sensitive'        => $r479Answers['sensitive'],
            'scenario_key'        => $scenarioKey,
        ]);

        $routine = Routine::create([
            'assessment_id' => $assessment->id,
        ]);

        if (!empty($resolved['routine_goal_id'])) {
            AssessmentGoal::create([
                'assessment_id' => $assessment->id,
                'goal_id'       => $resolved['routine_goal_id'],
            ]);
        }

        foreach ($resolved['concern_ids'] as $concernId) {
            if (Concern::where('id', $concernId)->exists()) {
                AssessmentConcern::create([
                    'assessment_id' => $assessment->id,
                    'concern_id'    => $concernId,
                ]);
            }
        }

        // Save 4 Question Answers to assessment_answers & format questions array for API response
        $questionsAndAnswers = [];
        $questionsByStep = QuizQuestion::with('options')->orderBy('step_number', 'asc')->get()->keyBy('step_number');

        foreach ([1, 2, 3, 4] as $stepNum) {
            $qModel = $questionsByStep->get($stepNum);
            $optModel = $resolved['options'][$stepNum] ?? null;

            if ($qModel && $optModel) {
                AssessmentAnswer::create([
                    'assessment_id' => $assessment->id,
                    'question_id'   => $qModel->id,
                    'answer_id'     => $optModel->id,
                ]);
            }

            if ($qModel) {
                $questionsAndAnswers[] = [
                    'question_id'      => $qModel->id,
                    'question_key'     => $qModel->key,
                    'question_title'   => $lang === 'ar'
                        ? ($qModel->title_ar ?: $qModel->title_en)
                        : ($qModel->title_en ?: $qModel->title_ar),
                    'selected_options' => $optModel ? [
                        [
                            'option_id'    => $optModel->id,
                            'code'         => $optModel->code,
                            'option_title' => $lang === 'ar'
                                ? ($optModel->title_ar ?: $optModel->title_en)
                                : ($optModel->title_en ?: $optModel->title_ar),
                            'description'  => $lang === 'ar'
                                ? ($optModel->description_ar ?: $optModel->description)
                                : ($optModel->description_en ?: $optModel->description),
                            'image'        => $optModel->image,
                            'option_type'  => $optModel->option_type,
                            'mapped_id'    => $optModel->mapped_id,
                        ],
                    ] : [],
                ];
            }
        }

        // 2. Query live out-of-stock SKUs from DB for R479 dynamic stock fallback
        $unavailableSkus = Product::where('stock', '<=', 0)
            ->whereNotNull('sku')
            ->pluck('sku')
            ->toArray();

        $selectedSupplements = $data['selected_supplements'] ?? $data['supplement_skus'] ?? [];
        if (!is_array($selectedSupplements)) {
            $selectedSupplements = [];
        }

        // 3. Run R479 Recommendation Engine
        $engineResult = $this->r479Engine->recommend($r479Answers, $unavailableSkus, $selectedSupplements, $lang);
        $isEn = $this->r479Engine->isEnglishLocale($lang);

        // Preload Eloquent Product models for all recommended SKUs
        $allSkus = array_values(array_unique(array_merge(
            array_column($engineResult['core'], 'sku'),
            array_column($engineResult['supplements'], 'sku')
        )));

        $productsBySku = Product::with([
            'brand',
            'category',
            'subCategory',
            'marketingDetail',
            'recommendationRule',
            'reviews',
            'goals',
            'concerns',
            'images',
        ])->whereIn('sku', $allSkus)->get()->keyBy('sku');

        $stepsByOrder = RoutineStep::orderBy('order', 'asc')->get()->keyBy('order');

        // 4. Build Primary Routine Response & save RoutineProduct records
        $primaryRoutineResponse = [];
        $orderIndex = 1;
        foreach ($engineResult['core'] as $card) {
            $sku = $card['sku'];
            $product = $productsBySku->get($sku);
            if (!$product) {
                continue;
            }

            $stepOrder = $this->diagnosisService()->mapRoleToStepOrder($card['routine_step_code'] ?? ($card['roles'][0] ?? 'cleanser'));
            $stepModel = $stepsByOrder->get($stepOrder);

            RoutineProduct::create([
                'routine_id'               => $routine->id,
                'product_id'               => $product->id,
                'step'                     => $stepOrder,
                'replaced_with_product_id' => $product->id,
                'accepted'                 => true,
            ]);

            $useTimeAr = $this->diagnosisService()->mapPeriodToArabic($card['usage_policy']['period'] ?? 'both', $lang);
            $badgeAr = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_badge_ar', 'routine_usage_badge_en', $isEn)
                ?? $this->diagnosisService()->mapBadgeLabel($card['usage_policy'] ?? [], $lang);
            $displayRole = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_role_ar', 'routine_role_en', $isEn)
                ?? $card['display_role_ar'];
            $chosenFor = $isEn
                ? (BilingualText::cleanEnglish($product->english_brief_insight ?? null)
                    ?? BilingualText::cleanEnglish($product->english_description ?? null)
                    ?? '')
                : $card['chosen_for_ar'];
            $usageText = $isEn
                ? (BilingualText::cleanEnglish($product->english_how_to_use ?? null)
                    ?? BilingualText::cleanEnglish($product->formatEnglishHowToUseLines())
                    ?? '')
                : ($card['usage_text_ar'] ?? '');
            $usageTiles = $isEn
                ? ($product->usage_instructions['tiles'] ?? [])
                : ($card['usage'] ?? []);
            $usageShort = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_short_ar', 'routine_usage_short_en', $isEn)
                ?? ($card['usage_short_ar'] ?? '');
            $usageNotice = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_notice_ar', 'routine_usage_notice_en', $isEn)
                ?? ($card['usage_notice_ar'] ?? '');

            $primaryRoutineResponse[] = [
                'display_order'       => $orderIndex++,
                'selected_by_default' => true,
                'step_id'             => $stepModel?->id ?? $orderIndex,
                'sku'                 => $sku,
                'roles'               => $card['roles'],
                'display_role'        => $displayRole,
                'display_role_ar'     => $displayRole,
                'routine_step'        => $displayRole,
                'routine_step_ar'     => $displayRole,
                'routine_step_code'   => $card['routine_step_code'],
                'use_time'            => $useTimeAr,
                'use_time_ar'         => $useTimeAr,
                'usage_badge'         => $badgeAr,
                'usage_badge_ar'      => $badgeAr,
                'chosen_for'          => $chosenFor,
                'chosen_for_ar'       => $chosenFor,
                'usage_short'         => $usageShort,
                'usage_short_ar'      => $usageShort,
                'usage_text'          => $usageText,
                'usage_text_ar'       => $usageText,
                'usage_tiles'         => $usageTiles,
                'usage_policy'        => $card['usage_policy'] ?? null,
                'usage_notice'        => $usageNotice,
                'usage_notice_ar'     => $usageNotice,
                'product'             => ProductListResource::make($product),
            ];
        }

        // 5. Build Routine Support Response (up to 3 supplements)
        $routineSupportResponse = [];
        $orderIndex = 1;
        foreach ($engineResult['supplements'] as $card) {
            $sku = $card['sku'];
            $product = $productsBySku->get($sku);
            if (!$product) {
                continue;
            }

            $useTimeAr = $this->diagnosisService()->mapPeriodToArabic($card['usage_policy']['period'] ?? 'evening', $lang);
            $badgeAr = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_badge_ar', 'routine_usage_badge_en', $isEn)
                ?? $this->diagnosisService()->mapBadgeLabel($card['usage_policy'] ?? [], $lang);

            $masks = ['KC0184', 'KC0185', 'KC0189', 'KC0207'];
            $isMask = in_array($sku, $masks, true);
            $nightVariant = $isMask ? [
                'id' => 'mask:' . $sku,
                'label' => Setting::getForLocale('routine_variant_mask_label', $lang, $isEn ? 'Mask Night (Instead of Moisturizer)' : 'ليلة القناع بدل المرطب'),
                'badge' => Setting::getForLocale('routine_variant_mask_badge', $lang, $isEn ? '1–2 times weekly' : 'مرة إلى مرتين أسبوعيًا'),
                'note' => Setting::getForLocale('routine_variant_mask_note', $lang, $isEn ? 'On mask nights, the mask replaces moisturizer after serum.' : 'في ليلة القناع، يحلّ الماسك محل المرطب بعد السيروم.'),
            ] : ($sku === 'KC0085' ? [
                'id' => 'wash-mask',
                'label' => Setting::getForLocale('routine_variant_wash_mask_label', $lang, $isEn ? 'Pore Mask Night' : 'ليلة قناع المسام'),
                'badge' => Setting::getForLocale('routine_variant_wash_mask_badge', $lang, $isEn ? '1–2 times weekly' : 'مرة إلى مرتين أسبوعيًا'),
                'note' => Setting::getForLocale('routine_variant_wash_mask_note', $lang, $isEn ? 'Use after cleanser and before toner.' : 'يُستخدم بعد الغسول وقبل التونر.'),
            ] : ($sku === 'KC0173' ? [
                'id' => 'eye-patch',
                'label' => Setting::getForLocale('routine_variant_eye_patch_label', $lang, $isEn ? 'Eye Patch Night' : 'ليلة لصقات العين'),
                'badge' => Setting::getForLocale('routine_variant_eye_patch_badge', $lang, $isEn ? '2–3 times weekly' : '2–3 مرات أسبوعيًا'),
                'note' => Setting::getForLocale('routine_variant_eye_patch_note', $lang, $isEn ? 'Place under the eyes for 10–20 minutes after cleansing.' : 'تُوضع تحت العينين لمدة 10–20 دقيقة بعد التنظيف.'),
            ] : null));

            $supportRole = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_role_ar', 'routine_role_en', $isEn)
                ?? $card['display_role_ar']
                ?? ($isEn ? 'Optional Support' : 'عناية مكمّلة');
            $supportChosenFor = $isEn
                ? (BilingualText::cleanEnglish($product->english_brief_insight ?? null)
                    ?? BilingualText::cleanEnglish($product->english_description ?? null)
                    ?? '')
                : $card['chosen_for_ar'];
            $supportUsageShort = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_short_ar', 'routine_usage_short_en', $isEn)
                ?? ($card['usage_short_ar'] ?? '');
            $supportUsageText = $isEn
                ? (BilingualText::cleanEnglish($product->english_how_to_use ?? null)
                    ?? BilingualText::cleanEnglish($product->formatEnglishHowToUseLines())
                    ?? '')
                : ($card['usage_text_ar'] ?? '');
            $supportUsageTiles = $isEn
                ? ($product->usage_instructions['tiles'] ?? [])
                : ($card['usage'] ?? []);
            $supportNotice = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_notice_ar', 'routine_usage_notice_en', $isEn)
                ?? ($card['usage_notice_ar'] ?? '');
            $supportReason = $card['reason_ar'] ?? '';

            $scheduleStep = [
                'sku' => $sku,
                'brand' => $product->brand?->name_en ?? ($card['brand'] ?? ''),
                'name' => $product->fixedFullName(),
                'display_role' => $supportRole,
                'display_role_ar' => $supportRole,
                'usage_short' => $supportUsageShort ?: $supportUsageText,
                'usage_short_ar' => $supportUsageShort ?: $supportUsageText,
                'usage_notice' => $supportNotice,
                'usage_notice_ar' => $supportNotice,
                'order' => $card['usage_policy']['order'] ?? 55,
                'family' => $card['usage_policy']['family'] ?? 'weekly',
                'label' => $badgeAr,
                'period' => $card['usage_policy']['period'] ?? 'evening',
            ];

            $routineSupportResponse[] = [
                'display_order'       => $orderIndex++,
                'selected_by_default' => in_array($sku, $selectedSupplements, true),
                'step_id'             => null,
                'sku'                 => $sku,
                'kind'                => $card['kind'] ?? 'supplement',
                'roles'               => ['supplement'],
                'display_role'        => $supportRole,
                'display_role_ar'     => $supportRole,
                'routine_step'        => $supportRole,
                'routine_step_ar'     => $supportRole,
                'routine_step_code'   => 'supplement',
                'use_time'            => $useTimeAr,
                'use_time_ar'         => $useTimeAr,
                'usage_badge'         => $badgeAr,
                'usage_badge_ar'      => $badgeAr,
                'chosen_for'          => $supportChosenFor,
                'chosen_for_ar'       => $supportChosenFor,
                'reason'              => $supportReason,
                'reason_ar'           => $supportReason,
                'usage_short'         => $supportUsageShort,
                'usage_short_ar'      => $supportUsageShort,
                'usage_text'          => $supportUsageText,
                'usage_text_ar'       => $supportUsageText,
                'usage_tiles'         => $supportUsageTiles,
                'usage_policy'        => $card['usage_policy'] ?? null,
                'usage_notice'        => $supportNotice,
                'usage_notice_ar'     => $supportNotice,
                'usage_schedule_step' => $scheduleStep,
                'night_variant'       => $nightVariant,
                'product'             => ProductListResource::make($product),
            ];
        }

        // Sync usage_schedule steps with fixed English DB product names & Dashboard overrides
        $usageSchedule = $this->diagnosisService()->applyDashboardProductOverridesToSchedule($engineResult['usage_schedule'], $productsBySku, $isEn);

        // 6. Build Diagnosis Summary matching R479 presentation.js profile()
        $diagnosis = $this->diagnosisService()->buildDiagnosis($r479Answers, $resolved['options'], $lang);

        $clientName = $user?->name ?? 'زائر المتجر';
        ActivityLogger::log(
            event: 'quiz_completed',
            description: "قام العميل/الزائر [{$clientName}] بإجراء تحليل البشرة والحصول على روتين مخصص (الحالة: {$scenarioKey})",
            subjectType: 'Assessment',
            subjectId: $assessment->id,
            newValues: [
                'scenario_key' => $scenarioKey,
                'routine_id'   => $routine->id,
            ],
            userId: $user?->id,
            userName: $clientName
        );

        return [
            'status' => true,
            'message' => __('messages.routine_recommended_successfully'),
            'data' => [
                'is_routine_added'   => true,
                'routine_id'         => $routine->id,
                'rules_version'      => R479EngineService::VERSION,
                'scenario_key'       => $scenarioKey,
                'selection_complete' => $engineResult['selection_complete'],
                'missing_roles'      => $engineResult['missing_roles'],
                'diagnosis'          => $diagnosis,
                'questions'          => $questionsAndAnswers,
                'primary_routine'    => $primaryRoutineResponse,
                'routine_support'    => $routineSupportResponse,
                'cart_addons'        => [],
                'usage_schedule'     => $usageSchedule,
            ],
        ];
    }

    public function recalculateSchedule(array $skus, ?string $lang = null): array
    {
        return $this->diagnosisService()->recalculateSchedule($skus, $lang);
    }
}