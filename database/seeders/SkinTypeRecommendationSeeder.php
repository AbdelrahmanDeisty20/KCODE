<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\SkinType;
use App\Support\StaticCache;
use Illuminate\Database\Seeder;

class SkinTypeRecommendationSeeder extends Seeder
{
    /**
     * Seed curated homepage skin-type recommendation SKUs (matches KCODE Homepage V24 config)
     * so both Dashboard (SkinTypeResource & Settings) and API serve live products dynamically.
     */
    public function run(): void
    {
        $defaultSkus = ['KC0123', 'KC0222', 'KC0138', 'KC0086'];
        $defaultSensitiveSkus = ['KC0123', 'KC0222', 'KC0138', 'KC0086'];

        $skuMap = [
            'Oily' => [
                'normal'    => ['KC0164', 'KC0088', 'KC0012', 'KC0047'],
                'sensitive' => ['KC0088', 'KC0123', 'KC0012', 'KC0172'],
            ],
            'Combination' => [
                'normal'    => ['KC0123', 'KC0138', 'KC0172', 'KC0186'],
                'sensitive' => ['KC0123', 'KC0138', 'KC0172', 'KC0186'],
            ],
            'Normal' => [
                'normal'    => ['KC0137', 'KC0223', 'KC0222', 'KC0101'],
                'sensitive' => ['KC0137', 'KC0223', 'KC0222', 'KC0101'],
            ],
            'Dry' => [
                'normal'    => ['KC0168', 'KC0143', 'KC0101', 'KC0225'],
                'sensitive' => ['KC0168', 'KC0143', 'KC0101', 'KC0225'],
            ],
        ];

        foreach ($skuMap as $nameEn => $lists) {
            $skinType = SkinType::where('name_en', $nameEn)->first();
            if (!$skinType) {
                continue;
            }

            $skinType->recommended_skus_json = $lists['normal'];
            $skinType->sensitive_recommended_skus_json = $lists['sensitive'];
            $skinType->save();
        }

        foreach ([
            [
                'key_en'   => 'homepage_default_skin_skus',
                'key_ar'   => 'منتجات ترشيح البشرة الافتراضية في الرئيسية',
                'value_ar' => implode(',', $defaultSkus),
                'value_en' => implode(',', $defaultSkus),
            ],
            [
                'key_en'   => 'homepage_default_sensitive_skin_skus',
                'key_ar'   => 'منتجات ترشيح البشرة الحساسة الافتراضية في الرئيسية',
                'value_ar' => implode(',', $defaultSensitiveSkus),
                'value_en' => implode(',', $defaultSensitiveSkus),
            ],
        ] as $row) {
            Setting::updateOrCreate(['key_en' => $row['key_en']], $row);
        }

        StaticCache::forget('skin_types', 'settings');
        $this->command?->info('Seeded homepage skin-type product recommendations cleanly.');
    }
}
