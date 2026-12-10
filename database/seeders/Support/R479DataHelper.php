<?php

namespace Database\Seeders\Support;

use App\Models\Concern;
use App\Models\Product;
use App\Models\ProductConcern;
use App\Models\ProductGoal;
use App\Models\ProductSkinType;
use App\Models\RoutineGoal;
use App\Models\SkinType;

class R479DataHelper
{
    public const SENSITIVE_ELIGIBLE_SKUS = [
        'KC0001', 'KC0002', 'KC0008', 'KC0010', 'KC0012', 'KC0026', 'KC0043', 'KC0061',
        'KC0075', 'KC0078', 'KC0081', 'KC0083', 'KC0085', 'KC0093', 'KC0095', 'KC0097',
        'KC0109', 'KC0122', 'KC0126', 'KC0170', 'KC0198', 'KC0259',
    ];

    private const SKIN_FIT_COLUMNS = [
        'Oily'        => 'Fit Oily',
        'Combination' => 'Fit Combination',
        'Normal'      => 'Fit Normal',
        'Dry'         => 'Fit Dry',
    ];

    private const CONCERN_SNAPSHOT_COLUMNS = [
        'Acne'             => 'Acne & Blemishes',
        'Oil Control'      => 'Pores & Blackheads',
        'Pores'            => 'Pores & Blackheads',
        'Blackheads'       => 'Pores & Blackheads',
        'Pigmentation PIH' => 'Pigmentation & Dark Spots',
        'Redness PIE'      => 'Redness & Irritation',
        'Barrier'          => 'Skin Barrier',
        'Hydration'        => 'Dryness & Hydration',
        'Radiance'         => 'Dullness & Lack of Glow',
        'Lines'            => 'Wrinkles & Fine Lines',
        'Eye Dark Circles' => 'Eye Contour Concerns',
        'Eye Puffiness'    => 'Eye Contour Concerns',
    ];

    private const GOAL_SNAPSHOT_COLUMNS = [
        'Radiance'         => 'Radiance & Freshness',
        'Acne'             => 'Acne & Scars',
        'Oil Control'      => 'Pore Care',
        'Pores'            => 'Pore Care',
        'Blackheads'       => 'Pore Care',
        'Pigmentation PIH' => 'Brightening & Evening Tone',
        'Hydration'        => 'Hydration & Protection',
        'Barrier'          => 'Hydration & Protection',
    ];

