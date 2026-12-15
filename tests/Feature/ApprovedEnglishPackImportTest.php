<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ChatbotSuggestion;
use App\Models\Concern;
use App\Models\Faq;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\RoutineStep;
use App\Models\ShippingPolicy;
use App\Models\SkinType;
use App\Models\SubCategory;
use App\Support\StaticCache;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ChatbotSuggestionSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\ImportApprovedEnglishPackSeeder;
use Database\Seeders\MenPresetRoutineSeeder;
use Database\Seeders\PresetRoutineSeeder;
use Database\Seeders\QuizQuestionSeeder;
use Database\Seeders\ShippingPolicySeeder;
use Illuminate\Support\Facades\DB;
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
        $brandMedicube = Brand::create([
            'name_ar' => 'ميديكيوب',
            'name_en' => 'Medicube',
        ]);
        $brandBoj = Brand::create([
            'name_ar' => 'بيوتي أوف جوسون',
            'name_en' => 'Beauty of Joseon',
        ]);

        $this->seed(CategorySeeder::class);
        $category = Category::where('name_en', 'Serum')->firstOrFail();

        $subDefault = SubCategory::create([
            'name_ar' => 'سيروم وأمبول',
            'name_en' => 'Serums & Ampoules',
            'category_id' => $category->id,
        ]);

        foreach ([
            ['id' => 8,  'name_ar' => 'أقراص تونر جل',                'name_en' => 'Toner Pad'],
            ['id' => 9,  'name_ar' => 'تونر خفيف للعناية بالمسام',     'name_en' => 'Pore Toner'],
            ['id' => 29, 'name_ar' => 'إسنس مرطّب بالمكوّنات المخمّرة', 'name_en' => 'Fermented Essence'],
            ['id' => 33, 'name_ar' => 'فيها 18 لصقة بقطر 10 مم',       'name_en' => 'Hydrocolloid Patch'],
            ['id' => 46, 'name_ar' => 'بالهارتليف',                    'name_en' => 'Micellar Water'],
        ] as $sub) {
            DB::table('sub_categories')->insert([
                'id' => $sub['id'],
                'name_ar' => $sub['name_ar'],
                'name_en' => $sub['name_en'],
                'category_id' => $category->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            1 => ['الحبوب والبثور',           'Acne & Blemishes'],
            2 => ['المسام والرؤوس السوداء',    'Pores & Blackheads'],
            3 => ['التصبغات وآثار الحبوب',    'Pigmentation & Dark Spots'],
            4 => ['الحساسية والاحمرار',        'Redness & Irritation'],
            5 => ['ضعف حاجز البشرة',           'Skin Barrier'],
            6 => ['الجفاف والترطيب',          'Dryness & Hydration'],
            7 => ['البهتان والإشراقة',         'Dullness & Lack of Glow'],
            8 => ['الخطوط الدقيقة والتجاعيد',  'Wrinkles & Fine Lines'],
            9 => ['العناية بمحيط العين',       'Eye Contour Concerns'],
        ] as $cid => [$ar, $en]) {
            Concern::create([
                'id' => $cid,
                'name_ar' => $ar,
                'name_en' => $en,
                'status' => 'active',
                'is_chosen' => true,
            ]);
        }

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
            $productBrand = match ($sku) {
                'KC0029' => $brandMedicube,
                'KC0076' => $brandBoj,
                default  => $brand,
            };

            $legacySeoTitle = match ($sku) {
                'KC0029' => 'Medicube PDRN Pink Collagen Gel Mask (4EA) | KCODE',
                'KC0076' => 'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + Panthenol SPF50+ PA++++ | KCODE',
                default  => 'Legacy SEO ' . $sku,
            };

            $legacyImageAlt = match ($sku) {
                'KC0029' => 'Medicube PDRN Pink Collagen Gel Mask (4EA), 34g (4EA)',
                'KC0076' => 'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + Panthenol SPF50+ PA++++, 50ml',
                default  => 'Legacy Alt ' . $sku,
            };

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
                'en_product_title_seo' => $legacySeoTitle,
                'seo_meta_title_en' => $legacySeoTitle,
                'og_title_en' => $legacySeoTitle,
                'image_alt_en' => $legacyImageAlt,
                'ingredients_en' => 'Water, Glycerin',
                'ingredients_ar' => 'Water, Glycerin',
                'how_to_use_en' => 'Apply gently.',
                'how_to_use_ar' => 'يوضع بلطف.',
                'category_id' => $category->id,
                'sub_category_id' => $subDefault->id,
                'brand_id' => $productBrand->id,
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
        Faq::where('sort_order', 2)->update([
            'question_en' => 'What makes KCODE product selection unique?',
            'answer_en' => 'Old FAQ 2 copy',
        ]);
        $this->seed(ChatbotSuggestionSeeder::class);
        ChatbotSuggestion::where('sort_order', 1)->update([
            'question_en' => 'What is the best routine for dry skin in winter?',
        ]);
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

        // 1. KC0029 & KC0076 display name + EN-only size + updated SEO / image_alt overrides
        $kc0029EnRes = $this->getJson("/api/products/{$kc0029->id}?lang=en")->assertOk();
        $this->assertSame('PDRN Pink Collagen Gel Mask', $kc0029EnRes->json('data.name'));
        $this->assertSame('4 masks', $kc0029EnRes->json('data.size'));
        $this->assertSame('Medicube PDRN Pink Collagen Gel Mask | KCODE', $kc0029EnRes->json('data.seo.product_title_seo'));
        $this->assertSame('Medicube PDRN Pink Collagen Gel Mask | KCODE', $kc0029EnRes->json('data.seo.seo_meta_title_en'));
        $this->assertSame('Medicube PDRN Pink Collagen Gel Mask | KCODE', $kc0029EnRes->json('data.seo.og_title_en'));
        $this->assertSame('Medicube PDRN Pink Collagen Gel Mask, 4 masks', $kc0029EnRes->json('data.seo.image_alt'));
        $this->assertStringNotContainsString('(4EA)', json_encode($kc0029EnRes->json('data.seo')));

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
        $this->assertSame(
            'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++ | KCODE',
            $kc0076EnRes->json('data.seo.product_title_seo')
        );
        $this->assertSame(
            'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++ | KCODE',
            $kc0076EnRes->json('data.seo.seo_meta_title_en')
        );
        $this->assertSame(
            'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++ | KCODE',
            $kc0076EnRes->json('data.seo.og_title_en')
        );
        $this->assertSame(
            'Beauty of Joseon Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++, 50 mL',
            $kc0076EnRes->json('data.seo.image_alt')
        );
        $seo76Title = implode(' ', [
            $kc0076EnRes->json('data.seo.product_title_seo'),
            $kc0076EnRes->json('data.seo.seo_meta_title_en'),
            $kc0076EnRes->json('data.seo.og_title_en'),
            $kc0076EnRes->json('data.seo.image_alt'),
        ]);
        $this->assertStringNotContainsString('Panthenol', $seo76Title);
        $this->assertStringNotContainsString('50ml', $seo76Title);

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

        // 7b. Mask variant on routines 230..235 has clean EN application and 2–3 times weekly frequency (never null / Daily.)
        foreach (['oily-hydration', 'pigmentation', 'barrier', 'dry-hydration', 'lines', 'daily'] as $slug) {
            $routine = PresetRoutine::where('is_for_men', false)->where('slug', $slug)->firstOrFail();
            $detail = $this->withHeaders(['Accept-Language' => 'en'])
                ->getJson("/api/preset-routines/{$routine->id}")
                ->assertOk()
                ->json('data');

            $maskVariant = collect($detail['usage_guide']['pm_variants'] ?? [])->firstWhere('id', 'mask');
            $this->assertNotNull($maskVariant, "Missing mask variant on {$slug}");
            $maskSteps = $maskVariant['steps'] ?? [];
            $this->assertNotEmpty($maskSteps);

            foreach ($maskSteps as $idx => $mStep) {
                $this->assertNotEmpty($mStep['role'] ?? null, "{$slug} mask step {$idx} role empty");
                $this->assertNotEmpty($mStep['application'] ?? null, "{$slug} mask step {$idx} application null/empty");
                $this->assertNotEmpty($mStep['frequency'] ?? null, "{$slug} mask step {$idx} frequency empty");
            }

            $overnightStep = end($maskSteps);
            $this->assertSame('Overnight Mask', $overnightStep['role']);
            $this->assertNotSame('Daily.', $overnightStep['frequency']);
            $this->assertStringContainsString('2–3 times weekly', $overnightStep['frequency']);
        }

        // 8. Categories, Concerns, SubCategory AR/EN pairs, and SkinType lookup integrity
        $categoriesEn = collect($this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/categories?per_page=50')->assertOk()->json('data'))
            ->pluck('name')
            ->all();
        foreach ([
            'Cleansers', 'Toners', 'Essences', 'Serums & ampoules', 'Moisturizers',
            'Sunscreens', 'Eye care', 'Exfoliants', 'Masks', 'Body care',
        ] as $expectedCat) {
            $this->assertContains($expectedCat, $categoriesEn);
        }

        $concernsEn = collect($this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/concerns')->assertOk()->json('data'))
            ->keyBy('id');
        for ($cid = 1; $cid <= 9; $cid++) {
            $this->assertSame(
                $enPack['strings']["shop.taxonomy.concern_id.{$cid}.name"],
                $concernsEn[$cid]['name'] ?? null
            );
        }

        foreach ([
            8  => ['ar' => 'وسادات تونر',                 'en' => 'Toner pads'],
            9  => ['ar' => 'تونر',                        'en' => 'Toner'],
            29 => ['ar' => 'إسنس',                        'en' => 'Essence'],
            33 => ['ar' => 'لصقات هيدروكولويد للحبوب',    'en' => 'Hydrocolloid pimple patches'],
            46 => ['ar' => 'ماء تنظيف ميسيلار',           'en' => 'Micellar cleansing water'],
        ] as $subId => $expectedSub) {
            $row = SubCategory::findOrFail($subId);
            $this->assertSame($expectedSub['ar'], $row->name_ar);
            $this->assertSame($expectedSub['en'], $row->name_en);
        }

        $oilySkin = SkinType::where('name_en', 'Oily')->first();
        $this->assertNotNull($oilySkin);
        $this->assertSame($enPack['strings']['quiz.skin_type.option.21.description'], $oilySkin->description_en);

        // 9. Quiz order + FAQs 1..6 + Chatbot suggestions + Shipping Policy
        $quizRes = $this->getJson('/api/quiz/questions?lang=en')->assertOk();
        $keysInOrder = collect($quizRes->json('data'))->pluck('key')->values()->all();
        $this->assertSame(['q1', 'q4', 'skin_type', 'sensitivity'], $keysInOrder);

        $faqsEn = collect($this->getJson('/api/faqs?lang=en')->assertOk()->json('data'))->keyBy('sort_order');
        $expectedFaqQs = [
            1 => 'home.source.155', 2 => 'home.source.156', 3 => 'home.source.157',
            4 => 'home.source.158', 5 => 'home.source.159', 6 => 'home.source.160',
        ];
        foreach ($expectedFaqQs as $ord => $qKey) {
            $this->assertSame($enPack['strings'][$qKey], $faqsEn[$ord]['question'] ?? null);
            $this->assertSame($enPack['strings']["home.faq.{$ord}.answer"], $faqsEn[$ord]['answer'] ?? null);
        }

        $faqsAr = $this->getJson('/api/faqs?lang=ar')->assertOk()->json('data');
        $faq6Ar = collect($faqsAr)->firstWhere('sort_order', 6);
        $this->assertStringContainsString('24 إلى 48 ساعة', $faq6Ar['answer'] ?? '');

        $chatSuggestionsEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/chatbot/suggestions')
            ->assertOk()
            ->json('data');
        $this->assertSame([
            $enPack['strings']['chatbot.suggestion_winter_dry_skin'],
            $enPack['strings']['chatbot.suggestion_pigmentation_serum'],
            $enPack['strings']['chatbot.suggestion_sunscreen_application'],
            $enPack['strings']['chatbot.suggestion_acne_excess_oil'],
            $enPack['strings']['chatbot.suggestion_bedtime_order'],
        ], $chatSuggestionsEn);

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
