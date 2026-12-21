<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Concern;
use App\Models\Country;
use App\Models\City;
use App\Models\CouponPolicy;
use App\Models\PointsProgramPolicy;
use App\Models\PresetRoutine;
use App\Models\Product;
use App\Models\ProductConcern;
use App\Models\Review;
use App\Models\Setting;
use App\Models\State;
use App\Models\SubCategory;
use App\Models\User;
use App\Support\StaticCache;
use Database\Seeders\CustomerTestimonialsSeeder;
use Database\Seeders\FaqSeeder;
use Database\Seeders\FixDec07DatabaseStateSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PrivacyPolicySeeder;
use Database\Seeders\ReturnPolicySeeder;
use Database\Seeders\ReviewSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\ShippingPolicySeeder;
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
