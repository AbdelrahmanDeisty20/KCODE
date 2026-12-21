<?php

namespace App\Http\Resources\API\Reviews;

use App\Http\Resources\API\PRODUCT\ProductListResource;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    /**
     * Batch-preload verified purchase flags across a collection of reviews in one SQL query.
     */
    public static function collection($resource): AnonymousResourceCollection
    {
        self::preloadVerifiedPurchases($resource, request());

        return parent::collection($resource);
    }

    /**
     * Resolve and cache is_verified flags for all (user_id, product_id) pairs in one batched query.
     */
    public static function preloadVerifiedPurchases(mixed $items, ?Request $request = null): void
    {
        if (!$request || !is_iterable($items)) {
            return;
        }

        $verifiedMap = $request->attributes->get('kcode_review_verified_map', []);
        $pendingPairs = [];

        foreach ($items as $item) {
            $userId = $item->user_id ?? null;
            $productId = $item->product_id ?? null;
            if (!$userId || !$productId || isset($item->is_verified)) {
                continue;
            }
            $cacheKey = "{$userId}_{$productId}";
            if (!array_key_exists($cacheKey, $verifiedMap)) {
                $pendingPairs[$cacheKey] = ['user_id' => (int) $userId, 'product_id' => (int) $productId];
                $verifiedMap[$cacheKey] = false;
            }
        }

        if ($pendingPairs === []) {
            return;
        }

        try {
            $userIds = array_values(array_unique(array_column($pendingPairs, 'user_id')));
            $productIds = array_values(array_unique(array_column($pendingPairs, 'product_id')));

            $matched = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.user_id', $userIds)
                ->whereIn('orders.order_status', ['completed', 'delivered'])
                ->whereIn('order_items.product_id', $productIds)
                ->select('orders.user_id', 'order_items.product_id')
                ->distinct()
                ->get();

            foreach ($matched as $row) {
                $verifiedMap["{$row->user_id}_{$row->product_id}"] = true;
            }
        } catch (\Throwable $e) {
            // Keep default false values if order_items schema is unavailable in isolated unit setups
        }

        $request->attributes->set('kcode_review_verified_map', $verifiedMap);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isVerified = (bool) ($this->is_verified ?? false);
        if (!$isVerified && $this->user_id && $this->product_id) {
            $cacheKey = "{$this->user_id}_{$this->product_id}";
            $verifiedMap = $request->attributes->get('kcode_review_verified_map', []);
            if (!array_key_exists($cacheKey, $verifiedMap)) {
                self::preloadVerifiedPurchases([$this], $request);
                $verifiedMap = $request->attributes->get('kcode_review_verified_map', []);
            }
            $isVerified = (bool) ($verifiedMap[$cacheKey] ?? false);
        }

        return [
            'id'                   => $this->id,
            'user'                 => $this->when($this->user_id, ReviewUserResource::make($this->whenLoaded('user'))),
            'product'              => $this->when($this->product_id, ProductListResource::make($this->whenLoaded('product'))),
            'rating'               => $this->rating,
            'comment'              => $this->localized_comment,
            'tag'                  => $this->tag,
            'is_verified_purchase' => $isVerified,
            'is_verified'          => $isVerified,
            'city'                 => $this->whenLoaded('user', fn () => app()->getLocale() === 'ar'
                ? ($this->user?->city ?: $this->user?->city_en)
                : ($this->user?->city_en ?: $this->user?->city)),
            'created_at'           => $this->created_at,
        ];
    }
}
