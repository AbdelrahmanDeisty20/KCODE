<?php

namespace App\Services\Quiz;

use App\Models\Concern;
use App\Models\QuizOption;
use App\Models\RoutineGoal;
use App\Models\SkinType;

class QuizAnswerResolver
{
    /**
     * Normalize incoming request payload (supports R479 codes, Option IDs, or Legacy DB IDs)
     * into the canonical R479 4-answer contract + DB foreign keys.
     */
    public function resolveAnswers(array $data): array
    {
        $nested = is_array($data['answers'] ?? null) ? $data['answers'] : [];

        $primaryOption = null;
        $skinOption = null;
        $sensOption = null;
        $secondaryOption = null;

        // 0. Extract raw option IDs from option_ids, options, selected_options or nested answers list
        $extractedOptionIds = [];
        $rawOptionList = $data['option_ids'] ?? $data['options'] ?? $data['selected_options'] ?? null;
        if (!empty($rawOptionList)) {
            $rawOptionList = is_array($rawOptionList) ? $rawOptionList : [$rawOptionList];
            foreach ($rawOptionList as $item) {
                if (is_numeric($item)) {
                    $extractedOptionIds[] = (int) $item;
                } elseif (is_array($item)) {
                    $extractedOptionIds[] = (int) ($item['option_id'] ?? $item['id'] ?? 0);
                }
            }
        }
        if (empty($extractedOptionIds) && !empty($nested) && array_is_list($nested)) {
            foreach ($nested as $item) {
                if (is_numeric($item)) {
                    $extractedOptionIds[] = (int) $item;
                } elseif (is_array($item)) {
                    $extractedOptionIds[] = (int) ($item['option_id'] ?? $item['id'] ?? 0);
                }
            }
        }
        $extractedOptionIds = array_values(array_filter($extractedOptionIds));

        if (!empty($extractedOptionIds)) {
            $optionsById = QuizOption::with('question')->whereIn('id', $extractedOptionIds)->get();
            foreach ($optionsById as $opt) {
                $step = (int) ($opt->question?->step_number ?? 0);
                $qKey = $opt->question?->key ?? '';
                if ($qKey === 'q1' || $step === 1) {
                    $primaryOption = $primaryOption ?? $opt;
                } elseif ($qKey === 'q4' || $step === 2) {
                    $secondaryOption = $secondaryOption ?? $opt;
                } elseif ($qKey === 'skin_type' || $step === 3) {
                    $skinOption = $skinOption ?? $opt;
                } elseif ($qKey === 'sensitivity' || $step === 4) {
                    $sensOption = $sensOption ?? $opt;
                }
            }
        }

        // 1. Resolve Primary Goal ('acne', 'pores', 'blackheads', 'dark_spots', 'dullness', 'redness', 'dryness', 'lines', 'maintain')
        $primaryCode = $nested['primary'] ?? $nested['q1'] ?? $data['primary'] ?? $data['q1'] ?? null;
        $goalId = $data['routine_goal_id'] ?? null;

        if (!empty($data['primary_option_id'])) {
            $primaryOption = QuizOption::find($data['primary_option_id']);
        }
        if (!$primaryOption && $primaryCode) {
            $primaryOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q1')->orWhere('step_number', 1))
                ->where('code', $primaryCode)
                ->first();
        }
        if (!$primaryOption && $goalId) {
            // Match against mapped_id (RoutineGoal foreign key), NEVER against quiz_options.id
            $primaryOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q1')->orWhere('step_number', 1))
                ->where('mapped_id', $goalId)
                ->first();
        }

        if ($primaryOption) {
            $primaryCode = $primaryOption->code;
            $goalId = $primaryOption->mapped_id ?? $goalId;
        }

        if (!$primaryCode && $goalId) {
            $goalModel = RoutineGoal::find($goalId);
            if ($goalModel) {
                $primaryCode = $this->mapGoalModelToCode($goalModel->name_en);
            }
        }

        // 2. Resolve Skin Type ('oily', 'combination', 'normal', 'dry')
        $skinCode = $nested['skin'] ?? $nested['skin_type'] ?? $data['skin'] ?? $data['skin_type'] ?? null;
        $skinTypeId = $data['skin_type_id'] ?? null;

        if (!empty($data['skin_option_id'])) {
            $skinOption = QuizOption::find($data['skin_option_id']);
        }
        if (!$skinOption && $skinCode) {
            $skinOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'skin_type')->orWhere('step_number', 3))
                ->where('code', strtolower((string) $skinCode))
                ->first();
        }
        if (!$skinOption && $skinTypeId) {
            $skinOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'skin_type')->orWhere('step_number', 3))
                ->where('mapped_id', $skinTypeId)
                ->first();
        }

        if ($skinOption) {
            $skinCode = $skinOption->code;
            $skinTypeId = $skinOption->mapped_id ?? $skinTypeId;
        }

        if (!$skinCode && $skinTypeId) {
            $skinModel = SkinType::find($skinTypeId);
            if ($skinModel) {
                $skinCode = $this->mapSkinModelToCode($skinModel->name_en);
            }
        }
        if ($skinCode && !$skinTypeId) {
            $skinModel = SkinType::whereRaw('LOWER(name_en) = ?', [strtolower($skinCode)])->first();
            $skinTypeId = $skinModel?->id;
        }

        // 3. Resolve Sensitivity (boolean true / false)
        $rawSens = $nested['sensitive'] ?? $nested['sensitivity'] ?? $data['sensitive'] ?? $data['sensitivity'] ?? $data['is_sensitive'] ?? null;
        if (!empty($data['sensitivity_option_id'])) {
            $sensOption = QuizOption::find($data['sensitivity_option_id']);
        }
        if ($sensOption && $rawSens === null) {
            $rawSens = $sensOption->code === 'yes' || (int) $sensOption->mapped_id === 1;
        }
        $isSensitive = $this->parseSensitivityBoolean($rawSens);
        if (!$sensOption) {
            $sensOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'sensitivity')->orWhere('step_number', 4))
                ->where('code', $isSensitive ? 'yes' : 'no')
                ->first();
        }

        // 4. Resolve Secondary Concern ('acne', 'pores', 'blackheads', 'dark_spots', 'dullness', 'redness', 'dryness', 'lines', 'oil', 'eyes', or null)
        $rawSecondary = $nested['secondary'] ?? $nested['q4'] ?? $data['secondary'] ?? $data['q4'] ?? null;
        if (is_array($rawSecondary)) {
            $rawSecondary = $rawSecondary[0] ?? null;
        }
        $concernIds = $data['concern_ids'] ?? [];
        if (!is_array($concernIds)) {
            $concernIds = [$concernIds];
        }
        $secondaryCode = $secondaryOption?->code;

        if (!empty($data['secondary_option_id'])) {
            $secondaryOption = QuizOption::find($data['secondary_option_id']);
            $secondaryCode = $secondaryOption?->code;
        }

        if ($rawSecondary !== null && $rawSecondary !== '' && $rawSecondary !== 'none' && $rawSecondary !== 'null') {
            $secondaryCode = strtolower((string) $rawSecondary);
            if (!$secondaryOption) {
                $secondaryOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q4')->orWhere('step_number', 2))
                    ->where('code', $secondaryCode)
                    ->first();
            }
        } elseif (!$secondaryOption && !empty($concernIds)) {
            foreach ($concernIds as $cid) {
                if ($cid === null || $cid === '' || $cid === 'none') {
                    continue;
                }
                $opt = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q4')->orWhere('step_number', 2))
                    ->where(function ($q) use ($cid) {
                        if (is_numeric($cid)) {
                            $q->where('mapped_id', (int) $cid);
                        } else {
                            $q->where('code', strtolower((string) $cid));
                        }
                    })
                    ->first();

                if ($opt && $opt->code !== 'none' && $opt->code !== $primaryCode) {
                    $secondaryOption = $opt;
                    $secondaryCode = $opt->code;
                    break;
                }

                if (is_numeric($cid)) {
                    $cModel = Concern::find((int) $cid);
                    if ($cModel) {
                        $mappedCode = $this->mapConcernModelToCode($cModel->name_en);
                        if ($mappedCode && $mappedCode !== $primaryCode) {
                            $secondaryCode = $mappedCode;
                            $secondaryOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q4')->orWhere('step_number', 2))
                                ->where('code', $secondaryCode)
                                ->first();
                            break;
                        }
                    }
                }
            }
        }

        if ($secondaryOption && $secondaryOption->code && $secondaryOption->code !== 'none') {
            $secondaryCode = $secondaryOption->code;
            if ($secondaryOption->mapped_id && empty($concernIds)) {
                $concernIds = [$secondaryOption->mapped_id];
            }
        }

        if ($secondaryCode === 'none' || $secondaryCode === '') {
            $secondaryCode = null;
        }

        // Check if secondary equals primary
        $explicitSecondaryConflict = ($rawSecondary !== null && $rawSecondary !== 'none' && $secondaryCode === $primaryCode);
        if (!$explicitSecondaryConflict && $secondaryCode === $primaryCode) {
            // If resolved from legacy concern_ids array, automatically clear duplicate primary
            $secondaryCode = null;
        }

        if (!$secondaryOption) {
            $secondaryOption = QuizOption::whereHas('question', fn ($q) => $q->where('key', 'q4')->orWhere('step_number', 2))
                ->where('code', $secondaryCode ?? 'none')
                ->first();
        }

        return [
            'answers' => [
                'primary' => $primaryCode,
                'secondary' => $secondaryCode,
                'skin' => $skinCode ? strtolower((string) $skinCode) : null,
                'sensitive' => $isSensitive,
            ],
            'explicit_secondary_conflict' => $explicitSecondaryConflict,
            'skin_type_id' => $skinTypeId,
            'routine_goal_id' => $goalId,
            'concern_ids' => array_values(array_filter($concernIds, 'is_numeric')),
            'options' => [
                1 => $primaryOption,
                2 => $skinOption,
                3 => $sensOption,
                4 => $secondaryOption,
            ],
        ];
    }
    public function parseSensitivityBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'نعم'], true);
        }
        return false;
    }

    public function mapGoalModelToCode(string $nameEn): string
    {
        $lower = strtolower($nameEn);
        return match (true) {
            str_contains($lower, 'acne') => 'acne',
            str_contains($lower, 'blackhead') => 'blackheads',
            str_contains($lower, 'pore') => 'pores',
            str_contains($lower, 'brighten') || str_contains($lower, 'dark') || str_contains($lower, 'spot') || str_contains($lower, 'pigment') => 'dark_spots',
            str_contains($lower, 'redness') || str_contains($lower, 'sooth') => 'redness',
            str_contains($lower, 'hydrat') || str_contains($lower, 'dry') => 'dryness',
            str_contains($lower, 'line') || str_contains($lower, 'wrinkle') => 'lines',
            str_contains($lower, 'maintain') => 'maintain',
            str_contains($lower, 'radian') || str_contains($lower, 'fresh') || str_contains($lower, 'glow') || str_contains($lower, 'dull') => 'dullness',
            default => 'dullness',
        };
    }

    public function mapSkinModelToCode(string $nameEn): string
    {
        $lower = strtolower($nameEn);
        return match (true) {
            str_contains($lower, 'oily') => 'oily',
            str_contains($lower, 'comb') => 'combination',
            str_contains($lower, 'dry') => 'dry',
            default => 'normal',
        };
    }

    public function mapConcernModelToCode(string $nameEn): ?string
    {
        $lower = strtolower($nameEn);
        return match (true) {
            str_contains($lower, 'acne') => 'acne',
            str_contains($lower, 'pore') && !str_contains($lower, 'clogged') => 'pores',
            str_contains($lower, 'blackhead') || str_contains($lower, 'clogged') => 'blackheads',
            str_contains($lower, 'oil') || str_contains($lower, 'sebum') || str_contains($lower, 'shine') => 'oil',
            str_contains($lower, 'pigment') || str_contains($lower, 'dark') || str_contains($lower, 'spot') => 'dark_spots',
            str_contains($lower, 'redness') || str_contains($lower, 'irritat') || str_contains($lower, 'sooth') => 'redness',
            str_contains($lower, 'dry') || str_contains($lower, 'barrier') || str_contains($lower, 'hydrat') => 'dryness',
            str_contains($lower, 'dull') || str_contains($lower, 'glow') || str_contains($lower, 'radian') => 'dullness',
            str_contains($lower, 'wrinkle') || str_contains($lower, 'line') || str_contains($lower, 'aging') => 'lines',
            str_contains($lower, 'eye') || str_contains($lower, 'circle') => 'eyes',
            default => null,
        };
    }
}