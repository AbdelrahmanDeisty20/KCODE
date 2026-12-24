<?php

namespace App\Support;

class BilingualText
{
    /**
     * Check whether a string contains any Arabic Unicode characters.
     */
    public static function containsArabic(?string $text): bool
    {
        return $text !== null && preg_match('/\p{Arabic}/u', $text) === 1;
    }

    /**
     * Return trimmed value only when non-empty and free of Arabic script (safe for EN fields).
     */
    public static function cleanEnglish(?string $value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '' || self::containsArabic($trimmed)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Pick a localized string strictly matching 'ar' or 'en', guarding EN against Arabic leaks.
     */
    public static function pickLocalized(string $lang, ?string $arValue, ?string $enValue, ?string $fallback = null): ?string
    {
        if ($lang === 'en') {
            $cleanEn = self::cleanEnglish($enValue);
            if ($cleanEn !== null) {
                return $cleanEn;
            }

            $cleanFallback = self::cleanEnglish($fallback);
            if ($cleanFallback !== null) {
                return $cleanFallback;
            }

            return null;
        }

        $arTrimmed = trim((string) $arValue);
        if ($arTrimmed !== '') {
            return $arTrimmed;
        }

        $enTrimmed = trim((string) $enValue);
        if ($enTrimmed !== '') {
            return $enTrimmed;
        }

        return $fallback;
    }

    /**
     * Pick localized string array cleanly (never emitting Arabic strings in English mode).
     */
    public static function pickLocalizedArray(string $lang, ?array $arItems, ?array $enItems): array
    {
        $arList = is_array($arItems)
            ? array_values(array_filter(array_map('strval', $arItems), fn (string $v) => trim($v) !== ''))
            : [];

        if ($lang === 'ar') {
            return $arList;
        }

        $enList = is_array($enItems)
            ? array_values(array_filter(array_map(fn ($v) => self::cleanEnglish((string) $v), $enItems)))
            : [];

        if (!empty($enList)) {
            return $enList;
        }

        return array_values(array_filter(array_map(fn (string $v) => self::cleanEnglish($v), $arList)));
    }
}
