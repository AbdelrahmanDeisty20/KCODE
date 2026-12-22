<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Support\StaticCache;
use Illuminate\Database\Seeder;

class IngredientSeeder extends Seeder
{
    /**
     * Seed the 14 canonical KCODE active ingredients synced with catalog filter queries.
     */
    public function run(): void
    {
        $items = [
            [
                'slug'           => 'centella-asiatica',
                'name_ar'        => 'سنتيلا أسياتيكا (سيكا)',
                'name_en'        => 'Centella Asiatica (Cica)',
                'query'          => 'Centella',
                'description_ar' => 'يهدّئ الاحمرار ويدعم راحة البشرة الحسّاسة.',
                'description_en' => 'Calms visible redness and supports comfort for sensitive skin.',
                'sort_order'     => 1,
            ],
            [
                'slug'           => 'niacinamide',
                'name_ar'        => 'نياسيناميد (فيتامين B3)',
                'name_en'        => 'Niacinamide',
                'query'          => 'Niacinamide',
                'description_ar' => 'يساعد على توازن الدهون وتحسين مظهر البقع والمسام.',
                'description_en' => 'Helps balance oil, refine pores, and brighten post-blemish marks.',
                'sort_order'     => 2,
            ],
            [
                'slug'           => 'hyaluronic-acid',
                'name_ar'        => 'حمض الهيالورونيك',
                'name_en'        => 'Hyaluronic Acid',
                'query'          => 'Hyaluronic',
                'description_ar' => 'يرطّب طبقات البشرة السطحية ويخفّف الجفاف.',
                'description_en' => 'Draws hydration to skin layers and eases dryness.',
                'sort_order'     => 3,
            ],
            [
                'slug'           => 'panthenol',
                'name_ar'        => 'بانثينول (فيتامين B5)',
                'name_en'        => 'Panthenol (Vitamin B5)',
                'query'          => 'Panthenol',
                'description_ar' => 'يرطّب البشرة ويهدّئ التهيّج ويدعم حاجزها.',
                'description_en' => 'Soothes dryness and helps strengthen skin barrier comfort.',
                'sort_order'     => 4,
            ],
            [
                'slug'           => 'peptides-pdrn',
                'name_ar'        => 'الببتيدات وPDRN',
                'name_en'        => 'Peptides & PDRN',
                'query'          => 'PDRN',
                'description_ar' => 'يدعم مرونة البشرة ونعومتها ومظهر الخطوط الدقيقة.',
                'description_en' => 'Supports elasticity, smoothness, and fine-line care.',
                'sort_order'     => 5,
            ],
            [
                'slug'           => 'ceramides',
                'name_ar'        => 'السيراميد',
                'name_en'        => 'Ceramides',
                'query'          => 'Ceramide',
                'description_ar' => 'يقوّي حاجز البشرة ويحدّ من فقدان الرطوبة.',
                'description_en' => 'Reinforces the moisture barrier and reduces water loss.',
                'sort_order'     => 6,
            ],
            [
                'slug'           => 'salicylic-acid',
                'name_ar'        => 'حمض الساليسيليك (BHA)',
                'name_en'        => 'Salicylic Acid (BHA)',
                'query'          => 'BHA',
                'description_ar' => 'ينقّي المسام بلطف ويقلّل الرؤوس السوداء واللمعان.',
                'description_en' => 'Gently clears congested pores and reduces blackheads.',
                'sort_order'     => 7,
            ],
            [
                'slug'           => 'azelaic-acid',
                'name_ar'        => 'حمض الأزيليك',
                'name_en'        => 'Azelaic Acid',
                'query'          => 'Azelaic',
                'description_ar' => 'يساعد على تهدئة احمرار الحبوب وتوحيد مظهر اللون.',
                'description_en' => 'Calms blemish redness and helps even out skin tone.',
                'sort_order'     => 8,
            ],
            [
                'slug'           => 'retinoids',
                'name_ar'        => 'الريتينول والريتينال',
                'name_en'        => 'Retinol & Retinal',
                'query'          => 'Retin',
                'description_ar' => 'يجدّد ملمس البشرة ويستهدف الخطوط الدقيقة والتصبغات ليلاً.',
                'description_en' => 'Evening care for fine lines, texture renewal, and uneven tone.',
                'sort_order'     => 9,
            ],
            [
                'slug'           => 'vitamin-c',
                'name_ar'        => 'فيتامين C ومشتقّاته',
                'name_en'        => 'Vitamin C',
                'query'          => 'Vitamin C',
                'description_ar' => 'يعزّز الإشراقة ويساعد على تفتيح مظهر البهتان والبقع.',
                'description_en' => 'Boosts radiance and helps brighten dull skin and dark spots.',
                'sort_order'     => 10,
            ],
            [
                'slug'           => 'tranexamic-acid',
                'name_ar'        => 'حمض الترانيكساميك (TXA)',
                'name_en'        => 'Tranexamic Acid (TXA)',
                'query'          => 'TXA',
                'description_ar' => 'يستهدف البقع العنيدة وآثار الحبوب الداكنة.',
                'description_en' => 'Targets stubborn dark spots and post-acne discoloration.',
                'sort_order'     => 11,
            ],
            [
                'slug'           => 'snail-mucin',
                'name_ar'        => 'إفرازات الحلزون المصفّاة',
                'name_en'        => 'Snail Mucin',
                'query'          => 'Snail',
                'description_ar' => 'يرطّب البشرة بعمق ويمنحها نعومة ومرونة مريحة.',
                'description_en' => 'Delivers cushioning hydration for smoother, supple skin.',
                'sort_order'     => 12,
            ],
            [
                'slug'           => 'heartleaf',
                'name_ar'        => 'مستخلص الهارتليف',
                'name_en'        => 'Heartleaf',
                'query'          => 'Heartleaf',
                'description_ar' => 'يوازن البشرة الدهنية والمختلطة ويخفّف التهيّج.',
                'description_en' => 'Helps calm reactive skin while balancing excess sebum.',
                'sort_order'     => 13,
            ],
            [
                'slug'           => 'collagen',
                'name_ar'        => 'الكولاجين',
                'name_en'        => 'Collagen',
                'query'          => 'Collagen',
                'description_ar' => 'يدعم ترطيب السطح ويمنح البشرة مظهرًا أكثر امتلاءً.',
                'description_en' => 'Supports surface hydration and a plumper skin feel.',
                'sort_order'     => 14,
            ],
        ];

        foreach ($items as $item) {
            Ingredient::updateOrCreate(
                ['slug' => $item['slug']],
                $item + ['is_active' => true]
            );
        }

        StaticCache::forget('ingredients');
        $this->command?->info('Seeded 14 canonical KCODE active ingredients cleanly.');
    }
}
