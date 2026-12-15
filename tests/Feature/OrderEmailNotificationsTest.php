<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\State;
use App\Models\SubCategory;
use App\Models\User;
use App\Models\UserFcmToken;
use App\Services\CheckoutService;
use App\Support\StaticCache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderEmailNotificationsTest extends TestCase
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

    public function test_checkout_sends_order_confirmation_email_with_persisted_items_after_commit(): void
    {
        Mail::fake();
        app()->setLocale('ar');

        Setting::create([
            'key_ar'   => 'عملة المتجر',
            'key_en'   => 'currency_symbol',
            'value_ar' => 'ر.ع',
            'value_en' => 'OMR',
        ]);

        $brand = Brand::create(['name_en' => 'ANUA', 'name_ar' => 'أنوا', 'logo' => 'anua.png']);
        $category = Category::create(['name_en' => 'Toner', 'name_ar' => 'تونر', 'image' => 'categories/toner.webp']);
        $subCategory = SubCategory::create(['name_en' => 'Toner', 'name_ar' => 'تونر', 'category_id' => $category->id, 'image' => 'toner.webp']);

        $product = Product::create([
            'sku'             => 'KC0259',
            'name_en'         => 'BHA 2% Gentle Exfoliating Toner',
            'name_ar'         => 'ANUA BHA 2% Gentle Exfoliating Toner',
            'short_name_en'   => 'BHA 2% Toner',
            'short_name_ar'   => 'ANUA BHA 2% Toner',
            'description_en'  => 'Exfoliating toner',
            'description_ar'  => 'تونر مقشر لطيف',
            'ingredients_en'  => 'Water, Salicylic Acid',
            'ingredients_ar'  => 'ماء، ساليسيليك أسيد',
            'how_to_use_en'   => 'Apply in evening',
            'how_to_use_ar'   => 'يستخدم مساءً',
            'brand_id'        => $brand->id,
            'category_id'     => $category->id,
            'sub_category_id' => $subCategory->id,
            'price'           => 12.00,
            'stock'           => 20,
            'size'            => '150ml',
            'barcode'         => '8809640734519',
            'status'          => 'active',
            'image'           => 'products/KC0259.webp',
        ]);

        $country = Country::create(['name_ar' => 'سلطنة عمان', 'name_en' => 'Sultanate of Oman', 'is_active' => true]);
        $state = State::create(['country_id' => $country->id, 'name_ar' => 'مسقط', 'name_en' => 'Muscat', 'is_active' => true]);
        $city = City::create([
            'country_id'   => $country->id,
            'state_id'     => $state->id,
            'name_ar'      => 'السيب',
            'name_en'      => 'Seeb',
            'shipping_fee' => 1.50,
            'is_active'    => true,
        ]);

        $cart = Cart::create(['session_id' => 'guest-checkout-email']);
        CartItem::create([
            'cart_id'         => $cart->id,
            'product_id'      => $product->id,
            'quantity'        => 2,
            'unit_price'      => 12.00,
            'discount_amount' => 0.00,
            'total_price'     => 24.00,
        ]);

        $result = app(CheckoutService::class)->processCashCheckout([
            'session_id'     => 'guest-checkout-email',
            'user_name'      => 'سالم المقبالي',
            'user_phone'     => '91234567',
            'user_email'     => 'guest.buyer@example.com',
            'country_id'     => $country->id,
            'state_id'       => $state->id,
            'city_id'        => $city->id,
            'address'        => 'المعبيلة الجنوبية',
            'payment_method' => 'cash',
        ]);

        $this->assertTrue($result['status']);
        $order = $result['data'];

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) use ($order) {
            $rendered = $mail->locale('ar')->render();

            return $mail->hasTo('guest.buyer@example.com')
                && $mail->order->id === $order->id
                && str_contains($rendered, (string) $order->order_number)
                && str_contains($rendered, 'ANUA BHA 2% Gentle Exfoliating Toner')
                && str_contains($rendered, '25.50');
        });
    }

    public function test_order_status_change_sends_email_to_customer_and_guest_without_browser_push(): void
    {
        Mail::fake();
        Http::fake();

        User::create([
            'name'     => 'Store Admin',
            'email'    => 'admin@kcode.com',
            'password' => bcrypt('password'),
            'type'     => 'admin',
        ]);

        $user = User::create([
            'name'     => 'Registered Customer',
            'email'    => 'registered@kcode.com',
            'password' => bcrypt('password'),
            'type'     => 'customer',
        ]);

        UserFcmToken::create([
            'user_id'   => $user->id,
            'token'     => 'customer-old-browser-token',
            'device_id' => 'cust-dev-1',
        ]);

        // Registered user order without explicit user_email falls back to $user->email
        $registeredOrder = Order::create([
            'order_number'   => 'ORD-EMAIL-101',
            'user_id'        => $user->id,
            'user_name'      => 'نورة الحارثي',
            'user_phone'     => '92345678',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'order_status'   => 'pending',
            'subtotal'       => 15.00,
            'discount_amount'=> 0.00,
            'shipping_fee'   => 1.50,
            'total'          => 16.50,
        ]);

        // Guest order with explicit user_email
        $guestOrder = Order::create([
            'order_number'   => 'ORD-EMAIL-102',
            'user_name'      => 'Guest Shopper',
            'user_phone'     => '93334444',
            'user_email'     => 'guest@kcode.com',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'order_status'   => 'pending',
            'subtotal'       => 20.00,
            'discount_amount'=> 0.00,
            'shipping_fee'   => 0.00,
            'total'          => 20.00,
        ]);

        Mail::assertSent(OrderConfirmationMail::class, 2);

        // Non-status update must NOT send status update email
        $registeredOrder->update(['notes' => 'Call before delivery']);
        Mail::assertNotSent(OrderStatusUpdatedMail::class);

        // Updating order_status to accepted triggers bilingual status update email without customer FCM push
        app()->setLocale('en');
        $registeredOrder->update(['order_status' => 'accepted']);
        $guestOrder->update(['order_status' => 'delivered']);

        Mail::assertSent(OrderStatusUpdatedMail::class, function (OrderStatusUpdatedMail $mail) use ($registeredOrder) {
            $rendered = $mail->locale('en')->render();

            return $mail->hasTo('registered@kcode.com')
                && $mail->order->id === $registeredOrder->id
                && $mail->previousStatus === 'pending'
                && $mail->newStatus === 'accepted'
                && str_contains($rendered, 'ORD-EMAIL-101')
                && str_contains($rendered, 'Accepted');
        });

        Mail::assertSent(OrderStatusUpdatedMail::class, function (OrderStatusUpdatedMail $mail) use ($guestOrder) {
            $rendered = $mail->locale('ar')->render();

            return $mail->hasTo('guest@kcode.com')
                && $mail->order->id === $guestOrder->id
                && $mail->newStatus === 'delivered'
                && str_contains($rendered, 'ORD-EMAIL-102')
                && str_contains($rendered, 'تم التسليم');
        });

        Http::assertNothingSent();
    }

    public function test_order_without_email_does_not_fail_or_send_mail(): void
    {
        Mail::fake();

        $order = Order::create([
            'order_number'   => 'ORD-NOEMAIL-01',
            'user_name'      => 'Walk-in Guest',
            'user_phone'     => '94445555',
            'payment_method' => 'cash',
            'payment_status' => 'pending',
            'order_status'   => 'pending',
            'subtotal'       => 10.00,
            'discount_amount'=> 0.00,
            'shipping_fee'   => 0.00,
            'total'          => 10.00,
        ]);

        $order->update(['order_status' => 'cancelled']);

        Mail::assertNothingSent();
    }
}
