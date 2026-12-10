<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Concern;
use App\Models\CookiePolicy;
use App\Models\Country;
use App\Models\PersonalAccessToken;
use App\Models\PresetRoutine;
use App\Models\PresetRoutineProduct;
use App\Models\Product;
use App\Models\ProductConcern;
use App\Models\Routine;
use App\Models\RoutineGoal;
use App\Models\RoutineProduct;
use App\Models\RoutineStep;
use App\Models\SkinType;
use App\Models\SubCategory;
use App\Models\User;
use App\Support\StaticCache;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CookiePolicySeeder;
use Database\Seeders\FixDec07DatabaseStateSeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\RoutineGoalSeeder;
use Database\Seeders\SkinTypeSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Dec07BackendFixesTest extends TestCase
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

    private function createBasicProduct(array $overrides = []): Product
    {
        $brand = $overrides['brand'] ?? Brand::firstOrCreate(
            ['name_en' => 'TestBrand'],
            ['name_ar' => 'تست براند', 'logo' => 'test.png']
        );
        $category = $overrides['category'] ?? Category::firstOrCreate(
            ['name_en' => 'Serum'],
            ['name_ar' => 'سيروم وأمبول', 'image' => 'categories/serum-ampoule.webp']
        );
        $subCategory = $overrides['sub_category'] ?? SubCategory::firstOrCreate(
            ['name_en' => 'Serum', 'category_id' => $category->id],
            ['name_ar' => 'سيروم وأمبول', 'image' => 'serum.webp']
        );

        unset($overrides['brand'], $overrides['category'], $overrides['sub_category']);

        $sku = $overrides['sku'] ?? ('KC' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT));

        return Product::create(array_merge([
            'sku'             => $sku,
            'name_en'         => 'Test Product ' . $sku,
            'name_ar'         => 'منتج ' . $sku,
            'short_name_en'   => 'Test Product ' . $sku,
            'short_name_ar'   => 'منتج ' . $sku,
            'description_en'  => 'Gentle hydrating formula',
            'description_ar'  => 'تركيبة مرطبة لطيفة',
            'ingredients_en'  => 'Water, Glycerin',
            'ingredients_ar'  => 'ماء، جليسرين',
            'how_to_use_en'   => 'Apply daily',
            'how_to_use_ar'   => 'يستخدم يومياً',
            'brand_id'        => $brand->id,
            'category_id'     => $category->id,
            'sub_category_id' => $subCategory->id,
            'price'           => 9.9,
            'stock'           => 25,
            'size'            => '50ml',
            'barcode'         => '880000000' . random_int(100, 999),
            'status'          => 'active',
            'image'           => "products/{$sku}.webp",
        ], $overrides));
    }

    public function test_cookie_policy_endpoint_caches_and_auto_invalidates(): void
    {
        $this->seed(CookiePolicySeeder::class);

        $response = $this->getJson('/api/policies/cookies?lang=ar');
        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'سياسة ملفات الارتباط')
            ->assertJsonCount(4, 'data.content.sections');

        // Verify cache hit: raw DB update without firing Eloquent observer leaves cached value intact
        DB::table('cookie_policies')->update(['title_ar' => 'عنوان مؤقت غير محفوظ']);
        $cachedResponse = $this->getJson('/api/policies/cookies?lang=ar');
        $cachedResponse->assertStatus(200)
            ->assertJsonPath('data.title', 'سياسة ملفات الارتباط');

        // Eloquent update triggers StaticCacheObserver invalidation automatically
        $policy = CookiePolicy::firstOrFail();
        $policy->update(['title_ar' => 'سياسة الكوكيز المحدثة']);

        $refreshed = $this->getJson('/api/policies/cookies?lang=ar');
        $refreshed->assertStatus(200)
            ->assertJsonPath('data.title', 'سياسة الكوكيز المحدثة');
    }

    public function test_product_search_applies_word_boundary_doctor_aliases_and_ranking(): void
    {
        $drAlthea = Brand::create(['name_en' => 'Dr.Althea', 'name_ar' => 'د. ألثيا', 'logo' => 'dr-althea.png']);
        $anua = Brand::create(['name_en' => 'ANUA', 'name_ar' => 'أنوا', 'logo' => 'anua.png']);
        $torriden = Brand::create(['name_en' => 'TORRIDEN', 'name_ar' => 'توريدن', 'logo' => 'torriden.png']);

        $drCream = $this->createBasicProduct([
            'sku'            => 'KC0010',
            'brand'          => $drAlthea,
            'name_en'        => '345 Relief Cream',
            'name_ar'        => 'Dr.Althea 345 Relief Cream',
            'short_name_en'  => '345 Relief Cream',
            'short_name_ar'  => '345 Relief Cream',
            'description_en' => 'Soothing recovery cream',
            'description_ar' => 'كريم مهدئ للبشرة',
        ]);

        $anuaPdrn = $this->createBasicProduct([
            'sku'            => 'KC0001',
            'brand'          => $anua,
            'name_en'        => 'PDRN Hyaluronic Capsule 100 Serum',
            'name_ar'        => 'ANUA PDRN Hyaluronic Capsule 100 Serum',
            'short_name_en'  => 'PDRN Serum',
            'short_name_ar'  => 'PDRN Serum',
            'description_en' => 'Deep hydrating PDRN hydrogel dr soothing complex',
            'description_ar' => 'سيروم مرطب بمكونات PDRN',
        ]);

        $descOnlyNiac = $this->createBasicProduct([
            'sku'            => 'KC0020',
            'brand'          => $torriden,
            'name_en'        => 'DIVE IN Cream',
            'name_ar'        => 'TORRIDEN DIVE IN Cream',
            'short_name_en'  => 'DIVE IN Cream',
            'short_name_ar'  => 'DIVE IN Cream',
            'description_en' => 'Contains niacinamide and hyaluronic acid',
            'description_ar' => 'يحتوي على النياسيناميد والهيالورونيك',
        ]);

        $nameMatchNiac = $this->createBasicProduct([
            'sku'            => 'KC0021',
            'brand'          => $anua,
            'name_en'        => 'Niacinamide 10 TXA 4 Serum',
            'name_ar'        => 'ANUA Niacinamide 10 TXA 4 Serum',
            'short_name_en'  => 'Niacinamide Serum',
            'short_name_ar'  => 'Niacinamide Serum',
            'description_en' => 'Brightening serum',
            'description_ar' => 'سيروم تفتيح',
        ]);

        // "دكتور" must ONLY return Dr.* brand/product matches, NOT ANUA PDRN / hydrating
        $docRes = $this->getJson('/api/products/search?query=' . urlencode('دكتور'));
        $docRes->assertStatus(200);
        $docSkus = collect($docRes->json('data'))->pluck('sku')->all();
        $this->assertSame([$drCream->sku], $docSkus);

        // Multi-word Arabic "د. ألثيا" and "دكتور ألثيا" match ONLY Dr.Althea
        foreach (['د. ألثيا', 'دكتور ألثيا', 'دكتور الثيا', 'dr althea', 'dr.althea', 'dralthea'] as $q) {
            $res = $this->getJson('/api/products/search?query=' . urlencode($q));
            $res->assertStatus(200);
            $skus = collect($res->json('data'))->pluck('sku')->all();
            $this->assertSame([$drCream->sku], $skus, "Failed for query: {$q}");
        }

        // Index endpoint (?search=) must also honor word-bounded doctor search
        $indexRes = $this->getJson('/api/products?search=' . urlencode('د. ألثيا'));
        $indexRes->assertStatus(200);
        $indexSkus = collect($indexRes->json('data'))->pluck('sku')->all();
        $this->assertSame([$drCream->sku], $indexSkus);

        // Name match must rank above description/ingredient match
        $niacRes = $this->getJson('/api/products/search?query=Niacinamide');
        $niacRes->assertStatus(200);
        $niacSkus = collect($niacRes->json('data'))->pluck('sku')->all();
        $this->assertSame([$nameMatchNiac->sku, $descOnlyNiac->sku], $niacSkus);
    }

    public function test_cart_add_bulk_supports_selective_product_ids_with_and_without_routine_id(): void
    {
        $user = User::create([
            'name'     => 'Tester',
            'email'    => 'carttest@example.com',
            'password' => bcrypt('password'),
        ]);

        $skinType = SkinType::create([
            'name_ar' => 'دهنية',
            'name_en' => 'Oily',
            'image'   => 'oily.jpg',
        ]);
        $goal = RoutineGoal::create([
            'name_ar' => 'ترطيب',
            'name_en' => 'Hydration',
        ]);
        $step = RoutineStep::create([
            'name_ar' => 'سيروم',
            'name_en' => 'Serum',
            'order'   => 1,
        ]);

        $p1 = $this->createBasicProduct(['sku' => 'KC9001']);
        $p2 = $this->createBasicProduct(['sku' => 'KC9002']);

        $assessment = Assessment::create([
            'user_id'      => $user->id,
            'skin_type_id' => $skinType->id,
        ]);

        $routine = Routine::create([
            'assessment_id' => $assessment->id,
        ]);

        RoutineProduct::create([
            'routine_id'               => $routine->id,
            'product_id'               => $p1->id,
            'step'                     => 1,
            'replaced_with_product_id' => $p1->id,
            'accepted'                 => true,
        ]);
        RoutineProduct::create([
            'routine_id'               => $routine->id,
            'product_id'               => $p2->id,
            'step'                     => 2,
            'replaced_with_product_id' => $p2->id,
            'accepted'                 => true,
        ]);

        // 1. Passing routine_id + subset product_ids must ONLY add the selected subset
        $subsetRes = $this->postJson('/api/cart/add-bulk', [
            'session_id'  => 'guest-subset',
            'routine_id'  => $routine->id,
            'product_ids' => [$p1->id],
        ]);
        $subsetRes->assertStatus(200);
        $cart1 = Cart::where('session_id', 'guest-subset')->firstOrFail();
        $this->assertSame([$p1->id], $cart1->items()->pluck('product_id')->all());

        // 2. Passing product_ids WITHOUT routine_id succeeds
        $directRes = $this->postJson('/api/cart/add-bulk', [
            'session_id'  => 'guest-direct',
            'product_ids' => [$p2->id],
        ]);
        $directRes->assertStatus(200);
        $cart2 = Cart::where('session_id', 'guest-direct')->firstOrFail();
        $this->assertSame([$p2->id], $cart2->items()->pluck('product_id')->all());

        // 3. Passing routine_id alone still adds full routine
        $fullRes = $this->postJson('/api/cart/add-bulk', [
            'session_id' => 'guest-full',
            'routine_id' => $routine->id,
        ]);
        $fullRes->assertStatus(200);
        $cart3 = Cart::where('session_id', 'guest-full')->firstOrFail();
        $this->assertCount(2, $cart3->items()->get());

        // 4. Passing neither routine_id nor product_ids fails validation
        $this->postJson('/api/cart/add-bulk', ['session_id' => 'guest-empty'])
            ->assertStatus(422);
    }

    public function test_sanctum_token_debounces_frequent_last_used_at_updates(): void
    {
        $this->assertSame(PersonalAccessToken::class, Sanctum::personalAccessTokenModel());

        $user = User::create([
            'name'     => 'Token User',
            'email'    => 'tokentest@example.com',
            'password' => bcrypt('password'),
        ]);

        $newToken = $user->createToken('mobile-app');
        $token = $newToken->accessToken;

        $recent = now()->subMinutes(2)->format('Y-m-d H:i:s');
        DB::table('personal_access_tokens')->where('id', $token->id)->update(['last_used_at' => $recent]);

        $freshToken = PersonalAccessToken::findOrFail($token->id);
        DB::enableQueryLog();
        $freshToken->forceFill(['last_used_at' => now()])->save();
        $queriesWithinWindow = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertCount(0, $queriesWithinWindow, 'Should skip DB write when last_used_at was updated < 5 minutes ago');
        $this->assertSame($recent, DB::table('personal_access_tokens')->where('id', $token->id)->value('last_used_at'));

        // Older than 5 minutes SHOULD persist to DB
        $stale = now()->subMinutes(10)->format('Y-m-d H:i:s');
        DB::table('personal_access_tokens')->where('id', $token->id)->update(['last_used_at' => $stale]);

        $staleToken = PersonalAccessToken::findOrFail($token->id);
        $staleToken->forceFill(['last_used_at' => now()])->save();
        $this->assertNotSame($stale, DB::table('personal_access_tokens')->where('id', $token->id)->value('last_used_at'));
    }

    public function test_categories_include_spot_treatment_without_pagination_truncation(): void
    {
        $this->seed(CategorySeeder::class);

        $res = $this->getJson('/api/categories?lang=ar');
        $res->assertStatus(200);

        $items = $res->json('data');
        $this->assertCount(11, $items);
        $this->assertContains('لصقات وعناية موضعية', collect($items)->pluck('name')->all());
    }

    public function test_location_states_include_all_11_oman_governorates_and_concerns_hide_inactive(): void
    {
        $this->seed(LocationSeeder::class);

        $oman = Country::where('name_en', 'Sultanate of Oman')->firstOrFail();
        $statesRes = $this->getJson("/api/countries/{$oman->id}/states?lang=ar");
        $statesRes->assertStatus(200);

        $stateNames = collect($statesRes->json('data'))->pluck('name')->all();
        $this->assertCount(11, $stateNames);
        foreach (['مسندم', 'البريمي', 'الظاهرة', 'شمال الشرقية', 'جنوب الشرقية', 'الوسطى'] as $gov) {
            $this->assertContains($gov, $stateNames);
        }

        Concern::create([
            'name_ar'   => 'الحبوب والبثور',
            'name_en'   => 'Acne & Blemishes',
            'status'    => 'active',
            'is_chosen' => true,
        ]);
        Concern::create([
            'name_ar'   => 'تقليل الإفرازات الدهنية',
            'name_en'   => 'Sebum Reduction Duplicate',
            'status'    => 'inactive',
            'is_chosen' => false,
        ]);

        $concernsRes = $this->getJson('/api/concerns?lang=ar');
        $concernsRes->assertStatus(200);
        $this->assertCount(1, $concernsRes->json('data'));
    }

    public function test_fix_dec_07_seeder_updates_products_concerns_and_routines_idempotently(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(SkinTypeSeeder::class);
        $this->seed(RoutineGoalSeeder::class);

        // Seed minimal canonical concerns (1..9) + duplicate concern 10 & 11
        foreach ([
            1 => ['الحبوب والبثور', 'Acne & Blemishes'],
            2 => ['المسام والرؤوس السوداء', 'Pores & Blackheads'],
            3 => ['التصبغات وآثار الحبوب', 'Pigmentation & Dark Spots'],
            4 => ['الحساسية والاحمرار', 'Redness & Irritation'],
            5 => ['ضعف حاجز البشرة', 'Skin Barrier'],
            6 => ['الجفاف والترطيب', 'Dryness & Hydration'],
            7 => ['البهتان والإشراقة', 'Dullness & Lack of Glow'],
            8 => ['الخطوط الدقيقة والتجاعيد', 'Wrinkles & Fine Lines'],
            9 => ['العناية بمحيط العين', 'Eye Contour Concerns'],
            10 => ['العناية بالشوائب والمسام', 'Blemish & Pore Care'],
            11 => ['تقليل الإفرازات الدهنية', 'Oil Reduction'],
        ] as $id => [$ar, $en]) {
            Concern::create([
                'id'        => $id,
                'name_ar'   => $ar,
                'name_en'   => $en,
                'status'    => 'active',
                'is_chosen' => $id <= 9,
            ]);
        }

        // Initial Oman with only 5 states
        $oman = Country::create(['name_ar' => 'سلطنة عمان', 'name_en' => 'Sultanate of Oman', 'is_active' => true]);
        $oman->states()->create(['name_ar' => 'مسقط', 'name_en' => 'Muscat', 'is_active' => true]);

        $serumCat = Category::where('name_en', 'Serum')->firstOrFail();

        $patch = $this->createBasicProduct(['sku' => 'KC0153', 'category' => $serumCat]);
        $sunscreen = $this->createBasicProduct(['sku' => 'KC0159', 'role_ar' => 'واقي شمس']);
        $cosrx60 = $this->createBasicProduct(['sku' => 'KC0166', 'ingredients_ar' => 'Water, Glycerin']);
        $anuaBha = $this->createBasicProduct(['sku' => 'KC0259']);
        $newWave = $this->createBasicProduct(['sku' => 'KC0231']);
        $azelaic = $this->createBasicProduct(['sku' => 'KC0002']);
        $menMoist = $this->createBasicProduct(['sku' => 'KC0009']);

        // Link duplicate concern 10 to KC0259 to test non-destructive merge to id=2
        ProductConcern::create(['product_id' => $anuaBha->id, 'concern_id' => 10]);

        $womenAcne = PresetRoutine::create([
            'slug'                        => 'acne',
            'title_ar'                    => 'روتين الحبوب',
            'title_en'                    => 'Acne Routine',
            'subtitle_ar'                 => 'وصف',
            'subtitle_en'                 => 'Sub',
            'description_ar'              => 'وصف',
            'description_en'              => 'Desc',
            'is_for_men'                  => false,
            'is_active'                   => true,
            'benefits_json'               => [],
            'what_it_offers_json'         => [],
            'complementary_products_json' => [],
            'usage_guide_json'            => ['am_steps' => []],
        ]);
        $acneItem = PresetRoutineProduct::create([
            'preset_routine_id' => $womenAcne->id,
            'product_id'        => $azelaic->id,
            'display_order'     => 2,
            'step_name_ar'      => 'السيروم',
            'application_ar'    => 'ابدأ بقطرة إلى قطرتين',
            'starter_guide_ar'  => 'ابدأ بقطرة إلى قطرتين في كل استخدام بعد التونر وقبل المرطب.',
            'starter_guide_en'  => 'Duplicate text',
        ]);

        $womenPigment = PresetRoutine::create([
            'slug'                        => 'pigmentation',
            'title_ar'                    => 'روتين التصبغات',
            'title_en'                    => 'Pigmentation Routine',
            'subtitle_ar'                 => 'وصف',
            'subtitle_en'                 => 'Sub',
            'description_ar'              => 'وصف',
            'description_en'              => 'Desc',
            'is_for_men'                  => false,
            'is_active'                   => true,
            'benefits_json'               => [],
            'what_it_offers_json'         => [],
            'complementary_products_json' => [],
            'usage_guide_json'            => ['am_steps' => []],
        ]);

        $menTightness = PresetRoutine::create([
            'slug'                        => 'tightness',
            'title_ar'                    => 'روتين الشد بعد الغسل',
            'title_en'                    => 'Tightness Routine',
            'subtitle_ar'                 => 'وصف',
            'subtitle_en'                 => 'Sub',
            'description_ar'              => 'وصف',
            'description_en'              => 'Desc',
            'is_for_men'                  => true,
            'is_active'                   => true,
            'benefits_json'               => [],
            'what_it_offers_json'         => [],
            'complementary_products_json' => [],
            'cover_json'                  => ['src' => 'test', 'alt' => 'إيلويوز'],
            'usage_guide_json'            => [],
        ]);
        $menItem = PresetRoutineProduct::create([
            'preset_routine_id' => $menTightness->id,
            'product_id'        => $menMoist->id,
            'display_order'     => 2,
            'step_name_ar'      => 'المرطب',
            'application_ar'    => 'ضع كمية خفيفة من المرطب. | ضع المرطب.',
        ]);

        $originalPigmentId = $womenPigment->id;
        $originalMenId = $menTightness->id;

        // Run twice to ensure full idempotency
        $this->seed(FixDec07DatabaseStateSeeder::class);
        $this->seed(FixDec07DatabaseStateSeeder::class);

        $this->assertSame(1, CookiePolicy::count());
        $this->assertSame(7, $oman->states()->count());

        $spotCategory = Category::where('name_en', 'Spot Treatment')->firstOrFail();
        $this->assertSame($spotCategory->id, $patch->fresh()->category_id);

        $this->assertStringContainsString('SPF50', (string) $sunscreen->fresh()->role_ar);
        $this->assertStringContainsString('PA++++', (string) $sunscreen->fresh()->role_ar);

        $this->assertStringStartsWith(
            'قائمة المكونات المرجعية لنسخة 60 مل المنشورة لدى الشركة.',
            (string) $cosrx60->fresh()->ingredients_ar
        );

        $bhaFresh = $anuaBha->fresh();
        $this->assertStringContainsString('دون فرك. تجنب', (string) $bhaFresh->how_to_use_ar);
        $this->assertGreaterThan(0, $bhaFresh->skinTypes()->count());
        $this->assertTrue($bhaFresh->concerns()->where('concern_id', 2)->exists());

        $newWaveFresh = $newWave->fresh();
        $this->assertGreaterThanOrEqual(4, $newWaveFresh->skinTypes()->count());
        $this->assertGreaterThan(0, $newWaveFresh->concerns()->count());

        // Duplicates merged to id=2 & marked inactive
        $this->assertSame('inactive', Concern::findOrFail(10)->status);
        $this->assertSame('inactive', Concern::findOrFail(11)->status);

        // Routine IDs preserved
        $this->assertSame($originalPigmentId, $womenPigment->fresh()->id);
        $this->assertSame($originalMenId, $menTightness->fresh()->id);

        $pigmentGuide = $womenPigment->fresh()->usage_guide_json;
        $variantIds = collect($pigmentGuide['pm_variants'] ?? [])->pluck('id')->all();
        $this->assertSame(['retino', 'mask'], $variantIds);
        $retinoNote = collect($pigmentGuide['pm_variants'] ?? [])->firstWhere('id', 'retino')['note'] ?? '';
        $this->assertStringContainsString('النياسيناميد', $retinoNote);
        $this->assertStringNotContainsString('فيتامين C', $retinoNote);

        $this->assertNull($acneItem->fresh()->starter_guide_ar);

        $menFresh = $menTightness->fresh();
        $this->assertStringContainsString('أنوا 3 سيراميد', $menFresh->cover_json['alt'] ?? '');
        $this->assertStringNotContainsString('|', (string) $menItem->fresh()->application_ar);
        $this->assertStringContainsString('صباحًا:', (string) $menItem->fresh()->application_ar);
    }
}