    public static function cleanHtml(?string $html): string
    {
        if (empty($html)) {
            return '';
        }

        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public static function extractBetween(?string $str, string $start, string $end): string
    {
        if (empty($str)) {
            return '';
        }

        $s = strpos($str, $start);
        if ($s === false) {
            return '';
        }

        $s += strlen($start);
        $e = strpos($str, $end, $s);
        if ($e === false) {
            return '';
        }

        return trim(substr($str, $s, $e - $s));
    }

    /**
     * Extract product spec definition pairs, preserving nested <bdi> rating tags (SPF/PA).
     *
     * @return array<string, string>
     */
    public static function extractCompactSpecs(?string $html): array
    {
        $specsSection = self::extractBetween($html, 'class="cq-kr-spec-list">', '</dl>');
        if ($specsSection === '') {
            return [];
        }

        $specEntries = [];
        if (preg_match_all('/<dt>([^<]+)<\/dt>\s*<dd[^>]*>([\s\S]*?)<\/dd>/u', $specsSection, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $row) {
                $label = trim($row[1]);
                $value = self::cleanHtml($row[2]);
                if ($label !== '' && $value !== '') {
                    $specEntries[$label] = $value;
                }
            }
        }

        return $specEntries;
    }

    /**
     * Extract full INCI string, preserving any reference note paragraph preceding `cq-kr-inci` inside `cq-kp-inci-body`.
     */
    public static function extractCompactInci(?string $html): string
    {
        $inciBody = self::extractBetween($html, 'class="cq-kp-inci-body">', '</div>');
        $inciNote = '';
        if ($inciBody !== '' && preg_match('/<p(?:\s+[^>]*)?>([\s\S]*?)<\/p>\s*<p[^>]*class="cq-kr-inci"/u', $inciBody, $noteMatch)) {
            $inciNote = self::cleanHtml($noteMatch[1]);
        }

        $inciHtml = self::extractBetween($html, 'class="cq-kr-inci"', '</p>');
        $inci = self::cleanHtml($inciHtml);
        $inci = trim((string) preg_replace('/^[^>]*>/', '', $inci));

        if ($inciNote !== '' && $inci !== '' && !str_contains($inci, $inciNote)) {
            return $inciNote . "\n" . $inci;
        }

        return $inci;
    }

    /**
     * Determine sensitive-skin suitability from canonical R479 snapshot and summary HTML.
     */
    public static function isSensitiveEligible(string $sku, array $snap, string $fitStatus = ''): bool
    {
        return $fitStatus === 'مناسب للبشرة الحساسة'
            || in_array($sku, self::SENSITIVE_ELIGIBLE_SKUS, true)
            || ($snap['Sensitive Classification'] ?? '') === 'مناسب للبشرة الحساسة';
    }

    /**
     * Non-destructively attach skin types, concerns, and goals for a product from r479_master_snapshot.json.
     */
    public static function attachPivotsFromSnapshot(Product $product, array $snap, bool $isSensitiveEligible): void
    {
        $matchedSkinIds = [];
        $bestName = null;
        $bestScore = -1;

        foreach (self::SKIN_FIT_COLUMNS as $skinNameEn => $snapKey) {
            $score = (int) ($snap[$snapKey] ?? 0);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestName = $skinNameEn;
            }
            if ($score >= 60) {
                $stModel = SkinType::where('name_en', $skinNameEn)->first();
                if ($stModel && !in_array($stModel->id, $matchedSkinIds, true)) {
                    $matchedSkinIds[] = $stModel->id;
                    ProductSkinType::firstOrCreate([
                        'product_id'   => $product->id,
                        'skin_type_id' => $stModel->id,
                    ]);
                }
            }
        }

        if ($matchedSkinIds === [] && $bestName !== null) {
            $stModel = SkinType::where('name_en', $bestName)->first();
            if ($stModel) {
                ProductSkinType::firstOrCreate([
                    'product_id'   => $product->id,
                    'skin_type_id' => $stModel->id,
                ]);
            }
        }

        if ($isSensitiveEligible) {
            $sensitive = SkinType::where('name_en', 'Sensitive')->first();
            if ($sensitive) {
                ProductSkinType::firstOrCreate([
                    'product_id'   => $product->id,
                    'skin_type_id' => $sensitive->id,
                ]);
            }
        }

        $matchedConcernIds = [];
        foreach (self::CONCERN_SNAPSHOT_COLUMNS as $snapKey => $concernNameEn) {
            if ((int) ($snap[$snapKey] ?? 0) >= 50) {
                $concern = Concern::where('name_en', $concernNameEn)->where('status', 'active')->first()
                    ?? Concern::where('name_en', $concernNameEn)->first();
                if ($concern && !in_array($concern->id, $matchedConcernIds, true)) {
                    $matchedConcernIds[] = $concern->id;
                    ProductConcern::firstOrCreate([
                        'product_id' => $product->id,
                        'concern_id' => $concern->id,
                    ]);
                }
            }
        }

        foreach (self::GOAL_SNAPSHOT_COLUMNS as $snapKey => $goalNameEn) {
            if ((int) ($snap[$snapKey] ?? 0) >= 50) {
                $goal = RoutineGoal::where('name_en', $goalNameEn)->first();
                if ($goal) {
                    ProductGoal::firstOrCreate([
                        'product_id' => $product->id,
                        'goal_id'    => $goal->id,
                    ]);
                }
            }
        }
    }
}
