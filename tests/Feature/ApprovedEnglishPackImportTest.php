<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\RoutineStep;
use App\Models\ShippingPolicy;
use App\Models\SkinType;
use App\Models\SubCategory;
use App\Support\StaticCache;
use Database\Seeders\FaqSeeder;
use Database\Seeders\ImportApprovedEnglishPackSeeder;
use Database\Seeders\MenPresetRoutineSeeder;
use Database\Seeders\PresetRoutineSeeder;
use Database\Seeders\QuizQuestionSeeder;
use Database\Seeders\ShippingPolicySeeder;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class ApprovedEnglishPackImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        $migrations = glob(database_path('migrations/*.php'));
        sort($migrations);

        $skipMigrations = [
            '2026_07_26_154500_change_order_status_to_enum_in_orders_table.php',
            '2026_11_12_000001_fix_product_short_name_ar.php',
            '2026_11_18_115000_prefix_categories_and_brands_image_paths.php',
        ];

        foreach ($migrations as $file) {
            if (in_array(basename($file), $skipMigrations, true)) {
                continue;
            }

            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }

        StaticCache::flushAll();
    }

    private function seedBaselineCatalogAndContent(): array
    {
        $brand = Brand::create([
            'name_ar' => 'كود',
            'name_en' => 'KCODE LAB',
        ]);

        $category = Category::create([
            'name_ar' => 'العناية بالبشرة',
            'name_en' => 'Skincare',
            'description_ar' => 'منتجات العناية بالبشرة',
            'description_en' => 'Skincare essentials',
        ]);

        $subDefault = SubCategory::create([
            'name_ar' => 'سيروم وأمبول',
            'name_en' => 'Serums & Ampoules',
            'category_id' => $category->id,
        ]);

        SubCategory::create([
            'name_ar' => 'تونر',
            'name_en' => 'Toner Placeholder',
            'category_id' => $category->id,
        ]);

        foreach ([
            ['name_en' => 'Oily',        'name_ar' => 'دهنية',    'description_en' => 'Old oily desc', 'description_ar' => 'بشرة دهنية'],
            ['name_en' => 'Combination', 'name_ar' => 'مختلطة',   'description_en' => 'Old combo desc', 'description_ar' => 'بشرة مختلطة'],
            ['name_en' => 'Normal',      'name_ar' => 'عادية',    'description_en' => 'Old normal desc', 'description_ar' => 'بشرة عادية'],
            ['name_en' => 'Dry',         'name_ar' => 'جافة',     'description_en' => 'Old dry desc', 'description_ar' => 'بشرة جافة'],
        ] as $st) {
            SkinType::create($st);
        }

        foreach ([
            ['order' => 3,  'name_en' => 'Cleanser',    'name_ar' => 'الغسول'],
            ['order' => 5,  'name_en' => 'Toner',       'name_ar' => 'التونر'],
            ['order' => 9,  'name_en' => 'Serum',       'name_ar' => 'السيروم'],
            ['order' => 11, 'name_en' => 'Treatment',   'name_ar' => 'العلاج المركّز'],
            ['order' => 15, 'name_en' => 'Moisturizer', 'name_ar' => 'المرطب'],
            ['order' => 18, 'name_en' => 'Sunscreen',   'name_ar' => 'واقي الشمس'],
        ] as $step) {
            RoutineStep::create($step);
        }

        $skuMeta = [
            'KC0029' => [
                'name_en' => 'Bio Collagen Real Deep Mask Old',
                'name_ar' => 'ماسك الكولاجين الوردي الأصلي',
                'size'    => '34g (4EA)',
                'price'   => 9.900,
                'stock'   => 42,
            ],
            'KC0076' => [
                'name_en' => 'Relief Sun Aqua Fresh Old',
                'name_ar' => 'واقي شمس الأرز المنعش',
                'size'    => '50ml',
                'price'   => 7.250,
                'stock'   => 18,
            ],
            'KC0259' => [
                'name_en' => 'BHA Blackhead Power Liquid',
                'name_ar' => 'مقشر الرؤوس السوداء BHA',
                'size'    => '100ml',
                'price'   => 8.500,
                'stock'   => 31,
            ],
            'KC0228' => [
                'name_en' => 'Product 228',
                'name_ar' => 'منتج ٢٢٨',
                'size'    => '50ml',
                'price'   => 6.500,
                'stock'   => 12,
            ],
            'KC0169' => [
                'name_en' => 'Product 169',
                'name_ar' => 'منتج ١٦٩',
                'size'    => '30ml',
                'price'   => 11.000,
                'stock'   => 15,
            ],
            'KC0006' => [
                'name_en' => 'Product 006',
                'name_ar' => 'منتج ٠٠٦',
                'size'    => '40ml',
                'price'   => 5.750,
                'stock'   => 20,
            ],
        ];

        $women = json_decode(file_get_contents(database_path('seeders/data/preset_routines_data.json')), true) ?: [];
        foreach ($women as $r) {
            foreach ($r['items'] ?? [] as $item) {
                if (!empty($item['sku']) && !isset($skuMeta[$item['sku']])) {
                    $skuMeta[$item['sku']] = [
                        'name_en' => $item['source_name'] ?? $item['sku'],
                        'name_ar' => $item['name_ar'] ?? $item['sku'],
                        'size'    => '50ml',
                        'price'   => 6.000,
                        'stock'   => 10,
                    ];
                }
            }
            foreach ($r['complementary_products_json'] ?? [] as $comp) {
                if (!empty($comp['sku']) && !isset($skuMeta[$comp['sku']])) {
                    $skuMeta[$comp['sku']] = [
                        'name_en' => $comp['name'] ?? $comp['sku'],
                        'name_ar' => $comp['name_ar'] ?? $comp['sku'],
                        'size'    => '50ml',
                        'price'   => 6.000,
                        'stock'   => 10,
                    ];
                }
            }
        }

        $men = json_decode(file_get_contents(database_path('seeders/data/men_routines_data.json')), true) ?: [];
        foreach ($men as $r) {
            foreach ($r['items'] ?? [] as $item) {
                if (!empty($item['sku']) && !isset($skuMeta[$item['sku']])) {
                    $skuMeta[$item['sku']] = [
                        'name_en' => $item['source_name'] ?? $item['sku'],
                        'name_ar' => $item['name_ar'] ?? $item['sku'],
                        'size'    => '50ml',
                        'price'   => 6.000,
                        'stock'   => 10,
                    ];
                }
            }
            foreach ($r['complementary_products_json'] ?? [] as $comp) {
                if (!empty($comp['sku']) && !isset($skuMeta[$comp['sku']])) {
                    $skuMeta[$comp['sku']] = [
                        'name_en' => $comp['name'] ?? $comp['sku'],
                        'name_ar' => $comp['name_ar'] ?? $comp['sku'],
                        'size'    => '50ml',
                        'price'   => 6.000,
                        'stock'   => 10,
                    ];
                }
            }
        }

        foreach ($skuMeta as $sku => $meta) {
            Product::create([
                'sku' => $sku,
                'name_en' => $meta['name_en'],
                'name_ar' => $meta['name_ar'],
                'short_name_en' => $meta['name_en'],
                'short_name_ar' => $meta['name_ar'],
                'description_en' => 'Legacy placeholder ' . $sku,
                'description_ar' => 'وصف عربي محفوظ ' . $sku,
                'brief_insight_ar' => 'ملخص عربي محفوظ ' . $sku,
                'country_of_origin_ar' => 'كوريا الجنوبية',
                'country_of_origin_en' => 'South Korea',
                'ingredients_en' => 'Water, Glycerin',
                'ingredients_ar' => 'Water, Glycerin',
                'how_to_use_en' => 'Apply gently.',
                'how_to_use_ar' => 'يوضع بلطف.',
                'category_id' => $category->id,
                'sub_category_id' => $subDefault->id,
                'brand_id' => $brand->id,
                'price' => $meta['price'],
                'stock' => $meta['stock'],
                'size' => $meta['size'],
                'status' => 'active',
                'usage_instructions_json' => [
                    'tiles' => [
                        ['label_ar' => 'التوقيت', 'text_ar' => 'مساءً', 'note_ar' => ''],
                        ['label_ar' => 'الكمية', 'text_ar' => 'قطرتان', 'note_ar' => ''],
                        ['label_ar' => 'التطبيق', 'text_ar' => 'توزيع لطيف', 'note_ar' => ''],
                        ['label_ar' => 'التدرج', 'text_ar' => 'مرتين أسبوعيًا', 'note_ar' => ''],
                    ],
                ],
                'product_faqs_json' => [
                    ['question_ar' => 'س١', 'answer_ar' => 'ج١'],
                    ['question_ar' => 'س٢', 'answer_ar' => 'ج٢'],
                    ['question_ar' => 'س٣', 'answer_ar' => 'ج٣'],
                    ['question_ar' => 'س٤', 'answer_ar' => 'ج٤'],
                ],
                'routine_steps_json' => [
                    ['step' => 1, 'title' => 'تنظيف', 'subtitle' => 'الخطوة الأولى'],
                    ['step' => 2, 'title' => 'علاج', 'subtitle' => 'الخطوة الثانية'],
                ],
            ]);
        }

        $this->seed(QuizQuestionSeeder::class);
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(PresetRoutineSeeder::class);
        $this->seed(MenPresetRoutineSeeder::class);

        return $skuMeta;
    }

    public function test_approved_english_pack_imports_cleanly_is_idempotent_and_serves_localized_endpoints(): void
    {
        $skuMeta = $this->seedBaselineCatalogAndContent();

        $beforeProductCount = Product::count();
        $beforeRoutineCount = PresetRoutine::count();
        $beforeKc0029 = Product::where('sku', 'KC0029')->firstOrFail();

        // Run twice to confirm full idempotency and preservation of IDs, stock, price, and Arabic data.
        $this->seed(ImportApprovedEnglishPackSeeder::class);
        $this->seed(ImportApprovedEnglishPackSeeder::class);

        $this->assertSame($beforeProductCount, Product::count());
        $this->assertSame($beforeRoutineCount, PresetRoutine::count());

        $kc0029 = Product::where('sku', 'KC0029')->firstOrFail();
        $this->assertSame($beforeKc0029->id, $kc0029->id);
        $this->assertSame($skuMeta['KC0029']['name_ar'], $kc0029->name_ar);
        $this->assertSame(9.9, (float) $kc0029->price);
        $this->assertSame(42, (int) $kc0029->stock);
        $this->assertSame('34g (4EA)', $kc0029->size);

        $enPack = json_decode(file_get_contents(database_path('seeders/data/en_pack/01_EN.json')), true);

        // 1. KC0029 & KC0076 display name + EN-only size override (leaving AR size intact)
        $kc0029EnRes = $this->getJson("/api/products/{$kc0029->id}?lang=en")->assertOk();
        $this->assertSame('PDRN Pink Collagen Gel Mask', $kc0029EnRes->json('data.name'));
        $this->assertSame('4 masks', $kc0029EnRes->json('data.size'));

        $kc0029ArRes = $this->getJson("/api/products/{$kc0029->id}?lang=ar")->assertOk();
        $this->assertSame('وصف عربي محفوظ KC0029', $kc0029ArRes->json('data.description'));
        $this->assertSame('34g (4EA)', $kc0029ArRes->json('data.size'));

        $listRes = $this->getJson('/api/products?lang=en&per_page=100')->assertOk();
        $listKc0029 = collect($listRes->json('data.items') ?? $listRes->json('data'))
            ->firstWhere('sku', 'KC0029');
        $this->assertNotNull($listKc0029);
        $this->assertSame('PDRN Pink Collagen Gel Mask', $listKc0029['name']);
        $this->assertSame('4 masks', $listKc0029['size']);

        $kc0076 = Product::where('sku', 'KC0076')->firstOrFail();
        $kc0076EnRes = $this->getJson("/api/products/{$kc0076->id}?lang=en")->assertOk();
        $this->assertSame('Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++', $kc0076EnRes->json('data.name'));
        $this->assertSame('50 mL', $kc0076EnRes->json('data.size'));

        $kc0076ArRes = $this->getJson("/api/products/{$kc0076->id}?lang=ar")->assertOk();
        $this->assertSame('50ml', $kc0076ArRes->json('data.size'));

        // 2. KC0259: moon timing icon override + extra_specs_en.exfoliant + zero banned phrases
        $kc0259 = Product::where('sku', 'KC0259')->firstOrFail();
        $kc0259EnRes = $this->getJson("/api/products/{$kc0259->id}?lang=en")->assertOk();
        $kc0259Data = $kc0259EnRes->json('data');
        $this->assertSame('2% salicylic acid (BHA)', $kc0259Data['specifications']['exfoliant'] ?? null);
        $this->assertSame('moon', $kc0259Data['usage_instructions']['timing_icon'] ?? null);
        $this->assertSame('moon', $kc0259Data['usage_instructions']['tiles'][0]['icon'] ?? null);

        $rawKc0259 = strtolower(json_encode($kc0259Data));
        $this->assertStringNotContainsString('not established in reviewed images', $rawKc0259);
        $this->assertStringNotContainsString('crafted for step', $rawKc0259);
        $this->assertStringNotContainsString('this description will be updated', $rawKc0259);

        // 3. KC0228: alias FAQ #4 -> sensitive_guidance_en
        $kc0228 = Product::where('sku', 'KC0228')->firstOrFail();
        $kc0228EnRes = $this->getJson("/api/products/{$kc0228->id}?lang=en")->assertOk();
        $this->assertSame(
            $enPack['strings']['product.KC0228.sensitive_guidance_en'],
            $kc0228EnRes->json('data.product_faqs.3.answer')
        );

        // 4. KC0169: before_usage surfaced in EN usage_instructions
        $kc0169 = Product::where('sku', 'KC0169')->firstOrFail();
        $kc0169EnRes = $this->getJson("/api/products/{$kc0169->id}?lang=en")->assertOk();
        $beforeUsageKey = $enPack['bindings']['KC0169']['before_usage'];
        $this->assertSame(
            $enPack['strings'][$beforeUsageKey],
            $kc0169EnRes->json('data.usage_instructions.before_usage')
        );

        // 5. KC0006: fallback to short_description_en
        $kc0006 = Product::where('sku', 'KC0006')->firstOrFail();
        $this->assertSame($enPack['strings']['product.KC0006.short_description_en'], $kc0006->description_en);

        // 6. Routine 235 (women daily): KC0080 removed from am_steps, kept evening-only in pm_standard_steps & items
        $womenDaily = PresetRoutine::where('is_for_men', false)->where('slug', 'daily')->firstOrFail();
        $womenEnRes = $this->getJson("/api/preset-routines/{$womenDaily->id}?lang=en")->assertOk();
        $womenData = $womenEnRes->json('data');

        $amSkus = collect($womenData['usage_guide']['am_steps'] ?? [])->pluck('sku')->all();
        $pmSkus = collect($womenData['usage_guide']['pm_standard_steps'] ?? [])->pluck('sku')->all();
        $rtPack = json_decode(file_get_contents(database_path('seeders/data/en_pack/02_Routines_APPROVED.json')), true);
        $this->assertNotContains('KC0080', $amSkus);
        $this->assertContains('KC0080', $pmSkus);
        $this->assertSame($rtPack['by_english_key']['routine.235.timing.am'], $womenData['timing']['am'] ?? null);

        $kc0080ItemEn = collect($womenData['items'] ?? [])
            ->first(fn ($item) => ($item['product']['sku'] ?? $item['sku'] ?? null) === 'KC0080');
        $this->assertNotNull($kc0080ItemEn);
        $this->assertSame('Evening only', $kc0080ItemEn['use_time'] ?? null);
        $this->assertFalse((bool) ($kc0080ItemEn['morning'] ?? true));
        $this->assertTrue((bool) ($kc0080ItemEn['night'] ?? false));

        $womenArRes = $this->getJson("/api/preset-routines/{$womenDaily->id}?lang=ar")->assertOk();
        $kc0080ItemAr = collect($womenArRes->json('data.items') ?? [])
            ->first(fn ($item) => ($item['product']['sku'] ?? $item['sku'] ?? null) === 'KC0080');
        $this->assertSame('مساءً فقط', $kc0080ItemAr['use_time'] ?? null);

        // 7. Men routine 223 (men daily): stays isolated from women daily and receives EN pack copy
        $menDaily = PresetRoutine::where('is_for_men', true)->where('slug', 'daily')->firstOrFail();
        $this->assertNotSame($womenDaily->id, $menDaily->id);
        $menEnRes = $this->getJson("/api/men-preset-routines/{$menDaily->id}?lang=en")->assertOk();
        $rtPack = json_decode(file_get_contents(database_path('seeders/data/en_pack/02_Routines_APPROVED.json')), true);
        $this->assertSame(
            $rtPack['by_english_key']['routine.223.title'],
            $menEnRes->json('data.title')
        );

        // 8. SubCategory EN storefront label updated, while SkinType lookup key stays intact ('Oily') with updated description_en
        $tonerSub = SubCategory::where('name_ar', 'تونر')->firstOrFail();
        $this->assertSame($enPack['strings']['catalog.sub_category_id.9.name'], $tonerSub->name_en);

        $oilySkin = SkinType::where('name_en', 'Oily')->first();
        $this->assertNotNull($oilySkin);
        $this->assertSame($enPack['strings']['quiz.skin_type.option.21.description'], $oilySkin->description_en);

        // 9. Quiz order (q1 -> q4 -> skin_type -> sensitivity) + FAQ #6 & Shipping Policy 24-48h timeline
        $quizRes = $this->getJson('/api/quiz/questions?lang=en')->assertOk();
        $keysInOrder = collect($quizRes->json('data'))->pluck('key')->values()->all();
        $this->assertSame(['q1', 'q4', 'skin_type', 'sensitivity'], $keysInOrder);

        $faqsEn = $this->getJson('/api/faqs?lang=en')->assertOk()->json('data');
        $faq6En = collect($faqsEn)->firstWhere('sort_order', 6);
        $this->assertStringContainsString('24–48 hours', $faq6En['answer'] ?? '');

        $faqsAr = $this->getJson('/api/faqs?lang=ar')->assertOk()->json('data');
        $faq6Ar = collect($faqsAr)->firstWhere('sort_order', 6);
        $this->assertStringContainsString('24 إلى 48 ساعة', $faq6Ar['answer'] ?? '');

        $shipEn = $this->getJson('/api/policies/shipping?lang=en')->assertOk()->json('data');
        $this->assertStringContainsString('24–48 hours', $shipEn['content']['cards'][0]['subtitle'] ?? '');

        $shipAr = $this->getJson('/api/policies/shipping?lang=ar')->assertOk()->json('data');
        $this->assertStringContainsString('24 إلى 48 ساعة', $shipAr['content']['cards'][0]['subtitle'] ?? '');
    }

    public function test_banned_phrase_gate_rejects_automated_fallback_strings(): void
    {
        $seeder = new ImportApprovedEnglishPackSeeder();
        $method = new ReflectionMethod(ImportApprovedEnglishPackSeeder::class, 'assertNoBannedPhrases');
        $method->setAccessible(true);

        foreach ([
            'not established in reviewed images',
            'Crafted for step 3',
            'This description will be updated soon',
        ] as $badValue) {
            try {
                $method->invoke($seeder, ['sample.key' => $badValue]);
                $this->fail("Expected RuntimeException for banned phrase: {$badValue}");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('contains banned phrase', $e->getMessage());
            }
        }
    }
}
