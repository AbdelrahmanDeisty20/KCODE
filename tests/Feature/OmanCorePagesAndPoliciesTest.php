<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\State;
use App\Models\SubCategory;
use App\Services\OrderService;
use App\Support\StaticCache;
use Database\Seeders\FaqSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PrivacyPolicySeeder;
use Database\Seeders\ReturnPolicySeeder;
use Database\Seeders\ShippingPolicySeeder;
use Database\Seeders\SyncOmanCorePagesAndPoliciesSeeder;
use Database\Seeders\TermsOfUseSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OmanCorePagesAndPoliciesTest extends TestCase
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

    public function test_contact_api_accepts_new_structured_payload_without_phone_and_legacy_payload(): void
    {
        $productRes = $this->withHeaders(['Accept-Language' => 'en'])
            ->postJson('/api/contact', [
                'topic'   => 'product',
                'title'   => 'Ask about a product',
                'email'   => 'buyer@example.com',
                'message' => 'Compare Dr.Althea 345 cream and serum.',
                'products' => [
                    ['sku' => 'KC0089', 'name' => '345 Relief Cream', 'brand' => 'Dr.Althea', 'size' => '50 mL'],
                    ['sku' => 'KC0238', 'name' => '345 Relief Serum', 'brand' => 'Dr.Althea', 'size' => '30 mL'],
                ],
            ]);

        $productRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.topic', 'product')
            ->assertJsonPath('data.phone', null)
            ->assertJsonCount(2, 'data.products');

        $routineRes = $this->postJson('/api/contact', [
            'topic'   => 'routine',
            'title'   => 'Ask about a routine',
            'email'   => 'routine@example.com',
            'message' => 'Should I apply toner before serum?',
            'routine' => ['id' => '235', 'title' => 'Everyday glow & balance'],
        ]);

        $routineRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.routine.id', '235');

        $returnRes = $this->postJson('/api/contact', [
            'topic'   => 'return',
            'title'   => 'Return or exchange details',
            'email'   => 'returns@example.com',
            'message' => 'Pump is broken on arrival.',
            'order'   => 'KCODE-20261220-AB12',
        ]);

        $returnRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.order_reference', 'KCODE-20261220-AB12');

        $legacyRes = $this->postJson('/api/contact', [
            'title'   => 'Legacy support',
            'message' => 'Need help.',
            'phone'   => '91234567',
            'email'   => 'legacy@example.com',
        ]);

        $legacyRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.topic', 'other')
            ->assertJsonPath('data.phone', '91234567');
    }

    public function test_cookie_consent_endpoints_persist_revisions_and_withdrawals(): void
    {
        $this->getJson('/api/cookie-consent?revision=1')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data', null);

        $saveRes = $this->postJson('/api/cookie-consent', [
            'revision' => '1',
            'history'  => true,
            'speed'    => false,
            'locale'   => 'en',
        ]);

        $saveRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.revision', '1')
            ->assertJsonPath('data.history', true)
            ->assertJsonPath('data.speed', false)
            ->assertJsonPath('data.locale', 'en');

        $token = $saveRes->json('data.consent_token');
        $this->assertNotEmpty($token);
        $this->assertNotEmpty($saveRes->json('data.expiresAt'));

        $this->withHeaders(['X-Consent-Token' => $token])
            ->getJson('/api/cookie-consent?revision=1')
            ->assertOk()
            ->assertJsonPath('data.history', true)
            ->assertJsonPath('data.speed', false);

        // Revision bump invalidates old stored decision
        $this->withHeaders(['X-Consent-Token' => $token])
            ->getJson('/api/cookie-consent?revision=2')
            ->assertOk()
            ->assertJsonPath('data', null);

        // Explicit withdrawal flips both off and keeps withdrawnAt
        $withdrawRes = $this->withHeaders(['X-Consent-Token' => $token])
            ->deleteJson('/api/cookie-consent', ['revision' => '1']);

        $withdrawRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.history', false)
            ->assertJsonPath('data.speed', false);
        $this->assertNotEmpty($withdrawRes->json('data.withdrawnAt'));

        // Frontend may also omit speed completely now that only history is active
        $omitSpeedRes = $this->postJson('/api/cookie-consent', [
            'revision' => '1',
            'history'  => true,
            'locale'   => 'ar',
        ]);

        $omitSpeedRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.history', true)
            ->assertJsonPath('data.speed', false);
    }

    public function test_oman_core_seeder_checkout_shipping_stockout_protection_and_disabled_coupons(): void
    {
        Mail::fake();

        $country = Country::create(['name_ar' => 'سلطنة عُمان', 'name_en' => 'Sultanate of Oman', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name_ar' => 'مسقط', 'name_en' => 'Muscat', 'is_active' => true]);
        $city = City::create([
            'country_id'   => $country->id,
            'state_id'     => $state->id,
            'name_ar'      => 'السيب',
            'name_en'      => 'Seeb',
            'shipping_fee' => 3.000,
            'is_active'    => true,
        ]);

        // Seed legacy tables + run Oman Batch 1 seeder twice to confirm full idempotency
        $this->seed(FaqSeeder::class);
        $this->seed(ShippingPolicySeeder::class);
        $this->seed(ReturnPolicySeeder::class);
        $this->seed(PrivacyPolicySeeder::class);
        $this->seed(TermsOfUseSeeder::class);
        $this->seed(PageSeeder::class);

        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);
        $this->seed(SyncOmanCorePagesAndPoliciesSeeder::class);

        $this->assertSame(1.85, (float) $city->fresh()->shipping_fee);

        // 1. FAQs: 18 items, 5 featured, topics, actions, terms
        $faqsEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/faqs')->assertOk()->json('data');
        $this->assertCount(18, $faqsEn);
        $this->assertSame('arrival', $faqsEn[0]['slug']);
        $this->assertStringContainsString('24–48 hours', $faqsEn[0]['answer']);
        $this->assertNotEmpty($faqsEn[0]['actions']);
        $this->assertNotEmpty($faqsEn[0]['terms']);

        $featuredEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/faqs?featured=1')->assertOk()->json('data');
        $this->assertCount(5, $featuredEn);

        $ordersAr = $this->withHeaders(['Accept-Language' => 'ar'])->getJson('/api/faqs?topic=orders')->assertOk()->json('data');
        $this->assertCount(6, $ordersAr);
        $this->assertSame('orders', $ordersAr[0]['topic']);

        // 2. Policies & About Us
        $shipEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/policies/shipping')->assertOk()->json('data');
        $shipJson = json_encode($shipEn, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('1.850', $shipJson);
        $this->assertStringContainsString('24–48 hours', $shipJson);

        $retEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/policies/return')->assertOk()->json('data');
        $retJson = json_encode($retEn, JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('7 days', $retJson);
        $this->assertStringContainsString('15 days', $retJson);
        $this->assertStringNotContainsString('48 hours', $retJson);

        foreach (['/api/policies/privacy', '/api/policies/terms', '/api/policies/cookies'] as $policyUrl) {
            foreach (['en', 'ar'] as $locale) {
                $res = $this->withHeaders(['Accept-Language' => $locale])->getJson($policyUrl)->assertOk()->json('data');
                $this->assertFalse((bool) ($res['content']['publish_approved'] ?? true), "{$policyUrl} [{$locale}]");
                $this->assertNotEmpty($res['content']['sections'] ?? [], "{$policyUrl} [{$locale}]");

                $serialized = json_encode($res, JSON_UNESCAPED_UNICODE);
                $this->assertStringNotContainsStringIgnoringCase('page speed', $serialized, "{$policyUrl} [{$locale}]");
                $this->assertStringNotContainsString('سرعة تحميل', $serialized, "{$policyUrl} [{$locale}]");
                $this->assertStringNotContainsString('سرعة الصفحات', $serialized, "{$policyUrl} [{$locale}]");
            }
        }

        $cookiesEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/policies/cookies')->assertOk()->json('data');
        $this->assertCount(1, $cookiesEn['content']['optional_purposes'] ?? []);
        $this->assertSame('history', $cookiesEn['content']['optional_purposes'][0]['id'] ?? null);

        foreach (['en', 'ar'] as $locale) {
            $termsData = $this->withHeaders(['Accept-Language' => $locale])->getJson('/api/policies/terms')->assertOk()->json('data');
            $this->assertSame('2026-12-18', $termsData['content']['version'] ?? null);
            $this->assertSame('2026-12-18', $termsData['content']['effective_version'] ?? null);
        }

        $aboutEn = $this->withHeaders(['Accept-Language' => 'en'])->getJson('/api/pages/about')->assertOk()->json('data');
        $this->assertSame('About Us', $aboutEn['sections']['hero_badge']['value'] ?? null);
        $this->assertStringContainsString('KOR CODE COSMETICS', $aboutEn['sections']['operator_notice']['value'] ?? '');

        // 3. Coupons disabled at launch
        $brand = Brand::create(['name_en' => 'ANUA', 'name_ar' => 'أنوا']);
        $cat = Category::create(['name_en' => 'Cleansers', 'name_ar' => 'غسول']);
        $sub = SubCategory::create(['name_en' => 'Cleanser', 'name_ar' => 'غسول', 'category_id' => $cat->id]);

        $pA = Product::create([
            'sku' => 'KC0101', 'name_en' => 'Product A', 'name_ar' => 'منتج أ',
            'short_name_en' => 'Prod A', 'short_name_ar' => 'أ',
            'description_en' => 'Desc A', 'description_ar' => 'وصف أ',
            'ingredients_en' => 'Water', 'ingredients_ar' => 'ماء',
            'how_to_use_en' => 'Apply', 'how_to_use_ar' => 'ضعه',
            'brand_id' => $brand->id, 'category_id' => $cat->id, 'sub_category_id' => $sub->id,
            'price' => 15.000, 'stock' => 20, 'status' => 'active',
        ]);
        $pB = Product::create([
            'sku' => 'KC0102', 'name_en' => 'Product B', 'name_ar' => 'منتج ب',
            'short_name_en' => 'Prod B', 'short_name_ar' => 'ب',
            'description_en' => 'Desc B', 'description_ar' => 'وصف ب',
            'ingredients_en' => 'Water', 'ingredients_ar' => 'ماء',
            'how_to_use_en' => 'Apply', 'how_to_use_ar' => 'ضعه',
            'brand_id' => $brand->id, 'category_id' => $cat->id, 'sub_category_id' => $sub->id,
            'price' => 12.000, 'stock' => 20, 'status' => 'active',
        ]);

        Coupon::create([
            'code' => 'KCODE10', 'title_ar' => 'خصم', 'title_en' => '10% OFF',
            'discount_type' => 'percentage', 'discount_value' => 10,
            'is_active' => true, 'is_general' => true,
        ]);

        $this->assertNull($pA->fresh()->promo_coupon);
        $this->postJson('/api/coupons/apply', ['code' => 'KCODE10', 'order_amount' => 30])->assertStatus(422);
        $this->getJson('/api/coupons/general')->assertStatus(404);

        // 4. Checkout under 25 OMR applies 1.850 OMR shipping & saves terms_version
        $cartUnder = Cart::create(['session_id' => 'sess-under-25']);
        CartItem::create([
            'cart_id' => $cartUnder->id, 'product_id' => $pA->id,
            'quantity' => 1, 'unit_price' => 15.000, 'discount_amount' => 0, 'total_price' => 15.000,
        ]);

        $underRes = $this->postJson('/api/checkout', [
            'session_id'     => 'sess-under-25',
            'user_name'      => 'Salim',
            'user_phone'     => '91112222',
            'user_email'     => 'salim@example.com',
            'country_id'     => $country->id,
            'state_id'       => $state->id,
            'city_id'        => $city->id,
            'address'        => 'Seeb',
            'payment_method' => 'cash',
            'terms_version'  => 'om-2026-12-18',
            'terms_accepted' => true,
        ]);

        $underRes->assertCreated()
            ->assertJsonPath('data.shipping_fee', 1.85)
            ->assertJsonPath('data.free_shipping_locked', false)
            ->assertJsonPath('data.total', 16.85)
            ->assertJsonPath('data.terms_version', 'om-2026-12-18');
        $this->assertNotEmpty($underRes->json('data.terms_accepted_at'));

        // 5. Checkout >= 25 OMR gets FREE shipping (0) + free_shipping_locked = true;
        // if item B goes out of stock before dispatch, shipping stays 0 even below 25 OMR!
        $cartOver = Cart::create(['session_id' => 'sess-over-25']);
        CartItem::create([
            'cart_id' => $cartOver->id, 'product_id' => $pA->id,
            'quantity' => 1, 'unit_price' => 15.000, 'discount_amount' => 0, 'total_price' => 15.000,
        ]);
        CartItem::create([
            'cart_id' => $cartOver->id, 'product_id' => $pB->id,
            'quantity' => 1, 'unit_price' => 12.000, 'discount_amount' => 0, 'total_price' => 12.000,
        ]);

        $overRes = $this->postJson('/api/checkout', [
            'session_id'     => 'sess-over-25',
            'user_name'      => 'Amina',
            'user_phone'     => '92223333',
            'user_email'     => 'amina@example.com',
            'country_id'     => $country->id,
            'state_id'       => $state->id,
            'city_id'        => $city->id,
            'address'        => 'Seeb',
            'payment_method' => 'cash',
            'terms_version'  => 'om-2026-12-18',
            'terms_accepted' => true,
        ]);

        $overRes->assertCreated();
        $this->assertSame(0.0, (float) $overRes->json('data.shipping_fee'));
        $this->assertTrue((bool) $overRes->json('data.free_shipping_locked'));
        $this->assertSame(27.0, (float) $overRes->json('data.total'));

        $orderModel = \App\Models\Order::with('items')->findOrFail($overRes->json('data.id'));
        $itemB = $orderModel->items->firstWhere('product_id', $pB->id);

        $adjustedOrder = app(OrderService::class)->applyStoreStockoutAdjustment(
            $orderModel,
            [$itemB->id => 0],
            'ship_available_refund_missing'
        );

        $this->assertSame(15.0, (float) $adjustedOrder->subtotal);
        $this->assertTrue((bool) $adjustedOrder->free_shipping_locked);
        $this->assertSame(0.0, (float) $adjustedOrder->shipping_fee);
        $this->assertSame(15.0, (float) $adjustedOrder->total);
        $this->assertSame('ship_available_refund_missing', $adjustedOrder->stockout_resolution);
    }
}
