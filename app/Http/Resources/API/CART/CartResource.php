<?php

namespace App\Http\Resources\API\CART;

use App\Http\Resources\API\AUHT\UserResource;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array matching KCODE Cart Prototype.
     */
    public function toArray(Request $request): array
    {
        $items = $this->whenLoaded('items');

        $subtotal = 0.0;
        $itemsCount = 0;
        $hasBlockedItems = false;

        if ($items && !($items instanceof \Illuminate\Http\Resources\MissingValue)) {
            foreach ($items as $item) {
                $subtotal += (float) ($item->total_price ?? 0.0);
                $itemsCount += (int) ($item->quantity ?? 0);
                if ($item->product && (int) ($item->product->stock ?? 0) <= 0) {
                    $hasBlockedItems = true;
                }
            }
        }

        // Read Free Shipping Threshold dynamically from Settings table (Filament Admin managed)
        $freeShippingThreshold = (float) Setting::get('free_shipping_min_amount', 25.00);
        if ($freeShippingThreshold <= 0) {
            $freeShippingThreshold = 25.00;
        }

        return self::buildPayload(
            $this->id,
            new UserResource($this->whenLoaded('user')),
            CartItemResource::collection($items),
            $subtotal,
            $itemsCount,
            (string) ($this->coupon_code ?? '') ?: null,
            (float) ($this->coupon_discount ?? 0.0),
            $freeShippingThreshold,
            $hasBlockedItems
        );
    }

    /**
     * Build a canonical empty cart payload so unauthenticated or empty-cart requests return HTTP 200 cleanly.
     *
     * @return array<string, mixed>
     */
    public static function emptyPayload(): array
    {
        $freeShippingThreshold = (float) Setting::get('free_shipping_min_amount', 25.00);
        if ($freeShippingThreshold <= 0) {
            $freeShippingThreshold = 25.00;
        }

        return self::buildPayload(null, null, [], 0.0, 0, null, 0.0, $freeShippingThreshold, false);
    }

    /**
     * Format cart payload uniformly for both empty and populated carts.
     *
     * @return array<string, mixed>
     */
    private static function buildPayload(
        mixed $id,
        mixed $user,
        mixed $items,
        float $subtotal,
        int $itemsCount,
        ?string $couponCode,
        float $couponDiscount,
        float $freeShippingThreshold,
        bool $hasBlockedItems
    ): array {
        $isFreeShipping = $subtotal >= $freeShippingThreshold;
        $remainingForFreeShipping = max(0, round($freeShippingThreshold - $subtotal, 3));
        $grandTotal = max(0, round($subtotal - $couponDiscount, 3));

        $shippingMessageAr = $isFreeShipping
            ? 'الشحن مجاني لطلبك'
            : 'أنت على بُعد ' . number_format($remainingForFreeShipping, 3) . ' ر.ع من الشحن المجاني';

        return [
            'id'      => $id,
            'user'    => $user,
            'items'   => $items,
            'summary' => [
                'items_count'                 => $itemsCount,
                'subtotal'                    => round($subtotal, 3),
                'coupon_code'                 => $couponCode,
                'coupon_discount'             => round($couponDiscount, 3),
                'free_shipping_threshold'     => $freeShippingThreshold,
                'is_free_shipping'            => $isFreeShipping,
                'remaining_for_free_shipping' => $remainingForFreeShipping,
                'shipping_message_ar'         => $shippingMessageAr,
                'shipping_cost'               => $isFreeShipping ? 0.0 : null,
                'shipping_cost_label_ar'      => $isFreeShipping ? 'مجاني' : 'يُحسب عند إتمام الطلب',
                'grand_total'                 => $grandTotal,
                'has_blocked_items'           => $hasBlockedItems,
            ],
        ];
    }
}
