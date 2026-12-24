<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Country;
use App\Models\City;
use App\Models\CouponPolicy;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\PointsProgramPolicy;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\ProductConcern;
use App\Models\Review;
use App\Models\Setting;
use App\Models\SkinType;
use App\Models\State;
use App\Models\SubCategory;
use App\Models\User;
use App\Support\StaticCache;
use Database\Seeders\CustomerTestimonialsSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\FixDec07DatabaseStateSeeder;
use Database\Seeders\IngredientSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PrivacyPolicySeeder;
use Database\Seeders\ReturnPolicySeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\ShippingPolicySeeder;
use Database\Seeders\SkinTypeRecommendationSeeder;
use Database\Seeders\Support\PresetRoutineEnglishBuilder;
use Database\Seeders\SyncOmanCorePagesAndPoliciesSeeder;
use Database\Seeders\TermsOfUseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LiveAuditBackendFixesTest extends TestCase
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

    public function test_offers_endpoint_returns_200_with_empty_list_when_no_active_offers(): void
    {
        $res = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/offers');

        $res->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data', []);
    }

    public function test_assurances_and_product_trust_badges_reflect_oman_rules_in_ar_and_en(): void
    {
        $this->seed(SettingSeeder::class);

        $country = Country::create(['name_ar' => 'سلطنة عُمان', 'name_en' => 'Sultanate of Oman', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name_ar' => 'مسقط', 'name_en' => 'Muscat', 'is_active' => true]);
        City::create(['country_id' => $country->id, 'state_id' => $state->id, 'name_ar' => 'السيب', 'name_en' => 'Seeb', 'shipping_fee' => 1.85, 'is_active' => true]);

        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $enAssurances = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/assurances')
            ->assertOk()
            ->json('data');

        $arAssurances = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/assurances')
            ->assertOk()
            ->json('data');

        $enMap = collect($enAssurances)->keyBy('id');
        $arMap = collect($arAssurances)->keyBy('id');

        $this->assertStringContainsString('24–48 hours', $enMap['delivery']['text'] ?? '');
        $this->assertStringNotContainsStringIgnoringCase('Muscat before 1 PM', $enMap['delivery']['text'] ?? '');
        $this->assertStringContainsString('24 إلى 48 ساعة', $arMap['delivery']['text'] ?? '');
        $this->assertStringNotContainsString('الواحدة ظهراً', $arMap['delivery']['text'] ?? '');
        $this->assertStringContainsString('Cash on delivery', $enMap['payment']['text'] ?? '');
        $this->assertStringContainsString('الدفع نقدًا عند الاستلام', $arMap['payment']['text'] ?? '');
        $this->assertStringContainsString('15 days', $enMap['return_policy']['text'] ?? '');
    }

    public function test_disabled_coupon_and_points_policies_return_404_and_toggle_from_settings(): void
    {
        CouponPolicy::create([
            'title_ar'   => 'سياسة الكوبونات',
            'title_en'   => 'Coupons Policy',
            'content_ar' => ['sections' => []],
            'content_en' => ['sections' => []],
            'is_active'  => true,
        ]);
        PointsProgramPolicy::create([
            'title_ar'   => 'برنامج النقاط',
            'title_en'   => 'Points Program',
            'content_ar' => ['sections' => []],
            'content_en' => ['sections' => []],
            'is_active'  => true,
        ]);

        Setting::create(['key_en' => 'coupon_codes_enabled', 'key_ar' => 'تفعيل الكوبونات', 'value_ar' => '0', 'value_en' => '0']);
        Setting::create(['key_en' => 'points_program_enabled', 'key_ar' => 'تفعيل النقاط', 'value_ar' => '0', 'value_en' => '0']);
        StaticCache::flushAll();

        $this->getJson('/api/policies/coupons')->assertStatus(404);
        $this->getJson('/api/policies/points-program')->assertStatus(404);

        // Enabling in settings dynamically exposes active policies again
        Setting::where('key_en', 'coupon_codes_enabled')->update(['value_ar' => '1', 'value_en' => '1']);
        Setting::where('key_en', 'points_program_enabled')->update(['value_ar' => '1', 'value_en' => '1']);
        StaticCache::flushAll();

        $this->getJson('/api/policies/coupons')->assertOk();
        $this->getJson('/api/policies/points-program')->assertOk();
    }

    public function test_shipping_deduplicates_stockout_note_and_cookies_buttons_match_ui(): void
    {
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $shipEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/shipping')
            ->assertOk()
            ->json('data.content');

        $cardsText = json_encode($shipEn['cards'] ?? [], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('even if their total falls below OMR 25', $cardsText);
        $sectionsText = json_encode($shipEn['sections'] ?? [], JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('even if their total falls below OMR 25', $sectionsText);

        $cookiesEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/cookies')
            ->assertOk()
            ->json('data.content');
        $cookiesEnJson = json_encode($cookiesEn, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Essential Only', $cookiesEnJson);
        $this->assertStringContainsString('Cookie Settings', $cookiesEnJson);
        $this->assertStringContainsString('Save Preferences', $cookiesEnJson);

        $cookiesAr = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/policies/cookies')
            ->assertOk()
            ->json('data.content');
        $cookiesArJson = json_encode($cookiesAr, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('الأساسية فقط', $cookiesArJson);
        $this->assertStringContainsString('إعدادات ملفات الارتباط', $cookiesArJson);
        $this->assertStringContainsString('حفظ الإعدادات', $cookiesArJson);
    }

    public function test_featured_general_reviews_are_oman_only_and_localized_in_ar_and_en(): void
    {
        // Pre-seed legacy Saudi mock review to ensure seeder cleanly replaces/removes it
        $saudiUser = User::create([
            'name'     => 'شهد الحربي',
            'city'     => 'الدمام',
            'email'    => 'shahad.alharbi@kcodeskin.com',
            'password' => bcrypt('Secret123!'),
        ]);
        Review::create([
            'product_id' => null,
            'user_id'    => $saudiUser->id,
            'rating'     => 5,
            'comment'    => 'أفضل متجر للمنتجات الكورية في السعودية!',
            'featured'   => true,
        ]);

        $this->seed(ReviewSeeder::class);
        $this->seed(CustomerTestimonialsSeeder::class);

        $enReviews = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/reviews/general?featured=1&limit=4')
            ->assertOk()
            ->json('data');

        $arReviews = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/reviews/general?featured=1&limit=4')
            ->assertOk()
            ->json('data');

        $this->assertCount(4, $enReviews);
        $this->assertCount(4, $arReviews);

        foreach ($enReviews as $idx => $rev) {
            $this->assertSame(0, preg_match('/\p{Arabic}/u', (string) ($rev['comment'] ?? '')), "EN comment[$idx]");
            $this->assertSame(0, preg_match('/\p{Arabic}/u', (string) ($rev['city'] ?? '')), "EN city[$idx]");
            $this->assertSame(0, preg_match('/\p{Arabic}/u', (string) ($rev['user']['name'] ?? '')), "EN user.name[$idx]");
        }

        $this->assertStringNotContainsString('السعودية', json_encode($arReviews, JSON_UNESCAPED_UNICODE));
        $this->assertContains('Muscat', array_column($enReviews, 'city'));
        $this->assertContains('مسقط', array_column($arReviews, 'city'));
    }

    public function test_sub_categories_paginates_all_items_and_links_patch_products_to_id_33(): void
    {
        $spot = Category::create(['name_en' => 'Spot Treatment', 'name_ar' => 'لصقات وعناية موضعية']);
        $brand = Brand::create(['name_en' => 'COSRX', 'name_ar' => 'كوسركس']);

        for ($i = 1; $i <= 32; $i++) {
            SubCategory::create([
                'name_en'     => "Sub {$i}",
                'name_ar'     => "تصنيف فرعي {$i}",
                'category_id' => $spot->id,
            ]);
        }
        $sub33 = SubCategory::create([
            'name_en'     => 'Hydrocolloid pimple patches',
            'name_ar'     => 'لصقات هيدروكولويد للحبوب',
            'category_id' => $spot->id,
        ]);

        $this->createProduct([
            'sku'             => 'KC0153',
            'name_en'         => 'Acne Pimple Master Patch',
            'name_ar'         => 'لصقات البثور',
            'price'           => 2.5,
            'category_id'     => $spot->id,
            'sub_category_id' => $sub33->id,
            'brand_id'        => $brand->id,
        ]);

        $res = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/sub-categories')
            ->assertOk();

        $data = $res->json('data');
        $this->assertCount(33, $data);
        $entry33 = collect($data)->firstWhere('id', $sub33->id);
        $this->assertNotNull($entry33);
        $this->assertSame(1, $entry33['products_count']);
        $this->assertArrayNotHasKey('products', $entry33);

        // Cache automatically invalidates when SubCategory changes
        $sub33->update(['name_en' => 'Hydrocolloid Patches Updated']);
        $updatedData = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/sub-categories')
            ->assertOk()
            ->json('data');
        $this->assertSame('Hydrocolloid Patches Updated', collect($updatedData)->firstWhere('id', $sub33->id)['name']);
    }

    public function test_product_resource_deduplicates_concerns_and_localizes_bilingual_fields(): void
    {
        $brand = Brand::create(['name_en' => 'COSRX', 'name_ar' => 'كوسركس']);
        $cat = Category::create(['name_en' => 'Exfoliants', 'name_ar' => 'مقشر']);
        $sub = SubCategory::create(['name_en' => 'Exfoliator', 'name_ar' => 'مقشر', 'category_id' => $cat->id]);
        $concern = Concern::create(['name_en' => 'Fine lines & wrinkles', 'name_ar' => 'الخطوط الدقيقة', 'is_chosen' => true, 'status' => 'active']);

        $product = $this->createProduct([
            'sku'                  => 'KC0029',
            'name_en'              => 'PDRN Pink Collagen Gel Mask',
            'name_ar'              => 'ماسك الكولاجين الوردي',
            'short_name_en'        => 'PDRN Pink Collagen Gel Mask',
            'short_name_ar'        => 'ماسك الكولاجين',
            'description_en'       => 'Hydrating hydrogel mask.',
            'description_ar'       => 'ماسك هيدروجيل مرطب.',
            'brief_insight_en'     => 'Deep hydration.',
            'brief_insight_ar'     => 'ترطيب عميق للبشرة.',
            'country_of_origin_en' => 'South Korea',
            'country_of_origin_ar' => 'كوريا الجنوبية',
            'role_en'              => 'Hydrating hydrogel mask',
            'role_ar'              => 'ماسك هيدروجيل مرطب',
            'limitations_notes_en' => 'External use only.',
            'limitations_notes_ar' => 'للاستخدام الخارجي فقط.',
            'usage_frequency_en'   => '1-2 times weekly',
            'usage_frequency_ar'   => 'مرة إلى مرتين أسبوعيًا',
            'seo_meta_title_en'    => 'Medicube PDRN Pink Collagen Gel Mask | KCODE',
            'seo_meta_title_ar'    => 'ماسك الكولاجين الوردي | KCODE',
            'og_title_en'          => 'Medicube PDRN Pink Collagen Gel Mask | KCODE',
            'og_title_ar'          => 'ماسك الكولاجين الوردي | KCODE',
            'price'                => 8.8,
            'category_id'          => $cat->id,
            'sub_category_id'      => $sub->id,
            'brand_id'             => $brand->id,
        ]);

        // Deliberately insert duplicate concern pivot rows
        DB::table('product_concerns')->insert([
            ['product_id' => $product->id, 'concern_id' => $concern->id, 'created_at' => now(), 'updated_at' => now()],
            ['product_id' => $product->id, 'concern_id' => $concern->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $en = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->json('data');

        $this->assertSame('Deep hydration.', $en['brief_insight']);
        $this->assertSame('South Korea', $en['country_of_origin']);
        $this->assertSame('Hydrating hydrogel mask', $en['role']);
        $this->assertCount(1, $en['concerns']);

        $ar = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson("/api/products/{$product->id}")
            ->assertOk()
            ->json('data');

        $this->assertSame('ترطيب عميق للبشرة.', $ar['brief_insight']);
        $this->assertSame('كوريا الجنوبية', $ar['country_of_origin']);
        $this->assertSame('ماسك هيدروجيل مرطب', $ar['role']);
        $this->assertCount(1, $ar['concerns']);
    }

    public function test_preset_routine_complementary_never_repeats_product_name_and_mask_note_mentions_toner(): void
    {
        $brand = Brand::create(['name_en' => 'COSRX', 'name_ar' => 'كوسركس']);
        $cat = Category::create(['name_en' => 'Cleansers', 'name_ar' => 'غسول']);
        $sub = SubCategory::create(['name_en' => 'Micellar cleansing water', 'name_ar' => 'ماء ميسيلار', 'category_id' => $cat->id]);

        $micellar = $this->createProduct([
            'sku'              => 'KC0219',
            'name_en'          => 'Low pH Niacinamide Micellar Cleansing Water',
            'name_ar'          => 'ماء ميسيلار',
            'short_name_en'    => 'Micellar Cleansing Water',
            'short_name_ar'    => 'ماء ميسيلار',
            'brief_insight_en' => 'Gently removes sunscreen and makeup without stripping.',
            'price'            => 5.5,
            'category_id'      => $cat->id,
            'sub_category_id'  => $sub->id,
            'brand_id'         => $brand->id,
        ]);

        $routine = PresetRoutine::create([
            'slug'         => 'daily',
            'title_ar'     => 'روتين يومي',
            'title_en'     => 'Daily Routine',
            'status'       => 'active',
            'is_for_men'   => false,
            'complementary_products_json' => [
                [
                    'sku'          => 'KC0219',
                    'name'         => 'COSRX Low pH Niacinamide Micellar Cleansing Water',
                    'reason'       => 'Low pH Niacinamide Micellar Cleansing Water',
                    'application_en' => 'Soak a cotton pad and wipe gently.',
                ],
            ],
            'usage_guide_json' => [
                'pm_variants' => [
                    [
                        'id'       => 'mask',
                        'label_en' => 'Mask Night (Instead of Moisturizer)',
                        'badge_en' => '2–3 times weekly (instead of night moisturizer)',
                        'note_en'  => 'On mask nights, the overnight mask replaces your night moisturizer as the final evening step after cleansing and serum.',
                        'steps'    => [
                            ['step_number' => 1, 'sku' => 'KC0104', 'role_en' => 'Cleanser', 'application_en' => 'Cleanse.', 'frequency_en' => 'Daily.'],
                            ['step_number' => 2, 'sku' => 'KC0021', 'role_en' => 'Toner', 'application_en' => 'Tone.', 'frequency_en' => 'Daily.'],
                            ['step_number' => 3, 'sku' => 'KC0080', 'role_en' => 'Serum', 'application_en' => 'Serum.', 'frequency_en' => 'Daily.'],
                        ],
                    ],
                ],
            ],
        ]);

        $detailEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson("/api/preset-routines/{$routine->id}")
            ->assertOk()
            ->json('data');

        $compWhy = $detailEn['complementary_products'][0]['why_selected'] ?? '';
        $this->assertNotSame($micellar->name_en, $compWhy);
        $this->assertNotSame("COSRX {$micellar->name_en}", $compWhy);
        $this->assertSame('Gently removes sunscreen and makeup without stripping.', $compWhy);

        $maskNote = $detailEn['usage_guide']['pm_variants'][0]['note'] ?? '';
        $this->assertStringContainsString('after cleansing, toner, and serum', $maskNote);
    }

    public function test_about_page_returns_origin_sections_seven_interactive_reviews_and_seo_meta(): void
    {
        $brand = Brand::create(['name_en' => 'Medicube', 'name_ar' => 'ميديكيوب']);
        $cat = Category::create(['name_en' => 'Moisturizers', 'name_ar' => 'مرطب']);
        $sub = SubCategory::create(['name_en' => 'Cream', 'name_ar' => 'كريم', 'category_id' => $cat->id]);
        $medicube = $this->createProduct([
            'sku'             => 'KC0060',
            'name_en'         => 'TXA Niacinamide Capsule Cream',
            'name_ar'         => 'كريم ميديكيوب',
            'price'           => 9.5,
            'category_id'     => $cat->id,
            'sub_category_id' => $sub->id,
            'brand_id'        => $brand->id,
        ]);

        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $aboutEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/pages/about')
            ->assertOk()
            ->json('data');

        $this->assertSame('Product Authenticity', $aboutEn['sections']['origin_badge']['value'] ?? null);
        $this->assertSame('From Korea to You', $aboutEn['sections']['origin_title']['value'] ?? null);
        $this->assertSame('Why We Started', $aboutEn['sections']['story_badge']['value'] ?? null);
        $this->assertSame('That’s why we started KCODE.', $aboutEn['sections']['story_turn']['value'] ?? null);
        $this->assertSame('Does my skin really need this?', $aboutEn['sections']['story_question']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['hero_paragraph_2']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['hero_paragraph_3']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['story_body_1']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['story_body_2']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['story_body_3']['value'] ?? null);
        $this->assertNotEmpty($aboutEn['sections']['story_note']['value'] ?? null);
        $this->assertStringContainsString('Korean brands', $aboutEn['sections']['origin_description']['value'] ?? '');
        $this->assertStringContainsString('seoul-at-sunset.webp', $aboutEn['sections']['origin_image']['value'] ?? '');
        $this->assertArrayNotHasKey('reviews_json', $aboutEn['sections']);
        $this->assertArrayNotHasKey('meta_title', $aboutEn['sections']);

        $this->assertSame('About KCODE | How We Choose Korean Skincare', $aboutEn['meta']['title'] ?? null);
        $this->assertStringContainsString('Korean skincare formulas', $aboutEn['meta']['description'] ?? '');

        $this->assertCount(7, $aboutEn['reviews'] ?? []);
        $firstEn = $aboutEn['reviews'][0];
        $this->assertSame('review-60', $firstEn['id']);
        $this->assertSame('KC0060', $firstEn['sku']);
        $this->assertSame($medicube->id, $firstEn['product_id']);
        $this->assertStringContainsString('Medicube', $firstEn['kicker']);
        $this->assertStringContainsString('KC0060-medicube.webp', $firstEn['image']);
        $this->assertNotEmpty($firstEn['details']);
        $this->assertNotEmpty($firstEn['cta_label']);

        $aboutAr = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/pages/about')
            ->assertOk()
            ->json('data');

        $this->assertSame('من كوريا إلى يديك', $aboutAr['sections']['origin_title']['value'] ?? null);
        $this->assertSame('لماذا بدأنا؟', $aboutAr['sections']['story_badge']['value'] ?? null);
        $this->assertSame('من هنا بدأت KCODE.', $aboutAr['sections']['story_turn']['value'] ?? null);
        $this->assertSame('هل هذا ما تحتاجه بشرتي فعلًا؟', $aboutAr['sections']['story_question']['value'] ?? null);
        $this->assertNotEmpty($aboutAr['sections']['hero_paragraph_2']['value'] ?? null);
        $this->assertNotEmpty($aboutAr['sections']['story_body_1']['value'] ?? null);
        $this->assertCount(7, $aboutAr['reviews'] ?? []);
        $this->assertSame('كيف تحقّقنا من النسبة؟', $aboutAr['reviews'][0]['cta_label'] ?? null);
        $this->assertSame('من نحن | كيف تختار KCODE منتجات العناية الكورية بالبشرة؟', $aboutAr['meta']['title'] ?? null);
    }

    public function test_privacy_terms_and_cookies_include_section_groups_group_titles_and_operator_notice(): void
    {
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $privEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/privacy')
            ->assertOk()
            ->json('data.content');

        $this->assertStringContainsString('KOR CODE COSMETICS TRADING L.L.C', $privEn['operator_notice'] ?? '');
        $this->assertCount(18, $privEn['sections'] ?? []);
        $this->assertSame(['skin_analysis', 'shopping', 'data_use', 'rights'], array_column($privEn['section_groups'] ?? [], 'id'));
        foreach ($privEn['sections'] as $q) {
            $this->assertContains($q['section_id'] ?? null, ['skin_analysis', 'shopping', 'data_use', 'rights']);
            $this->assertNotEmpty($q['group_title'] ?? null);
        }

        $privAr = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/policies/privacy')
            ->assertOk()
            ->json('data.content');
        $this->assertSame('تحليل البشرة', $privAr['sections'][0]['group_title'] ?? null);

        $termsEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/terms')
            ->assertOk()
            ->json('data.content');
        $this->assertStringContainsString('KOR CODE COSMETICS TRADING L.L.C', $termsEn['operator_notice'] ?? '');
        $this->assertNotEmpty($termsEn['section_groups'] ?? []);
        $this->assertNotEmpty($termsEn['sections'][0]['group_title'] ?? null);

        $cookiesEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/cookies')
            ->assertOk()
            ->json('data.content');
        $this->assertNotEmpty($cookiesEn['section_groups'] ?? []);
        $this->assertNotEmpty($cookiesEn['sections'][0]['group_title'] ?? null);
    }

    public function test_blog_author_name_localizes_cleanly_in_english_and_arabic(): void
    {
        $this->seed(\Database\Seeders\BlogAuthorSeeder::class);
        $author = User::where('email', 'author@kcode.com')->firstOrFail();

        $cat = \App\Models\BlogCategory::create([
            'name_ar' => 'العناية بالبشرة',
            'name_en' => 'Skincare',
            'slug'    => 'skincare',
        ]);

        \App\Models\Blog::create([
            'title_ar'     => 'مقال تجريبي',
            'title_en'     => 'Sample Blog Article',
            'slug'         => 'sample-blog-article',
            'content_ar'   => 'محتوى عربي',
            'content_en'   => 'English content',
            'category_id'  => $cat->id,
            'author_id'    => $author->id,
            'status'       => 'published',
            'published_at' => now(),
        ]);

        $enList = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/blogs')
            ->assertOk()
            ->json('data');

        $arList = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/blogs')
            ->assertOk()
            ->json('data');

        $this->assertSame('By KCODE', $enList[0]['author']['name'] ?? null);
        $this->assertSame('فريق KCODE', $arList[0]['author']['name'] ?? null);
    }

    public function test_policy_models_preserve_metadata_and_sync_section_groups_on_partial_filament_save(): void
    {
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $privacy = \App\Models\PrivacyPolicy::where('is_active', true)->firstOrFail();
        $origMeta = $privacy->content_en['meta'] ?? [];
        $origDaysMax = $privacy->content_en['days_max'] ?? 45;
        $this->assertNotEmpty($origMeta);

        // Simulate partial Filament form update omitting meta, days_max, section_groups, and operator_notice
        $sections = $privacy->content_en['sections'];
        $sections[0]['group_title'] = 'Skin Analysis Updated';

        $privacy->update([
            'content_en' => [
                'publish_approved' => true,
                'intro'            => 'Updated intro from Dashboard.',
                'sections'         => $sections,
            ],
        ]);

        $resEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/policies/privacy')
            ->assertOk()
            ->json('data.content');

        $this->assertTrue((bool) ($resEn['publish_approved'] ?? false));
        $this->assertSame('Updated intro from Dashboard.', $resEn['intro'] ?? null);
        $this->assertSame($origMeta, $resEn['meta'] ?? null);
        $this->assertSame($origDaysMax, $resEn['days_max'] ?? null);
        $this->assertStringContainsString('KOR CODE COSMETICS TRADING L.L.C', $resEn['operator_notice'] ?? '');
        $this->assertSame('Skin Analysis Updated', $resEn['section_groups'][0]['title'] ?? null);
    }

    public function test_testimonials_seeder_purges_spaced_saeed_and_repeating_char_spam_reviews(): void
    {
        $spacedUser = User::create([
            'name'     => 'S aeed',
            'email'    => 's.aeed.spam@example.com',
            'password' => bcrypt('secret'),
            'city'     => 'نزوى',
            'type'     => 'user',
            'status'   => 'active',
        ]);
        $otherUser = User::create([
            'name'     => 'Tester',
            'email'    => 'tester.spam@example.com',
            'password' => bcrypt('secret'),
            'city'     => 'مسقط',
            'type'     => 'user',
            'status'   => 'active',
        ]);

        Review::create(['product_id' => null, 'user_id' => $spacedUser->id, 'rating' => 5, 'comment' => 'يييييييييييي', 'featured' => true]);
        Review::create(['product_id' => null, 'user_id' => $otherUser->id, 'rating' => 5, 'comment' => 'فففففففففف', 'featured' => true]);

        $this->seed(CustomerTestimonialsSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 's.aeed.spam@example.com']);
        $this->assertDatabaseMissing('reviews', ['comment' => 'يييييييييييي']);
        $this->assertDatabaseMissing('reviews', ['comment' => 'فففففففففف']);

        $generalAr = $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/reviews/general?limit=20')->assertOk()->json('data');
        $comments = collect($generalAr['reviews'] ?? $generalAr)->pluck('comment')->implode(' ');
        $this->assertStringNotContainsString('يييي', $comments);
    }

    public function test_about_interactive_reviews_use_skincare_guide_routes_instead_of_legacy_blog(): void
    {
        $brandBoj = Brand::create(['name_en' => 'Beauty of Joseon', 'name_ar' => 'بيوتي أوف جوسون']);
        $brandMed = Brand::create(['name_en' => 'Medicube', 'name_ar' => 'ميديكيوب']);
        $cat = Category::create(['name_en' => 'Sunscreens', 'name_ar' => 'واقي شمس']);
        $sub = SubCategory::create(['name_en' => 'Sun Cream', 'name_ar' => 'كريم واقي شمس', 'category_id' => $cat->id]);

        $this->createProduct(['sku' => 'KC0060', 'name_en' => 'TXA Niacinamide Capsule Cream', 'name_ar' => 'كريم ميديكيوب', 'price' => 9.9, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brandMed->id]);
        $this->createProduct(['sku' => 'KC0076', 'name_en' => 'Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++', 'name_ar' => 'أكوا فريش', 'price' => 9.9, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brandBoj->id]);
        $this->createProduct(['sku' => 'KC0077', 'name_en' => 'Relief Sun: Rice + Probiotics', 'name_ar' => 'ريليف صن', 'price' => 9.9, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brandBoj->id]);

        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        foreach (['ar', 'en'] as $lang) {
            $reviews = $this->withHeaders(['Accept-Language' => $lang])
                ->getJson('/api/pages/about')
                ->assertOk()
                ->json('data.reviews');

            $this->assertNotEmpty($reviews);
            $this->assertStringNotContainsString('/blog/', json_encode($reviews));

            $r60 = collect($reviews)->firstWhere('id', 'review-60');
            $r77 = collect($reviews)->firstWhere('id', 'review-77');
            $this->assertStringStartsWith('/skincare-guide/skincare-ppm-to-percent', $r60['modal']['guide_link']['href'] ?? '');
            $this->assertStringStartsWith('/skincare-guide/beauty-of-joseon-relief-sun-vs-aqua-fresh', $r77['modal']['guide_link']['href'] ?? '');
        }
    }

    public function test_kc0076_ar_usage_frequency_and_routine_localized_sizes_and_mask_notes(): void
    {
        $brandBoj = Brand::create(['name_en' => 'Beauty of Joseon', 'name_ar' => 'بيوتي أوف جوسون']);
        $brandMed = Brand::create(['name_en' => 'Medicube', 'name_ar' => 'ميديكيوب']);
        $cat = Category::create(['name_en' => 'Sunscreens', 'name_ar' => 'واقي شمس']);
        $sub = SubCategory::create(['name_en' => 'Sun Cream', 'name_ar' => 'كريم واقي شمس', 'category_id' => $cat->id]);

        $kc0076 = $this->createProduct([
            'sku' => 'KC0076',
            'name_en' => 'Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++',
            'name_ar' => 'ريليف صن أكوا فريش',
            'size' => '50ml',
            'price' => 9.9,
            'usage_frequency_ar' => 'Apply every morning after moisturizer.',
            'usage_frequency_en' => 'Apply every morning after moisturizer.',
            'usage_instructions_json' => [
                'size_display_en' => '50 mL',
                'timing' => 'ضعه كل صباح بعد المرطب، وقبل الخروج بـ15 دقيقة.',
                'timing_en' => 'Apply every morning after moisturizer.',
            ],
            'category_id' => $cat->id,
            'sub_category_id' => $sub->id,
            'brand_id' => $brandBoj->id,
        ]);

        $kc0029 = $this->createProduct([
            'sku' => 'KC0029',
            'name_en' => 'PDRN Pink Collagen Gel Mask',
            'name_ar' => 'ماسك كولاجين',
            'size' => '34g (4EA)',
            'price' => 9.0,
            'usage_instructions_json' => ['size_display_en' => '4 masks'],
            'category_id' => $cat->id,
            'sub_category_id' => $sub->id,
            'brand_id' => $brandMed->id,
        ]);

        // Arabic PDP never serves leaked English usage_frequency_ar
        $arDetail = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson("/api/products/{$kc0076->id}")
            ->assertOk()
            ->json('data');
        $this->assertStringContainsString('ضعه كل صباح', $arDetail['usage_frequency'] ?? '');
        $this->assertStringContainsString('ضعه كل صباح', $arDetail['usage_frequency_ar'] ?? '');
        $this->assertSame('50ml', $arDetail['size'] ?? null);

        // Routine steps & complementary cards use localizedSize() in EN vs AR
        $routine = PresetRoutine::create([
            'slug' => 'test-routine-size',
            'title_ar' => 'روتين اختبار',
            'title_en' => 'Test Size Routine',
            'status' => 'active',
            'is_for_men' => false,
            'complementary_products_json' => [
                ['sku' => 'KC0029', 'reason' => 'عناية أسبوعية.', 'reason_en' => 'Weekly mask care.'],
            ],
        ]);
        \App\Models\PresetRoutineProduct::create([
            'preset_routine_id' => $routine->id,
            'product_id'        => $kc0076->id,
            'step_name_ar'      => 'واقي الشمس',
            'step_name_en'      => 'Sunscreen',
            'display_order'     => 1,
            'morning'           => true,
            'night'             => false,
        ]);

        $enRoutine = $this->withHeaders(['Accept-Language' => 'en'])->getJson("/api/preset-routines/{$routine->id}")->assertOk()->json('data');
        $arRoutine = $this->withHeaders(['Accept-Language' => 'ar'])->getJson("/api/preset-routines/{$routine->id}")->assertOk()->json('data');
        $this->assertSame('50 mL', $enRoutine['items'][0]['product']['size'] ?? null);
        $this->assertSame('4 masks', $enRoutine['complementary_products'][0]['size'] ?? null);
        $this->assertSame('50ml', $arRoutine['items'][0]['product']['size'] ?? null);
        $this->assertSame('34g (4EA)', $arRoutine['complementary_products'][0]['size'] ?? null);

        // preset_routines_data.json source check for routines 231 & 235
        $rawRoutines = collect(json_decode(file_get_contents(database_path('seeders/data/preset_routines_data.json')), true));
        $pigMask = collect($rawRoutines->firstWhere('slug', 'pigmentation')['usage_guide_json']['pm_variants'] ?? [])->firstWhere('id', 'mask');
        $dailyMask = collect($rawRoutines->firstWhere('slug', 'daily')['usage_guide_json']['pm_variants'] ?? [])->firstWhere('id', 'mask');
        $this->assertStringContainsString('ANUA', $pigMask['note'] ?? '');
        $this->assertStringContainsString('Retino-Mela', $pigMask['note'] ?? '');
        $this->assertStringContainsString('التونر', $dailyMask['note'] ?? '');
    }

    public function test_import_approved_pack_deduplicates_sub_categories_and_repairs_dirty_labels_and_kc0076(): void
    {
        $this->seed(\Database\Seeders\CategorySeeder::class);
        $brand = Brand::create(['name_en' => 'Beauty of Joseon', 'name_ar' => 'بيوتي أوف جوسون']);
        $tonerCat = Category::where('name_en', 'Toner')->firstOrFail();
        $maskCat = Category::where('name_en', 'Mask')->firstOrFail();
        $bodyCat = Category::where('name_en', 'Body Care')->firstOrFail();
        $spotCat = Category::where('name_en', 'Spot Treatment')->firstOrFail();

        foreach ([
            ['id' => 8,  'name_en' => 'Toner Pad',          'name_ar' => 'أقراص تونر جل',                'category_id' => $tonerCat->id],
            ['id' => 9,  'name_en' => 'Toner',              'name_ar' => 'تونر خفيف للعناية بالمسام',     'category_id' => $tonerCat->id],
            ['id' => 29, 'name_en' => 'Essence',            'name_ar' => 'إسنس مرطّب بالمكوّنات المخمّرة', 'category_id' => $tonerCat->id],
            ['id' => 33, 'name_en' => 'Hydrocolloid Patch', 'name_ar' => 'فيها 18 لصقة بقطر 10 مم',       'category_id' => $spotCat->id],
            ['id' => 46, 'name_en' => 'Micellar Water',     'name_ar' => 'بالهارتليف',                    'category_id' => $tonerCat->id],
        ] as $row) {
            DB::table('sub_categories')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
        }

        $dupToner2 = SubCategory::create(['name_en' => 'Toner', 'name_ar' => 'تونر مكرر', 'category_id' => $maskCat->id]);
        $dupPatch1 = SubCategory::create(['name_en' => 'Active Spot Patch', 'name_ar' => 'لصقات', 'category_id' => $maskCat->id]);
        $dupPatch2 = SubCategory::create(['name_en' => 'Active Spot Patch', 'name_ar' => 'لصقات وعناية موضعية', 'category_id' => $spotCat->id]);
        $neckSub = SubCategory::create(['name_en' => 'Neck Cream', 'name_ar' => 'العناية بالجسم', 'category_id' => $bodyCat->id]);

        foreach (range(1, 9) as $cid) {
            Concern::create(['id' => $cid, 'name_ar' => "مشكلة {$cid}", 'name_en' => "Concern {$cid}"]);
        }

        $pToner = $this->createProduct(['sku' => 'KC9001', 'name_en' => 'Dup Toner Item', 'name_ar' => 'منتج تونر', 'price' => 5.0, 'category_id' => $tonerCat->id, 'sub_category_id' => $dupToner2->id, 'brand_id' => $brand->id]);
        $pPatch = $this->createProduct(['sku' => 'KC0240', 'name_en' => 'Patch Item', 'name_ar' => 'لصقة', 'price' => 4.0, 'category_id' => $spotCat->id, 'sub_category_id' => $dupPatch1->id, 'brand_id' => $brand->id]);
        $kc0076 = $this->createProduct([
            'sku' => 'KC0076',
            'name_en' => 'Relief Sun Aqua-Fresh: Rice + Panthenol SPF50+ PA++++',
            'name_ar' => 'Relief Sun Aqua-Fresh: Rice + Panthenol SPF50+ PA++++',
            'short_name_ar' => 'Relief Sun Aqua-Fresh: Rice + Panthenol SPF50+ PA++++',
            'size' => '50ml',
            'price' => 9.9,
            'usage_frequency_ar' => 'Apply every morning after moisturizer.',
            'usage_instructions_json' => ['timing' => 'Apply every morning after moisturizer.'],
            'category_id' => $tonerCat->id,
            'sub_category_id' => $neckSub->id,
            'brand_id' => $brand->id,
        ]);

        $kc0189 = $this->createProduct([
            'sku' => 'KC0189',
            'name_en' => 'Radiant Vita Niacinamide Real Deep Mask',
            'name_ar' => 'ماسك بيودانس الوردي',
            'size' => '34g (4EA)',
            'price' => 8.8,
            'category_id' => $maskCat->id,
            'sub_category_id' => $neckSub->id,
            'brand_id' => $brand->id,
        ]);

        $this->seed(\Database\Seeders\ImportApprovedEnglishPackSeeder::class);

        // No duplicate Toner or Active Spot Patch rows remain
        $this->assertSame(1, SubCategory::where('name_en', 'Toner')->count());
        $this->assertSame(1, SubCategory::where('name_en', 'Active Spot Patch')->count());
        $this->assertSame(9, $pToner->fresh()->sub_category_id);
        $this->assertSame($dupPatch2->id, $pPatch->fresh()->sub_category_id);
        $this->assertSame('كريم للرقبة', $neckSub->fresh()->name_ar);
        $this->assertSame('لصقات موضعية للحبوب', $dupPatch2->fresh()->name_ar);
        $this->assertSame('Toner pads', SubCategory::findOrFail(8)->name_en);
        $this->assertSame('Hydrocolloid pimple patches', SubCategory::findOrFail(33)->name_en);

        // KC0076 usage_frequency_ar & corrupted English timing repaired from r479_products.json, Panthenol cleaned
        $kc0076Fresh = $kc0076->fresh();
        $this->assertStringContainsString('ضعه كل صباح بعد المرطب', (string) $kc0076Fresh->usage_frequency_ar);
        $this->assertSame('50ml', $kc0076Fresh->size);
        $this->assertSame('Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++', $kc0076Fresh->name_ar);
        $this->assertSame('Relief Sun Aqua-Fresh: Rice + B5 SPF50+ PA++++', $kc0076Fresh->short_name_ar);
        $this->assertStringContainsString('Rice + B5', $kc0076Fresh->seo_meta_title_ar);
        $this->assertStringNotContainsString('Panthenol', $kc0076Fresh->seo_meta_title_ar);

        // ALL products (including BIODANCE KC0189) get size_display_en in EN while preserving AR size
        $kc0189En = $this->withHeaders(['Accept-Language' => 'en'])->getJson("/api/products/{$kc0189->id}")->assertOk()->json('data');
        $kc0189Ar = $this->withHeaders(['Accept-Language' => 'ar'])->getJson("/api/products/{$kc0189->id}")->assertOk()->json('data');
        $this->assertSame('34 g (4 masks)', $kc0189En['size'] ?? null);
        $this->assertSame('34g (4EA)', $kc0189Ar['size'] ?? null);
    }

    public function test_empty_cart_returns_http_200_clean_payload_instead_of_404(): void
    {
        $guestNoSession = $this->getJson('/api/cart')->assertOk()->json();
        $this->assertTrue($guestNoSession['status']);
        $this->assertSame([], $guestNoSession['data']['items'] ?? null);
        $this->assertSame(0, $guestNoSession['data']['summary']['items_count'] ?? null);
        $this->assertSame(25, (int) ($guestNoSession['data']['summary']['free_shipping_threshold'] ?? 0));

        $guestMissingCart = $this->getJson('/api/cart?session_id=non-existent-session')->assertOk()->json();
        $this->assertTrue($guestMissingCart['status']);
        $this->assertSame([], $guestMissingCart['data']['items'] ?? null);
    }

    public function test_terms_soldout_includes_three_solutions_and_order_includes_estimated_delivery(): void
    {
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $termsAr = $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/policies/terms')->assertOk()->json('data.content.sections');
        $termsEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/policies/terms')->assertOk()->json('data.content.sections');

        $soldoutAr = collect($termsAr)->firstWhere('id', 'soldout');
        $soldoutEn = collect($termsEn)->firstWhere('id', 'soldout');

        $this->assertStringContainsString('استلام المنتجات المتوفّرة واسترداد ما دفعته', $soldoutAr['paragraph'] ?? '');
        $this->assertStringContainsString('اختيار بديل', $soldoutAr['paragraph'] ?? '');
        $this->assertStringContainsString('إلغاء الطلب كاملًا', $soldoutAr['paragraph'] ?? '');

        $this->assertStringContainsString('Receive the available items and get back what you paid', $soldoutEn['paragraph'] ?? '');
        $this->assertStringContainsString('Choose a replacement once we’ve explained', $soldoutEn['paragraph'] ?? '');
        $this->assertStringContainsString('Cancel the entire order for a full refund.', $soldoutEn['paragraph'] ?? '');

        $this->assertSame('24–48 ساعة بعد تأكيد الطلب', \App\Models\Order::estimatedDeliveryLabel('ar'));
        $this->assertSame('24–48 hours after order confirmation', \App\Models\Order::estimatedDeliveryLabel('en'));
    }

    public function test_ingredients_endpoint_follows_brand_architecture_returns_list_and_invalidates_cache(): void
    {
        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/ingredients')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data', []);

        $this->seed(IngredientSeeder::class);

        $enList = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/ingredients')
            ->assertOk()
            ->json('data');

        $this->assertCount(14, $enList);
        $this->assertSame('Centella Asiatica (Cica)', $enList[0]['name']);
        $this->assertSame('centella-asiatica', $enList[0]['slug']);

        $arList = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/ingredients')
            ->assertOk()
            ->json('data');

        $this->assertSame('سنتيلا أسياتيكا (سيكا)', $arList[0]['name']);

        $id = $enList[0]['id'];
        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson("/api/ingredients/{$id}")
            ->assertOk()
            ->assertJsonPath('data.slug', 'centella-asiatica');

        $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/ingredients/niacinamide')
            ->assertOk()
            ->assertJsonPath('data.name', 'Niacinamide');

        $this->getJson('/api/ingredients/non-existent-slug')->assertStatus(404);

        // Creating/updating an Ingredient invalidates ingredients cache automatically
        Ingredient::where('slug', 'niacinamide')->firstOrFail()->update(['name_en' => 'Niacinamide Updated']);
        $updated = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/ingredients/niacinamide')
            ->assertOk()
            ->json('data');

        $this->assertSame('Niacinamide Updated', $updated['name']);
    }

    public function test_skin_type_recommendations_endpoint_returns_live_products_and_sensitivity_presets(): void
    {
        $oily = SkinType::create(['name_ar' => 'البشرة الدهنية', 'name_en' => 'Oily']);
        SkinType::create(['name_ar' => 'البشرة المختلطة', 'name_en' => 'Combination']);
        SkinType::create(['name_ar' => 'البشرة العادية', 'name_en' => 'Normal']);
        SkinType::create(['name_ar' => 'البشرة الجافة', 'name_en' => 'Dry']);

        $brand = Brand::create(['name_en' => 'Torriden', 'name_ar' => 'توريدن']);
        $cat = Category::create(['name_en' => 'Serums & ampoules', 'name_ar' => 'السيروم والأمبولات']);
        $sub = SubCategory::create(['name_en' => 'Serum', 'name_ar' => 'سيروم', 'category_id' => $cat->id]);

        $this->createProduct(['sku' => 'KC0164', 'name_en' => 'Oil Cleanser', 'name_ar' => 'غسول زيتي', 'price' => 8.0, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'KC0088', 'name_en' => 'Oily Gel Cream', 'name_ar' => 'جل كريم', 'price' => 9.5, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'KC0012', 'name_en' => 'BHA Toner', 'name_ar' => 'تونر', 'price' => 8.5, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'KC0123', 'name_en' => 'Soothing Serum', 'name_ar' => 'سيروم مهدئ', 'price' => 9.9, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        // Out of stock SKU should automatically be filtered out from live recommendations
        $this->createProduct(['sku' => 'KC0047', 'name_en' => 'Out of stock cream', 'name_ar' => 'نفد', 'price' => 9.9, 'stock' => 0, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);

        $this->seed(SettingSeeder::class);
        $this->seed(SkinTypeRecommendationSeeder::class);

        $enOily = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skin-types/recommendations?skin_type=oily&sensitive=0')
            ->assertOk()
            ->json('data');

        $this->assertSame('oily', $enOily['skin_type']);
        $this->assertSame($oily->id, $enOily['skin_type_id']);
        $this->assertFalse($enOily['sensitive']);
        $this->assertStringContainsStringIgnoringCase('oily skin', $enOily['confirm_message']);
        $skusReturned = array_column($enOily['products'] ?? [], 'sku');
        $this->assertContains('KC0164', $skusReturned);
        $this->assertContains('KC0088', $skusReturned);
        $this->assertContains('KC0012', $skusReturned);
        $this->assertNotContains('KC0047', $skusReturned);
        $this->assertArrayHasKey('oily_sensitive', $enOily['presets'] ?? []);

        $arSens = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/skin-types/recommendations?skin_type=oily&sensitive=1')
            ->assertOk()
            ->json('data');

        $this->assertTrue($arSens['sensitive']);
        $this->assertStringContainsString('الحساسة', $arSens['confirm_message']);
        $sensSkus = array_column($arSens['products'] ?? [], 'sku');
        $this->assertContains('KC0123', $sensSkus);
    }

    public function test_price_ranges_and_contact_info_and_payment_consistency_across_faq_and_terms(): void
    {
        $brand = Brand::create(['name_en' => 'Anua', 'name_ar' => 'أنوا']);
        $cat = Category::create(['name_en' => 'Cleansers', 'name_ar' => 'غسول']);
        $sub = SubCategory::create(['name_en' => 'Foam', 'name_ar' => 'رغوة', 'category_id' => $cat->id]);

        $this->createProduct(['sku' => 'PR001', 'name_en' => 'P1', 'name_ar' => '1', 'price' => 5.5, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'PR002', 'name_en' => 'P2', 'name_ar' => '2', 'price' => 8.5, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'PR003', 'name_en' => 'P3', 'name_ar' => '3', 'price' => 11.0, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        $this->createProduct(['sku' => 'PR004', 'name_en' => 'P4', 'name_ar' => '4', 'price' => 14.5, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);
        // Zero stock product must not affect bounds or counts
        $this->createProduct(['sku' => 'PR005', 'name_en' => 'P5', 'name_ar' => '5', 'price' => 99.0, 'stock' => 0, 'category_id' => $cat->id, 'sub_category_id' => $sub->id, 'brand_id' => $brand->id]);

        $this->seed(SettingSeeder::class);
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $rangesEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/products/price-ranges')
            ->assertOk()
            ->json('data');

        $this->assertSame('OMR', $rangesEn['currency']);
        $this->assertEquals(5.5, $rangesEn['min_price']);
        $this->assertEquals(14.5, $rangesEn['max_price']);
        $this->assertSame(4, $rangesEn['total_products']);
        $this->assertCount(4, $rangesEn['ranges']);
        $this->assertSame('Under 7 OMR', $rangesEn['ranges'][0]['label']);
        $this->assertSame(1, $rangesEn['ranges'][0]['count']);

        $rangesAr = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/products/price-ranges')
            ->assertOk()
            ->json('data');

        $this->assertSame('أقل من 7 ر.ع', $rangesAr['ranges'][0]['label']);

        $contactEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/contact/info')
            ->assertOk()
            ->json('data');

        $this->assertSame('hello@kcodeskin.com', $contactEn['email']);
        $this->assertStringContainsString('Muscat Time', $contactEn['working_hours']);

        $contactAr = $this->withHeaders(['Accept-Language' => 'ar'])
            ->getJson('/api/contact/info')
            ->assertOk()
            ->json('data');

        $this->assertStringContainsString('بتوقيت مسقط', $contactAr['working_hours']);

        // FAQ #methods and Terms #payment consistently communicate COD active + Card coming soon
        $faqsEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/faqs')->assertOk()->json('data');
        $methodsEn = collect($faqsEn)->firstWhere('id', 'methods') ?? collect($faqsEn)->first(fn ($f) => str_contains((string) ($f['question'] ?? ''), 'How can I pay for my order in Oman?'));
        $this->assertStringContainsString('coming soon', strtolower((string) ($methodsEn['answer'] ?? '')));

        $faqsAr = $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/faqs')->assertOk()->json('data');
        $methodsAr = collect($faqsAr)->first(fn ($f) => str_contains((string) ($f['question'] ?? ''), 'طرق الدفع'));
        $this->assertStringContainsString('قريبًا', (string) ($methodsAr['answer'] ?? ''));

        $termsEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/policies/terms')->assertOk()->json('data.content.sections');
        $paymentEn = collect($termsEn)->firstWhere('id', 'payment');
        $this->assertStringContainsString('coming soon', strtolower((string) ($paymentEn['paragraph'] ?? '')));

        $termsAr = $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/policies/terms')->assertOk()->json('data.content.sections');
        $paymentAr = collect($termsAr)->firstWhere('id', 'payment');
        $this->assertStringContainsString('قريبًا', (string) ($paymentAr['paragraph'] ?? ''));
    }

    public function test_filament_admin_ingredients_and_skin_types_pages_render_cleanly(): void
    {
        $this->seed(IngredientSeeder::class);
        $skinType = SkinType::create(['name_ar' => 'البشرة الدهنية', 'name_en' => 'Oily']);
        $ingredient = Ingredient::firstOrFail();

        $admin = User::create([
            'name'     => 'Admin Tester',
            'email'    => 'admin-arch@kcode.test',
            'password' => bcrypt('secret123'),
            'type'     => 'admin',
            'status'   => 'active',
        ]);

        $this->actingAs($admin)->get('/admin/ingredients')->assertOk()->assertSee($ingredient->name_en);
        $this->actingAs($admin)->get('/admin/ingredients/create')->assertOk();
        $this->actingAs($admin)->get("/admin/ingredients/{$ingredient->id}/edit")->assertOk();

        $this->actingAs($admin)->get('/admin/skin-types')->assertOk()->assertSee($skinType->name_en);
        $this->actingAs($admin)->get('/admin/skin-types/create')->assertOk();
        $this->actingAs($admin)->get("/admin/skin-types/{$skinType->id}/edit")->assertOk();
    }

    public function test_checkout_and_dashboard_manage_estimated_delivery_and_skin_copy_safely(): void
    {
        $this->seed(SettingSeeder::class);

        $country = Country::create(['name_ar' => 'سلطنة عُمان', 'name_en' => 'Oman', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name_ar' => 'مسقط', 'name_en' => 'Muscat', 'is_active' => true]);
        $city = City::create(['country_id' => $country->id, 'state_id' => $state->id, 'name_ar' => 'السيب', 'name_en' => 'Seeb', 'shipping_fee' => 1.85, 'is_active' => true]);

        $brand = Brand::create(['name_en' => 'COSRX', 'name_ar' => 'كوسركس']);
        $cat = Category::create(['name_en' => 'Cleansers', 'name_ar' => 'غسول']);
        $sub = SubCategory::create(['name_en' => 'Gel', 'name_ar' => 'جل', 'category_id' => $cat->id]);
        $product = $this->createProduct([
            'sku'             => 'DLV001',
            'name_en'         => 'Gentle Gel',
            'name_ar'         => 'غسول لطيف',
            'price'           => 9.0,
            'category_id'     => $cat->id,
            'sub_category_id' => $sub->id,
            'brand_id'        => $brand->id,
        ]);

        // 1. Checkout succeeds without sending estimated_delivery and snapshots Settings defaults
        $cart = Cart::create(['session_id' => 'sess-delivery-default']);
        CartItem::create([
            'cart_id' => $cart->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 9.0, 'discount_amount' => 0, 'total_price' => 9.0,
        ]);

        $res = $this->withHeaders(['Accept-Language' => 'en'])
            ->postJson('/api/checkout', [
                'session_id'     => 'sess-delivery-default',
                'user_name'      => 'Noor',
                'user_phone'     => '91234567',
                'user_email'     => 'noor@example.com',
                'country_id'     => $country->id,
                'state_id'       => $state->id,
                'city_id'        => $city->id,
                'address'        => 'Seeb Street',
                'payment_method' => 'cash',
                'terms_accepted' => true,
            ])
            ->assertCreated();

        $res->assertJsonPath('data.estimated_delivery', '24–48 hours after order confirmation');
        $order = Order::findOrFail($res->json('data.id'));
        $this->assertSame('24–48 ساعة بعد تأكيد الطلب', $order->estimated_delivery_ar);
        $this->assertSame('24–48 hours after order confirmation', $order->estimated_delivery_en);

        // 2. Updating Settings in Dashboard updates Order::estimatedDeliveryLabel() and Skin Recommendation copy
        Setting::where('key_en', 'estimated_delivery_window')->firstOrFail()->update([
            'value_ar' => '1–3 أيام عمل',
            'value_en' => '1–3 business days',
        ]);
        Setting::where('key_en', 'skin_recommendation_sensitivity_hint')->firstOrFail()->update([
            'value_ar' => 'توضيح حساسية مخصص من الداشبورد',
            'value_en' => 'Custom sensitivity hint from Dashboard',
        ]);
        Setting::where('key_en', 'skin_recommendation_bridge_line')->firstOrFail()->update([
            'value_ar' => 'رسالة انتقال مخصصة من الداشبورد',
            'value_en' => 'Custom bridge line from Dashboard',
        ]);

        $this->assertSame('1–3 أيام عمل', Order::estimatedDeliveryLabel('ar'));
        $this->assertSame('1–3 business days', Order::estimatedDeliveryLabel('en'));

        $recEn = $this->withHeaders(['Accept-Language' => 'en'])
            ->getJson('/api/skin-types/recommendations')
            ->assertOk()
            ->json('data');
        $this->assertSame('Custom sensitivity hint from Dashboard', $recEn['sensitivity_hint']);
        $this->assertSame('Custom bridge line from Dashboard', $recEn['bridge_line']);

        // 3. Per-order override in Dashboard Order edit page & Filament rendering
        $order->update([
            'estimated_delivery_ar' => 'توصيل خاص خلال 48 ساعة',
            'estimated_delivery_en' => 'Custom delivery within 48 hours',
        ]);

        $this->assertSame('توصيل خاص خلال 48 ساعة', $order->fresh()->resolveEstimatedDelivery('ar'));
        $this->assertSame('Custom delivery within 48 hours', $order->fresh()->resolveEstimatedDelivery('en'));

        $admin = User::create([
            'name'     => 'Order Admin',
            'email'    => 'order-admin@kcode.test',
            'password' => bcrypt('secret123'),
            'type'     => 'admin',
            'status'   => 'active',
        ]);

        $this->actingAs($admin)
            ->get("/admin/orders/{$order->id}/edit")
            ->assertOk()
            ->assertSee('estimated_delivery_ar')
            ->assertSee('estimated_delivery_en');
    }

    public function test_filament_panel_blade_hooks_background_actions_and_products_pages_render_cleanly(): void
    {
        $logoHtml = view('filament.hooks.brand_logo')->render();
        $themeHtml = view('filament.hooks.panel_theme')->render();

        $this->assertStringContainsString('<svg', $logoHtml);
        $this->assertStringContainsString('<style>', $themeHtml);
        $this->assertStringContainsString('29LT Zarid Sans AL', $themeHtml);

        $this->assertInstanceOf(\Filament\Actions\Action::class, \App\Helpers\FilamentImageHelper::makeRemoveBackgroundAction());
        $this->assertInstanceOf(\Filament\Actions\BulkAction::class, \App\Helpers\FilamentImageHelper::makeRemoveBackgroundBulkAction());
        $this->assertInstanceOf(\Filament\Actions\Action::class, \App\Helpers\FilamentImageHelper::makeBulkRemoveBackgroundHeaderAction(Product::class));

        $this->get('/admin/login')->assertOk()->assertSee('29LT Zarid Sans AL');

        $admin = User::create([
            'name'     => 'Panel Admin',
            'email'    => 'panel-admin@kcode.test',
            'password' => bcrypt('secret123'),
            'type'     => 'admin',
            'status'   => 'active',
        ]);

        $this->actingAs($admin)->get('/admin/products')->assertOk()->assertSee('Users & Permissions');
        $this->actingAs($admin)->withSession(['locale' => 'ar'])->get('/admin/products')->assertOk()
            ->assertSee('إدارة المستخدمين والصلاحيات')
            ->assertSee('تعديل الحساب')
            ->assertDontSee('Ø¥');
        $this->actingAs($admin)->get('/admin/products/create')->assertOk();
        $this->actingAs($admin)->get('/admin/skincare-guide-articles')->assertOk();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('EGP');
        $this->actingAs($admin)->get('/admin/product-reports')->assertOk();
    }

    public function test_excel_xlsx_and_csv_product_import_creates_safely_and_updates_without_wiping_fields(): void
    {
        $fields = \App\Helpers\FilamentExportHelper::getResourceFields('products');

        $guideAr = \App\Helpers\FilamentExportHelper::buildImportGuideHtml('products', $fields, true);
        $guideEn = \App\Helpers\FilamentExportHelper::buildImportGuideHtml('products', $fields, false);
        $this->assertStringContainsString('kcode_products_template.csv', $guideAr);
        $this->assertStringContainsString('sensitive_eligible', $guideAr);
        $this->assertStringContainsString('data:text/csv;charset=utf-8;base64,', $guideEn);

        // 1. Build a real .xlsx ZIP workbook (sharedStrings + inline numbers + Arabic strings)
        $xlsxPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kcode_import_test_' . uniqid() . '.xlsx';
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/></Types>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>sku</t></si><si><t>name_ar</t></si><si><t>price</t></si><si><t>stock</t></si><si><t>size</t></si><si><t>category_name</t></si><si><t>brand_name</t></si><si><t>XLS001</t></si><si><t>كريم اختبار إكسيل</t></si><si><t>50ml</t></si><si><t>Moisturizers</t></si><si><t>COSRX</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c><c r="E1" t="s"><v>4</v></c><c r="F1" t="s"><v>5</v></c><c r="G1" t="s"><v>6</v></c></row><row r="2"><c r="A2" t="s"><v>7</v></c><c r="B2" t="s"><v>8</v></c><c r="C2"><v>9.75</v></c><c r="D2"><v>15</v></c><c r="E2" t="s"><v>9</v></c><c r="F2" t="s"><v>10</v></c><c r="G2" t="s"><v>11</v></c></row></sheetData></worksheet>');
        $zip->close();

        $headers = \App\Helpers\FilamentExportHelper::extractFileHeaders($xlsxPath);
        $this->assertSame(['sku', 'name_ar', 'price', 'stock', 'size', 'category_name', 'brand_name'], $headers);

        $rows = \App\Helpers\FilamentExportHelper::readRowsWithMapping($xlsxPath, [], $fields);
        @unlink($xlsxPath);
        $this->assertCount(1, $rows);

        // Minimal create succeeds despite missing description/ingredients/how_to_use NOT NULL fields
        $created = \App\Filament\Resources\ProductResource\Schemas\ProductTableSchema::importProductRow($rows[0]);
        $this->assertSame('XLS001', $created->sku);
        $this->assertSame('كريم اختبار إكسيل', $created->name_ar);
        $this->assertSame('كريم اختبار إكسيل', $created->name_en);
        $this->assertEquals(9.75, (float) $created->price);
        $this->assertSame(15, (int) $created->stock);
        $this->assertSame('50ml', $created->size);
        $this->assertSame('COSRX', $created->brand?->name_en);
        $this->assertSame('Moisturizers', $created->category?->name_en);

        // 2. Partial CSV update (price & stock only via Arabic headers) preserves existing names & size
        $csvPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kcode_partial_update_' . uniqid() . '.csv';
        file_put_contents($csvPath, "\xEF\xBB\xBFكود,السعر,الكمية\nXLS001,11.250,4\n");

        $csvRows = \App\Helpers\FilamentExportHelper::readRowsWithMapping($csvPath, [], $fields);
        @unlink($csvPath);
        $this->assertCount(1, $csvRows);

        $updated = \App\Filament\Resources\ProductResource\Schemas\ProductTableSchema::importProductRow($csvRows[0]);
        $this->assertSame($created->id, $updated->id);
        $this->assertSame('كريم اختبار إكسيل', $updated->name_ar);
        $this->assertSame('50ml', $updated->size);
        $this->assertEquals(11.25, (float) $updated->price);
        $this->assertSame(4, (int) $updated->stock);
    }

    private function createProduct(array $overrides): Product
    {
        return Product::create(array_merge([
            'short_name_en'  => 'Test Product',
            'short_name_ar'  => 'منتج تجريبي',
            'description_en' => 'Test product description.',
            'description_ar' => 'وصف المنتج.',
            'ingredients_en' => 'Water, Glycerin',
            'ingredients_ar' => 'ماء، غليسرين',
            'how_to_use_en'  => 'Apply gently.',
            'how_to_use_ar'  => 'يوضع بلطف.',
            'stock'          => 10,
            'status'         => 'active',
        ], $overrides));
    }
}
