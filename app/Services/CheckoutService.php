<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\Country;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CheckoutService
{
    /**
     * Process Cash on Delivery (COD) Checkout.
     */
    public function processCashCheckout(array $data, ?int $userId = null): array
    {
        try {
            $sessionId  = $data['session_id'] ?? null;
            $addressId  = isset($data['address_id']) ? (int) $data['address_id'] : null;
            $couponCode = $data['coupon_code'] ?? null;
            $notes      = $data['notes'] ?? null;

            $user = $userId ? User::find($userId) : null;
            $userName  = $data['user_name'] ?? ($user ? $user->name : 'عميل KCODE');
            $phone     = $data['user_phone'] ?? $data['phone'] ?? ($user ? $user->phone : null);
            $userEmail = $data['user_email'] ?? $data['email'] ?? ($user ? $user->email : null);

            $addressResult = $this->resolveCheckoutAddress($addressId, $userId);
            if (!$addressResult['status']) {
                return $addressResult;
            }
            $address = $addressResult['address'];

            $cartResult = $this->resolveCheckoutCart($userId, $sessionId);
            if (!$cartResult['status']) {
                return $cartResult;
            }
            $cart = $cartResult['cart'];
            $cartItems = $cartResult['items'];

            $lang = request()->header('lang') ?? app()->getLocale();

            return DB::transaction(function () use (
                $cart,
                $cartItems,
                $address,
                $userId,
                $couponCode,
                $notes,
                $userName,
                $phone,
                $userEmail,
                $data,
                $lang
            ) {
                $itemsResult = $this->validateStockAndBuildOrderItems($cartItems, $lang);
                if (!$itemsResult['status']) {
                    return $itemsResult;
                }
                $subtotal = $itemsResult['subtotal'];
                $orderItemsData = $itemsResult['items'];

                $couponResult = $this->calculateCouponDiscount($couponCode, $subtotal, $userId);
                if (!$couponResult['status']) {
                    return $couponResult;
                }
                $discountAmount = $couponResult['discount_amount'];
                $coupon = $couponResult['coupon'];

                $shipping = $this->resolveShippingFee($subtotal, $address, $data);
                $shippingFee = $shipping['fee'];
                $freeShippingLocked = $shipping['free_locked'];
                $finalTotal = max(0.000, round($subtotal - $discountAmount + $shippingFee, 3));

                $shippingSnapshot = $this->buildShippingAddressSnapshot(
                    $address,
                    $data,
                    $userName,
                    $phone,
                    $userEmail,
                    $notes
                );

                $order = $this->createOrderRecord(
                    $userId,
                    $userName,
                    $phone,
                    $userEmail,
                    $address,
                    $shippingSnapshot,
                    $data,
                    $subtotal,
                    $discountAmount,
                    $shippingFee,
                    $freeShippingLocked,
                    $finalTotal,
                    $couponCode,
                    $notes
                );

                $this->finalizeOrderItemsAndPostEffects($order, $orderItemsData, $coupon, $cart, $userId, $finalTotal);

                return [
                    'status'  => true,
                    'message' => __('messages.order_placed_successfully'),
                    'data'    => $order->load(['items.product.brand', 'address']),
                ];
            });
        } catch (\Exception $e) {
            Log::error('Error processing cash checkout: ' . $e->getMessage());
            return [
                'status'  => false,
                'message' => $e->getMessage(),
                'code'    => 500,
            ];
        }
    }

    /**
     * Validate and load an optional saved address owned by the user.
     */
    private function resolveCheckoutAddress(?int $addressId, ?int $userId): array
    {
        if (empty($addressId)) {
            return ['status' => true, 'address' => null];
        }

        $address = Address::with(['country', 'state', 'city'])->find($addressId);
        if (!$address) {
            return [
                'status'  => false,
                'message' => __('messages.invalid_address'),
                'code'    => 422,
            ];
        }

        if ($userId && $address->user_id !== $userId) {
            return [
                'status'  => false,
                'message' => __('messages.invalid_address'),
                'code'    => 403,
            ];
        }

        return ['status' => true, 'address' => $address];
    }

    /**
     * Resolve the active cart and ensure it contains at least one item.
     */
    private function resolveCheckoutCart(?int $userId, ?string $sessionId): array
    {
        $cart = $userId ? Cart::where('user_id', $userId)->first() : null;
        if (!$cart && !empty($sessionId)) {
            $cart = Cart::where('session_id', $sessionId)->first();
        }

        if (!$cart) {
            return [
                'status'  => false,
                'message' => __('messages.cart_not_found'),
                'code'    => 404,
            ];
        }

        $cartItems = CartItem::where('cart_id', $cart->id)->get();
        if ($cartItems->isEmpty()) {
            return [
                'status'  => false,
                'message' => __('messages.cart_is_empty'),
                'code'    => 400,
            ];
        }

        return ['status' => true, 'cart' => $cart, 'items' => $cartItems];
    }

    /**
     * Lock ordered products, verify stock, and compute line-item totals.
     */
    private function validateStockAndBuildOrderItems($cartItems, string $lang): array
    {
        $productIds = $cartItems->pluck('product_id')->toArray();
        $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

        $subtotal = 0.00;
        $orderItemsData = [];

        foreach ($cartItems as $item) {
            $product = $products->get($item->product_id);
            if (!$product) {
                return [
                    'status'  => false,
                    'message' => __('messages.product_not_found'),
                    'code'    => 404,
                ];
            }

            $productName = $lang === 'ar' ? $product->name_ar : $product->name_en;

            if ($product->stock <= 0) {
                return [
                    'status'  => false,
                    'message' => __('messages.product_out_of_stock', ['name' => $productName]),
                    'code'    => 422,
                ];
            }

            if ($item->quantity > $product->stock) {
                return [
                    'status'  => false,
                    'message' => __('messages.product_stock_insufficient', [
                        'name'  => $productName,
                        'stock' => $product->stock,
                    ]),
                    'code'    => 422,
                ];
            }

            $unitPrice = (float) ($item->unit_price > 0 ? $item->unit_price : ($product->price_after_discount ?: $product->price));
            $itemTotalPrice = (float) ($item->total_price > 0 ? $item->total_price : ($unitPrice * $item->quantity));
            $subtotal += $itemTotalPrice;

            $orderItemsData[] = [
                'product'         => $product,
                'product_id'      => $product->id,
                'product_name'    => $productName,
                'quantity'        => $item->quantity,
                'unit_price'      => $unitPrice,
                'discount_amount' => (float) ($item->discount_amount ?? 0.00),
                'total_price'     => $itemTotalPrice,
            ];
        }

        return [
            'status'   => true,
            'subtotal' => $subtotal,
            'items'    => $orderItemsData,
        ];
    }

    /**
     * Validate and calculate optional coupon discount against the cart subtotal.
     */
    private function calculateCouponDiscount(?string $couponCode, float $subtotal, ?int $userId): array
    {
        if (empty($couponCode)) {
            return ['status' => true, 'discount_amount' => 0.000, 'coupon' => null];
        }

        if (!CouponService::isCouponCodesEnabled()) {
            return [
                'status'  => false,
                'message' => __('messages.coupons_disabled'),
                'code'    => 422,
            ];
        }

        $couponResult = (new CouponService())->applyCoupon($couponCode, $subtotal, $userId);
        if (!$couponResult['status']) {
            return [
                'status'  => false,
                'message' => $couponResult['message'],
                'code'    => 422,
            ];
        }

        return [
            'status'          => true,
            'discount_amount' => (float) $couponResult['data']['discount_amount'],
            'coupon'          => $couponResult['data']['coupon'] ?? null,
        ];
    }

    /**
     * Calculate shipping fee in OMR (free when subtotal reaches configured threshold).
     *
     * @return array{fee: float, free_locked: bool}
     */
    private function resolveShippingFee(float $subtotal, ?Address $address, array $data): array
    {
        $minSetting = Setting::where('key_en', 'free_shipping_min_amount')->first();
        $freeShippingThreshold = $minSetting
            ? (float) ($minSetting->value_en ?? $minSetting->value_ar ?? 25.000)
            : 25.000;

        if ($subtotal >= $freeShippingThreshold) {
            return ['fee' => 0.000, 'free_locked' => true];
        }

        $shippingFee = (float) Setting::get('default_shipping_fee_omr', 0.000);
        if ($address && $address->city && $address->city->shipping_fee !== null) {
            $shippingFee = (float) $address->city->shipping_fee;
        } elseif (!empty($data['city_id'])) {
            $cityObj = City::find($data['city_id']);
            if ($cityObj && $cityObj->shipping_fee !== null) {
                $shippingFee = (float) $cityObj->shipping_fee;
            }
        }

        return ['fee' => $shippingFee, 'free_locked' => false];
    }

    /**
     * Build immutable shipping address snapshot stored on the order.
     */
    private function buildShippingAddressSnapshot(
        ?Address $address,
        array $data,
        string $userName,
        ?string $phone,
        ?string $userEmail,
        ?string $notes
    ): array {
        if ($address) {
            return [
                'user_name'   => $userName,
                'user_phone'  => $phone ?? $address->phone,
                'user_email'  => $userEmail,
                'title'       => $address->title,
                'address'     => $address->address,
                'street'      => $data['street'] ?? $address->address,
                'building_no' => $data['building_no'] ?? null,
                'city'        => $address->city ? $address->city->name : null,
                'state'       => $address->state ? $address->state->name : null,
                'country'     => $address->country ? $address->country->name : null,
                'country_id'  => $address->country_id,
                'state_id'    => $address->state_id,
                'city_id'     => $address->city_id,
                'notes'       => $notes,
            ];
        }

        $country = !empty($data['country_id']) ? Country::find($data['country_id']) : null;
        $state   = !empty($data['state_id']) ? State::find($data['state_id']) : null;
        $city    = !empty($data['city_id']) ? City::find($data['city_id']) : null;

        return [
            'user_name'  => $userName,
            'user_phone' => $phone,
            'user_email' => $userEmail,
            'address'    => $data['address'] ?? $data['street'] ?? null,
            'city'       => $city ? $city->name : null,
            'state'      => $state ? $state->name : null,
            'country'    => $country ? $country->name : null,
            'notes'      => $notes,
        ];
    }

    /**
     * Persist the Order record with legal terms acceptance and delivery estimates.
     */
    private function createOrderRecord(
        ?int $userId,
        string $userName,
        ?string $phone,
        ?string $userEmail,
        ?Address $address,
        array $shippingSnapshot,
        array $data,
        float $subtotal,
        float $discountAmount,
        float $shippingFee,
        bool $freeShippingLocked,
        float $finalTotal,
        ?string $couponCode,
        ?string $notes
    ): Order {
        $termsVersion = trim((string) ($data['terms_version'] ?? Setting::get('terms_legal_version', '') ?? ''));
        $termsAcceptedAt = ($termsVersion !== '' || !empty($data['terms_accepted'])) ? now() : null;

        $orderPayload = [
            'order_number'         => 'KCODE-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
            'user_id'              => $userId,
            'user_name'            => $userName,
            'user_phone'           => $phone,
            'user_email'           => $userEmail,
            'address_id'           => $address ? $address->id : null,
            'shipping_address'     => $shippingSnapshot,
            'payment_method'       => $data['payment_method'] ?? 'cash',
            'payment_status'       => 'pending',
            'order_status'         => 'pending',
            'subtotal'             => round($subtotal, 3),
            'discount_amount'      => round($discountAmount, 3),
            'shipping_fee'         => round($shippingFee, 3),
            'free_shipping_locked' => $freeShippingLocked,
            'total'                => $finalTotal,
            'coupon_code'          => $couponCode,
            'notes'                => $notes,
            'terms_version'        => $termsVersion !== '' ? $termsVersion : null,
            'terms_accepted_at'    => $termsAcceptedAt,
        ];

        if (Schema::hasColumn('orders', 'estimated_delivery_ar')) {
            $customDelivery = trim((string) ($data['estimated_delivery'] ?? ''));
            $orderPayload['estimated_delivery_ar'] = $customDelivery !== '' ? $customDelivery : Order::estimatedDeliveryLabel('ar');
            $orderPayload['estimated_delivery_en'] = $customDelivery !== '' ? $customDelivery : Order::estimatedDeliveryLabel('en');
        }

        return Order::create($orderPayload);
    }

    /**
     * Save order items, adjust stock/sales, track coupon & loyalty points, and clear cart.
     */
    private function finalizeOrderItemsAndPostEffects(
        Order $order,
        array $orderItemsData,
        $coupon,
        Cart $cart,
        ?int $userId,
        float $finalTotal
    ): void {
        foreach ($orderItemsData as $itemData) {
            OrderItem::create([
                'order_id'        => $order->id,
                'product_id'      => $itemData['product_id'],
                'product_name'    => $itemData['product_name'],
                'quantity'        => $itemData['quantity'],
                'unit_price'      => $itemData['unit_price'],
                'discount_amount' => $itemData['discount_amount'],
                'total_price'     => $itemData['total_price'],
            ]);

            /** @var Product $prod */
            $prod = $itemData['product'];
            $prod->decrement('stock', $itemData['quantity']);
            $prod->increment('sales_count', $itemData['quantity']);
        }

        if ($coupon) {
            $coupon->increment('used_count');
        }

        if ($userId && $finalTotal > 0) {
            $earnedPoints = (int) max(1, floor($finalTotal * 10));
            (new LoyaltyService())->addPoints(
                $userId,
                $earnedPoints,
                'order',
                $order->id,
                "كسب نقاط من الطلب رقم {$order->order_number}",
                "Earned points from order {$order->order_number}"
            );
        }

        CartItem::where('cart_id', $cart->id)->delete();
        $cart->delete();
    }
}
