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
use App\Models\QuizQuestion;
use App\Models\Routine;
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

        if ($validationError = $this->validateResolvedAnswers($resolved, $r479Answers, $lang)) {
            return $validationError;
        }

        $skinTypeId = $this->resolveSkinTypeId($resolved, $r479Answers, $user);
        $scenarioKey = implode('|', [
            $r479Answers['primary'],
            $r479Answers['secondary'] ?? 'none',
            $r479Answers['skin'],
            $r479Answers['sensitive'] ? 'yes' : 'no',
        ]);

        ['assessment' => $assessment, 'routine' => $routine] = $this->persistAssessmentAndRelations(
            $resolved,
            $r479Answers,
            $user?->id,
            $skinTypeId,
            $scenarioKey
        );

        $questionsAndAnswers = $this->saveAndFormatQuestions($assessment, $resolved, $lang);

        // Query live out-of-stock SKUs from DB for R479 dynamic stock fallback
        $unavailableSkus = Product::where('stock', '<=', 0)
            ->whereNotNull('sku')
            ->pluck('sku')
            ->toArray();

        $selectedSupplements = $data['selected_supplements'] ?? $data['supplement_skus'] ?? [];
        if (!is_array($selectedSupplements)) {
            $selectedSupplements = [];
        }

        $engineResult = $this->r479Engine->recommend($r479Answers, $unavailableSkus, $selectedSupplements, $lang);
        $isEn = $this->r479Engine->isEnglishLocale($lang);
        $productsBySku = $this->loadRecommendedProductsBySku($engineResult);
        $stepsByOrder = RoutineStep::orderBy('order', 'asc')->get()->keyBy('order');

        $primaryRoutineResponse = $this->buildPrimaryRoutineCards(
            $routine,
            $engineResult['core'],
            $productsBySku,
            $stepsByOrder,
            $lang,
            $isEn
        );

        $routineSupportResponse = $this->buildSupportRoutineCards(
            $engineResult['supplements'],
            $productsBySku,
            $selectedSupplements,
            $lang,
            $isEn
        );

        $usageSchedule = $this->diagnosisService()->applyDashboardProductOverridesToSchedule(
            $engineResult['usage_schedule'],
            $productsBySku,
            $isEn
        );

        $diagnosis = $this->diagnosisService()->buildDiagnosis($r479Answers, $resolved['options'], $lang);

        $this->logQuizCompletion($user, $assessment, $routine, $scenarioKey);

        return [
            'status'  => true,
            'message' => __('messages.routine_recommended_successfully'),
            'data'    => [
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

    /**
     * Validate normalized quiz answers before persisting or invoking the R479 engine.
     */
    private function validateResolvedAnswers(array $resolved, array $r479Answers, string $lang): ?array
    {
        if (empty($r479Answers['skin'])) {
            return [
                'status'  => false,
                'message' => __('messages.skin_type_required'),
            ];
        }

        if (empty($r479Answers['primary'])) {
            return [
                'status'  => false,
                'message' => __('messages.routine_goal_required'),
            ];
        }

        if ($resolved['explicit_secondary_conflict']) {
            return [
                'status'  => false,
                'message' => $lang === 'ar'
                    ? 'لا يمكن اختيار نفس الهدف الأساسي كمشكلة إضافية.'
                    : 'Secondary concern cannot be identical to the primary goal.',
            ];
        }

        try {
            $this->r479Engine->validateAnswers($r479Answers);
        } catch (\InvalidArgumentException $e) {
            return [
                'status'  => false,
                'message' => $lang === 'ar'
                    ? 'يرجى التأكد من صحة إجابات تحليل البشرة.'
                    : 'Invalid quiz answers provided.',
            ];
        }

        return null;
    }

    /**
     * Resolve and persist skin type ID onto the authenticated user if available.
     */
    private function resolveSkinTypeId(array $resolved, array $r479Answers, $user): ?int
    {
        $skinTypeId = $resolved['skin_type_id'];
        if (!$skinTypeId) {
            $skinModel = SkinType::whereRaw('LOWER(name_en) = ?', [$r479Answers['skin']])->first() ?? SkinType::first();
            $skinTypeId = $skinModel?->id;
        }

        if ($user && $skinTypeId) {
            $user->update(['skin_type_id' => $skinTypeId]);
        }

        return $skinTypeId;
    }

    /**
     * Persist Assessment, parent Routine, and goal/concern pivot records.
     *
     * @return array{assessment: Assessment, routine: Routine}
     */
    private function persistAssessmentAndRelations(
        array $resolved,
        array $r479Answers,
        ?int $userId,
        ?int $skinTypeId,
        string $scenarioKey
    ): array {
        $assessment = Assessment::create([
            'user_id'             => $userId,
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

        return ['assessment' => $assessment, 'routine' => $routine];
    }

    /**
     * Persist the 4 quiz step answers and format them for the API response.
     */
    private function saveAndFormatQuestions(Assessment $assessment, array $resolved, string $lang): array
    {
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

        return $questionsAndAnswers;
    }

    /**
     * Eager-load all recommended Product models keyed by SKU.
     */
    private function loadRecommendedProductsBySku(array $engineResult)
    {
        $allSkus = array_values(array_unique(array_merge(
            array_column($engineResult['core'], 'sku'),
            array_column($engineResult['supplements'], 'sku')
        )));

        return Product::with([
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
    }

    /**
     * Resolve localized routine role, insights, and usage strings for a core or support card.
     */
    private function resolveCardUsageFields(Product $product, array $card, string $lang, bool $isEn, string $defaultPeriod, ?string $fallbackRole = null): array
    {
        $useTime = $this->diagnosisService()->mapPeriodToArabic($card['usage_policy']['period'] ?? $defaultPeriod, $lang);
        $badge = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_usage_badge_ar', 'routine_usage_badge_en', $isEn)
            ?? $this->diagnosisService()->mapBadgeLabel($card['usage_policy'] ?? [], $lang);
        $displayRole = $this->diagnosisService()->resolveProductUsageOverride($product, 'routine_role_ar', 'routine_role_en', $isEn)
            ?? $card['display_role_ar']
            ?? $fallbackRole;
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

        return [
            'use_time'     => $useTime,
            'usage_badge'  => $badge,
            'display_role' => $displayRole,
            'chosen_for'   => $chosenFor,
            'usage_short'  => $usageShort,
            'usage_text'   => $usageText,
            'usage_tiles'  => $usageTiles,
            'usage_notice' => $usageNotice,
        ];
    }

    /**
     * Save primary RoutineProduct records and format the primary routine cards array.
     */
    private function buildPrimaryRoutineCards(
        Routine $routine,
        array $coreCards,
        $productsBySku,
        $stepsByOrder,
        string $lang,
        bool $isEn
    ): array {
        $response = [];
        $orderIndex = 1;

        foreach ($coreCards as $card) {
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

            $fields = $this->resolveCardUsageFields($product, $card, $lang, $isEn, 'both');
            $displayOrder = $orderIndex++;

            $response[] = [
                'display_order'       => $displayOrder,
                'selected_by_default' => true,
                'step_id'             => $stepModel?->id ?? $orderIndex,
                'sku'                 => $sku,
                'roles'               => $card['roles'],
                'display_role'        => $fields['display_role'],
                'display_role_ar'     => $fields['display_role'],
                'routine_step'        => $fields['display_role'],
                'routine_step_ar'     => $fields['display_role'],
                'routine_step_code'   => $card['routine_step_code'],
                'use_time'            => $fields['use_time'],
                'use_time_ar'         => $fields['use_time'],
                'usage_badge'         => $fields['usage_badge'],
                'usage_badge_ar'      => $fields['usage_badge'],
                'chosen_for'          => $fields['chosen_for'],
                'chosen_for_ar'       => $fields['chosen_for'],
                'usage_short'         => $fields['usage_short'],
                'usage_short_ar'      => $fields['usage_short'],
                'usage_text'          => $fields['usage_text'],
                'usage_text_ar'       => $fields['usage_text'],
                'usage_tiles'         => $fields['usage_tiles'],
                'usage_policy'        => $card['usage_policy'] ?? null,
                'usage_notice'        => $fields['usage_notice'],
                'usage_notice_ar'     => $fields['usage_notice'],
                'product'             => ProductListResource::make($product),
            ];
        }

        return $response;
    }

    /**
     * Format optional support routine cards (up to 3 supplements) with schedule metadata.
     */
    private function buildSupportRoutineCards(
        array $supplementCards,
        $productsBySku,
        array $selectedSupplements,
        string $lang,
        bool $isEn
    ): array {
        $response = [];
        $orderIndex = 1;

        foreach ($supplementCards as $card) {
            $sku = $card['sku'];
            $product = $productsBySku->get($sku);
            if (!$product) {
                continue;
            }

            $fields = $this->resolveCardUsageFields(
                $product,
                $card,
                $lang,
                $isEn,
                'evening',
                $isEn ? 'Optional Support' : 'عناية مكمّلة'
            );
            $supportReason = $card['reason_ar'] ?? '';

            $scheduleStep = [
                'sku'             => $sku,
                'brand'           => $product->brand?->name_en ?? ($card['brand'] ?? ''),
                'name'            => $product->fixedFullName(),
                'display_role'    => $fields['display_role'],
                'display_role_ar' => $fields['display_role'],
                'usage_short'     => $fields['usage_short'] ?: $fields['usage_text'],
                'usage_short_ar'  => $fields['usage_short'] ?: $fields['usage_text'],
                'usage_notice'    => $fields['usage_notice'],
                'usage_notice_ar' => $fields['usage_notice'],
                'order'           => $card['usage_policy']['order'] ?? 55,
                'family'          => $card['usage_policy']['family'] ?? 'weekly',
                'label'           => $fields['usage_badge'],
                'period'          => $card['usage_policy']['period'] ?? 'evening',
            ];

            $response[] = [
                'display_order'       => $orderIndex++,
                'selected_by_default' => in_array($sku, $selectedSupplements, true),
                'step_id'             => null,
                'sku'                 => $sku,
                'kind'                => $card['kind'] ?? 'supplement',
                'roles'               => ['supplement'],
                'display_role'        => $fields['display_role'],
                'display_role_ar'     => $fields['display_role'],
                'routine_step'        => $fields['display_role'],
                'routine_step_ar'     => $fields['display_role'],
                'routine_step_code'   => 'supplement',
                'use_time'            => $fields['use_time'],
                'use_time_ar'         => $fields['use_time'],
                'usage_badge'         => $fields['usage_badge'],
                'usage_badge_ar'      => $fields['usage_badge'],
                'chosen_for'          => $fields['chosen_for'],
                'chosen_for_ar'       => $fields['chosen_for'],
                'reason'              => $supportReason,
                'reason_ar'           => $supportReason,
                'usage_short'         => $fields['usage_short'],
                'usage_short_ar'      => $fields['usage_short'],
                'usage_text'          => $fields['usage_text'],
                'usage_text_ar'       => $fields['usage_text'],
                'usage_tiles'         => $fields['usage_tiles'],
                'usage_policy'        => $card['usage_policy'] ?? null,
                'usage_notice'        => $fields['usage_notice'],
                'usage_notice_ar'     => $fields['usage_notice'],
                'usage_schedule_step' => $scheduleStep,
                'night_variant'       => $this->resolveSupportNightVariant($sku, $lang, $isEn),
                'product'             => ProductListResource::make($product),
            ];
        }

        return $response;
    }

    /**
     * Resolve optional night-swap schedule label for specialized masks/eye patches.
     */
    private function resolveSupportNightVariant(string $sku, string $lang, bool $isEn): ?array
    {
        if (in_array($sku, ['KC0184', 'KC0185', 'KC0189', 'KC0207'], true)) {
            return [
                'id'    => 'mask:' . $sku,
                'label' => Setting::getForLocale('routine_variant_mask_label', $lang, $isEn ? 'Mask Night (Instead of Moisturizer)' : 'ليلة القناع بدل المرطب'),
                'badge' => Setting::getForLocale('routine_variant_mask_badge', $lang, $isEn ? '1–2 times weekly' : 'مرة إلى مرتين أسبوعيًا'),
                'note'  => Setting::getForLocale('routine_variant_mask_note', $lang, $isEn ? 'On mask nights, the mask replaces moisturizer after serum.' : 'في ليلة القناع، يحلّ الماسك محل المرطب بعد السيروم.'),
            ];
        }

        if ($sku === 'KC0085') {
            return [
                'id'    => 'wash-mask',
                'label' => Setting::getForLocale('routine_variant_wash_mask_label', $lang, $isEn ? 'Pore Mask Night' : 'ليلة قناع المسام'),
                'badge' => Setting::getForLocale('routine_variant_wash_mask_badge', $lang, $isEn ? '1–2 times weekly' : 'مرة إلى مرتين أسبوعيًا'),
                'note'  => Setting::getForLocale('routine_variant_wash_mask_note', $lang, $isEn ? 'Use after cleanser and before toner.' : 'يُستخدم بعد الغسول وقبل التونر.'),
            ];
        }

        if ($sku === 'KC0173') {
            return [
                'id'    => 'eye-patch',
                'label' => Setting::getForLocale('routine_variant_eye_patch_label', $lang, $isEn ? 'Eye Patch Night' : 'ليلة لصقات العين'),
                'badge' => Setting::getForLocale('routine_variant_eye_patch_badge', $lang, $isEn ? '2–3 times weekly' : '2–3 مرات أسبوعيًا'),
                'note'  => Setting::getForLocale('routine_variant_eye_patch_note', $lang, $isEn ? 'Place under the eyes for 10–20 minutes after cleansing.' : 'تُوضع تحت العينين لمدة 10–20 دقيقة بعد التنظيف.'),
            ];
        }

        return null;
    }

    /**
     * Record quiz assessment completion in the activity log.
     */
    private function logQuizCompletion($user, Assessment $assessment, Routine $routine, string $scenarioKey): void
    {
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
    }

    public function recalculateSchedule(array $skus, ?string $lang = null): array
    {
        return $this->diagnosisService()->recalculateSchedule($skus, $lang);
    }
}