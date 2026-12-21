<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

/**
 * Trait PreservesPolicyContentMetadata
 *
 * Ensures structured policy metadata (meta, days_max, paths, settings,
 * operator_notice, and section_groups) stored inside content_ar/content_en JSON
 * is preserved cleanly when partial Filament forms update sections or intro,
 * and keeps section_groups synchronized whenever section group_titles change.
 */
trait PreservesPolicyContentMetadata
{
    public static function bootPreservesPolicyContentMetadata(): void
    {
        static::saving(function (Model $model): void {
            foreach (['content_ar', 'content_en'] as $field) {
                if (!$model->exists || !$model->isDirty($field)) {
                    continue;
                }

                $current = self::decodePolicyPayload($model->{$field});
                if (!is_array($current)) {
                    continue;
                }

                $original = self::decodePolicyPayload(
                    $model->getRawOriginal($field) ?? $model->getOriginal($field)
                );

                if (is_array($original)) {
                    foreach (['meta', 'days_max', 'paths', 'settings', 'operator_notice'] as $metaKey) {
                        if (!array_key_exists($metaKey, $current) && array_key_exists($metaKey, $original)) {
                            $current[$metaKey] = $original[$metaKey];
                        }
                    }
                }

                if (isset($current['sections']) && is_array($current['sections'])) {
                    $groups = self::derivePolicySectionGroups($current['sections']);
                    if ($groups !== []) {
                        $current['section_groups'] = $groups;
                    } elseif (is_array($original) && !array_key_exists('section_groups', $current) && array_key_exists('section_groups', $original)) {
                        $current['section_groups'] = $original['section_groups'];
                    }
                }

                $model->{$field} = $current;
            }
        });
    }

    private static function decodePolicyPayload(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Build ordered unique section_groups from policy sections array.
     *
     * @param  array<int, mixed>  $sections
     * @return array<int, array{id: string, title: string}>
     */
    private static function derivePolicySectionGroups(array $sections): array
    {
        $seen = [];
        $groups = [];

        foreach ($sections as $item) {
            if (!is_array($item)) {
                continue;
            }
            $sid = trim((string) ($item['section_id'] ?? ''));
            $title = trim((string) ($item['group_title'] ?? ''));
            if ($sid === '' || $title === '' || isset($seen[$sid])) {
                continue;
            }
            $seen[$sid] = true;
            $groups[] = [
                'id'    => $sid,
                'title' => $title,
            ];
        }

        return $groups;
    }
}
