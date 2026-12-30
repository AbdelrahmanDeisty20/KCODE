<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Routine;
use App\Models\RoutineProduct;
use App\Models\FinalRoutine;
use App\Models\FinalRoutineProduct;
use App\Models\Assessment;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CartService
{
    /**
     * Add a single product to the cart.
     */
    public function addSingleProduct(int $productId, int $quantity = 1, ?string $sessionId = null): array
    {
        return $this->addProductsToCart([$productId], $sessionId, null, $quantity);
    }

    /**
     * Add multiple products or an entire routine to the cart at once inside a database transaction (bulk add).
     */
    public function addProductsToCart(array $productIds = [], ?string $sessionId = null, ?int $routineId = null, int $addQuantity = 1): array
    {
        $userId = auth('sanctum')->id();

        return DB::transaction(function () use ($productIds, $sessionId, $routineId, $userId, $addQuantity) {
            $cart = $this->resolveOrMergeCartForAddition($userId, $sessionId);

            $resolvedIds = $this->resolveTargetProductIds($productIds, $routineId, $userId);
            if (!$resolvedIds['status']) {
                return $resolvedIds;
            }

            $productIds = $resolvedIds['ids'];
            if (empty($productIds)) {
                return [
                    'status'  => false,
                    'message' => __('messages.no_valid_products_found'),
                    'data'    => [],
                ];
            }

            $lang = request()->header('lang') ?? app()->getLocale();
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->with('offers')->get();

            if ($products->isEmpty()) {
                return [
                    'status'  => false,
                    'message' => __('messages.no_valid_products_found'),
                    'data'    => [],
                ];
            }

            if ($error = $this->upsertCartProducts($cart, $products, $addQuantity, $routineId, $lang)) {
                return $error;
            }

            $this->logCartAddition($cart, $products, $productIds, $routineId, $addQuantity);

            return [
                'status'  => true,
                'message' => __('messages.products_added_to_cart_successfully'),
                'data'    => $cart->fresh(['items.product.brand', 'items.product.offers', 'items.routine', 'user']),
            ];
        });
    }

    /**
     * Resolve the active user/guest cart and merge guest items into the authenticated user's cart if needed.
     */
    private function resolveOrMergeCartForAddition(?int $userId, ?string $sessionId): Cart
    {
        if (!$userId) {
            return !empty($sessionId)
                ? Cart::firstOrCreate(['session_id' => $sessionId])
                : Cart::create(['session_id' => (string) \Illuminate\Support\Str::uuid()]);
        }

        $guestCart = !empty($sessionId)
            ? Cart::where('session_id', $sessionId)->whereNull('user_id')->first()
            : null;
        $userCart = Cart::where('user_id', $userId)->first();

        if ($guestCart && !$userCart) {
            $guestCart->update(['user_id' => $userId]);
            $cart = $guestCart;
        } elseif ($guestCart && $userCart && $guestCart->id !== $userCart->id) {
            foreach ($guestCart->items as $gItem) {
                $existing = CartItem::where('cart_id', $userCart->id)
                    ->where('product_id', $gItem->product_id)
                    ->first();

                if ($existing) {
                    $existing->update(['quantity' => $existing->quantity + $gItem->quantity]);
                } else {
                    $gItem->update(['cart_id' => $userCart->id]);
                }
            }
            $guestCart->delete();
            $cart = $userCart;
        } else {
            $cart = $userCart ?? Cart::create([
                'user_id'    => $userId,
                'session_id' => !empty($sessionId) ? $sessionId : (string) \Illuminate\Support\Str::uuid(),
            ]);
        }

        if (empty($cart->session_id)) {
            $cart->update(['session_id' => !empty($sessionId) ? $sessionId : (string) \Illuminate\Support\Str::uuid()]);
        } elseif (!empty($sessionId) && $cart->session_id !== $sessionId) {
            $cart->update(['session_id' => $sessionId]);
        }

        return $cart;
    }

    /**
     * Normalize explicit product IDs or resolve them from the target routine.
     */
    private function resolveTargetProductIds(array $productIds, ?int $routineId, ?int $userId): array
    {
        if (!empty($productIds)) {
            return [
                'status' => true,
                'ids'    => array_values(array_unique(array_map('intval', $productIds))),
            ];
        }

        if (empty($routineId)) {
            return ['status' => true, 'ids' => []];
        }

        $routineResult = $this->getRoutineProductIds($routineId, $userId);
        if (!$routineResult['status']) {
            return [
                'status'  => false,
                'message' => $routineResult['message'],
                'data'    => [],
            ];
        }

        $routineProductIds = $routineResult['ids'];
        if (empty($routineProductIds)) {
            return [
                'status'  => false,
                'message' => __('messages.no_routine_found'),
                'data'    => [],
            ];
        }

        return [
            'status' => true,
            'ids'    => array_values(array_unique($routineProductIds)),
        ];
    }

    /**
     * Validate stock and upsert cart items with active offer pricing. Returns error array on failure.
     */
    private function upsertCartProducts(
        Cart $cart,
        \Illuminate\Support\Collection $products,
        int $addQuantity,
        ?int $routineId,
        string $lang
    ): ?array {
        $itemType = !empty($routineId) ? 'routine' : 'single';

        foreach ($products as $product) {
            $productName = $lang === 'ar' ? $product->name_ar : $product->name_en;

            if ($product->stock <= 0) {
                return [
                    'status'  => false,
                    'message' => __('messages.product_out_of_stock', ['name' => $productName]),
                    'data'    => [],
                ];
            }

            $existingItem = CartItem::where('cart_id', $cart->id)->where('product_id', $product->id)->first();
            $currentCartQuantity = $existingItem ? (int) $existingItem->quantity : 0;
            // F07: Idempotent addition for routines and bulk sets (R479 spec: Math.max(existing, 1))
            $targetQuantity = $currentCartQuantity > 0 ? max($currentCartQuantity, $addQuantity) : $addQuantity;

            if ($targetQuantity > $product->stock) {
                return [
                    'status'  => false,
                    'message' => __('messages.product_stock_insufficient', [
                        'name'  => $productName,
                        'stock' => $product->stock,
                    ]),
                    'data'    => [],
                ];
            }

            $unitPrice = (float) $product->price;
            $activeOffer = $product->offers
                ? $product->offers->first(fn ($offer) => $offer->isActive())
                : null;

            $discountPercentage = 0.00;
            $discountAmount = 0.00;
            $priceAfterDiscount = 0.00;

            if ($activeOffer) {
                $discountPercentage = (float) $activeOffer->discount_percentage;
                $discountAmount = round($unitPrice * ($discountPercentage / 100), 2);
                $priceAfterDiscount = max(0, round($unitPrice - $discountAmount, 2));
            }

            $effectivePrice = $priceAfterDiscount > 0 ? $priceAfterDiscount : $unitPrice;

            CartItem::updateOrCreate(
                ['cart_id' => $cart->id, 'product_id' => $product->id],
                [
                    'item_type'            => $itemType,
                    'routine_id'           => $routineId ?: null,
                    'quantity'             => $targetQuantity,
                    'unit_price'           => $unitPrice,
                    'discount_amount'      => $discountAmount,
                    'discount_percentage'  => $discountPercentage,
                    'price_after_discount' => $priceAfterDiscount,
                    'total_price'          => round($effectivePrice * $targetQuantity, 2),
                ]
            );
        }

        return null;
    }

    /**
     * Record cart addition in the activity log.
     */
    private function logCartAddition(
        Cart $cart,
        \Illuminate\Support\Collection $products,
        array $productIds,
        ?int $routineId,
        int $addQuantity
    ): void {
        $user = auth('sanctum')->user() ?? auth()->user();
        $clientName = $user?->name ?? 'زائر المتجر';

        if (!empty($routineId)) {
            $count = count($productIds);
            ActivityLogger::log(
                event: 'cart_added',
                description: "قام العميل/الزائر [{$clientName}] بإضافة روتين كامل ({$count} منتجات) إلى سلة التسوق",
                subjectType: 'Cart',
                subjectId: $cart->id,
                newValues: ['routine_id' => $routineId, 'items_count' => $count],
                userId: $user?->id,
                userName: $clientName
            );

            return;
        }

        $firstProd = $products->firstWhere('id', $productIds[0] ?? null) ?? $products->first();
        $pName = $firstProd?->name_ar ?: ($firstProd?->name_en ?: 'منتج');
        ActivityLogger::log(
            event: 'cart_added',
            description: "قام العميل/الزائر [{$clientName}] بإضافة المنتج [{$pName}] (كمية: {$addQuantity}) إلى سلة التسوق",
            subjectType: 'Cart',
            subjectId: $cart->id,
            newValues: ['product_id' => $firstProd?->id, 'sku' => $firstProd?->sku, 'quantity' => $addQuantity],
            userId: $user?->id,
            userName: $clientName
        );
    }

    /**
     * Helper to resolve product IDs belonging to a routine.
     */
    private function getRoutineProductIds(?int $routineId = null, ?int $userId = null): array
    {
        // 1. If explicit routine_id is provided, ONLY check for that routine ID!
        if (!empty($routineId)) {
            $finalRoutine = FinalRoutine::where(function ($q) use ($routineId) {
                $q->where('id', $routineId)->orWhere('routine_id', $routineId);
            })->first();

            if ($finalRoutine) {
                if ($userId && $finalRoutine->user_id && (int)$finalRoutine->user_id !== (int)$userId) {
                    return [
                        'status'  => false,
                        'message' => __('messages.routine_not_belong_to_user'),
                        'ids'     => [],
                    ];
                }

                $ids = FinalRoutineProduct::where('final_routine_id', $finalRoutine->id)
                    ->pluck('product_id')
                    ->toArray();

                return [
                    'status' => true,
                    'ids'    => $ids,
                ];
            }

            $routine = Routine::with('assessment')->where('id', $routineId)->first();
            if ($routine) {
                if ($userId && $routine->assessment && $routine->assessment->user_id && (int)$routine->assessment->user_id !== (int)$userId) {
                    return [
                        'status'  => false,
                        'message' => __('messages.routine_not_belong_to_user'),
                        'ids'     => [],
                    ];
                }

                $routineProducts = RoutineProduct::where('routine_id', $routine->id)->get();
                $ids = [];
                foreach ($routineProducts as $rp) {
                    $ids[] = $rp->replaced_with_product_id ?: $rp->product_id;
                }

                return [
                    'status' => true,
                    'ids'    => array_values(array_filter($ids)),
                ];
            }

            // Routine ID was provided but does not exist -> DO NOT fallback!
            return [
                'status'  => false,
                'message' => __('messages.no_routine_found'),
                'ids'     => [],
            ];
        }

        // 2. Fallback to user's latest routine ONLY IF NO routine_id was passed at all
        if ($userId) {
            $finalRoutine = FinalRoutine::where('user_id', $userId)->latest()->first();
            if ($finalRoutine) {
                $ids = FinalRoutineProduct::where('final_routine_id', $finalRoutine->id)
                    ->pluck('product_id')
                    ->toArray();

                return [
                    'status' => true,
                    'ids'    => $ids,
                ];
            }

            $assessment = Assessment::where('user_id', $userId)->latest()->first();
            if ($assessment) {
                $routine = Routine::where('assessment_id', $assessment->id)->first();
                if ($routine) {
                    $routineProducts = RoutineProduct::where('routine_id', $routine->id)->get();
                    $ids = [];
                    foreach ($routineProducts as $rp) {
                        $ids[] = $rp->replaced_with_product_id ?: $rp->product_id;
                    }

                    return [
                        'status' => true,
                        'ids'    => array_values(array_filter($ids)),
                    ];
                }
            }
        }

        return [
            'status'  => false,
            'message' => __('messages.no_routine_found'),
            'ids'     => [],
        ];
    }

    /**
     * Get user or guest cart.
     */
    public function getCart(?string $sessionId = null): array
    {
        $userId = auth('sanctum')->id();

        $query = Cart::query();

        if ($userId) {
            $query->where(function ($q) use ($userId, $sessionId) {
                $q->where('user_id', $userId);
                if (!empty($sessionId)) {
                    $q->orWhere('session_id', $sessionId);
                }
            });
        } elseif (!empty($sessionId)) {
            $query->where('session_id', $sessionId);
        } else {
            return [
                'status'  => true,
                'message' => __('messages.cart_is_empty'),
                'data'    => null,
            ];
        }

        $cart = $query->with(['items.product.brand', 'items.product.offers', 'items.routine', 'user'])->first();

        if (!$cart || $cart->items->isEmpty()) {
            if ($cart) {
                $cart->items()->delete();
                $cart->delete();
            }

            return [
                'status'  => true,
                'message' => __('messages.cart_is_empty'),
                'data'    => null,
            ];
        }

        return [
            'status'  => true,
            'message' => __('messages.cart_retrieved_successfully'),
            'data'    => $cart,
        ];
    }

    /**
     * Update quantity of a single cart item.
     */
    public function updateQuantity(int $productId, int $quantity, ?string $sessionId = null): array
    {
        $userId = auth('sanctum')->id();
        $cart = $this->resolveCart($userId, $sessionId);

        if (!$cart) {
            return [
                'status'  => false,
                'message' => __('messages.cart_not_found'),
                'code'    => 404,
            ];
        }

        $cartItem = CartItem::where('cart_id', $cart->id)->where('product_id', $productId)->first();
        if (!$cartItem) {
            return [
                'status'  => false,
                'message' => __('messages.cart_item_not_found'),
                'code'    => 404,
            ];
        }

        $product = Product::lockForUpdate()->with('offers')->find($productId);
        if (!$product) {
            return [
                'status'  => false,
                'message' => __('messages.product_not_found'),
                'code'    => 404,
            ];
        }

        $lang = request()->header('lang') ?? app()->getLocale();
        $productName = $lang === 'ar' ? $product->name_ar : $product->name_en;

        if ($product->stock < $quantity) {
            return [
                'status'  => false,
                'message' => __('messages.product_stock_insufficient', [
                    'name'  => $productName,
                    'stock' => $product->stock
                ]),
                'code'    => 422,
            ];
        }

        $unitPrice = (float) $product->price;
        $activeOffer = $product->offers ? $product->offers->first(fn($o) => $o->isActive()) : null;

        $discountPercentage = 0.00;
        $discountAmount = 0.00;
        $priceAfterDiscount = 0.00;

        if ($activeOffer) {
            $discountPercentage = (float) $activeOffer->discount_percentage;
            $discountAmount = round($unitPrice * ($discountPercentage / 100), 2);
            $priceAfterDiscount = max(0, round($unitPrice - $discountAmount, 2));
        }

        $effectivePrice = $priceAfterDiscount > 0 ? $priceAfterDiscount : $unitPrice;
        $totalPrice = round($effectivePrice * $quantity, 2);

        $cartItem->update([
            'quantity'             => $quantity,
            'unit_price'           => $unitPrice,
            'discount_amount'      => $discountAmount,
            'discount_percentage'  => $discountPercentage,
            'price_after_discount' => $priceAfterDiscount,
            'total_price'          => $totalPrice,
        ]);

        $user = auth('sanctum')->user() ?? auth()->user();
        $clientName = $user?->name ?? 'زائر المتجر';
        ActivityLogger::log(
            event: 'cart_updated',
            description: "قام العميل/الزائر [{$clientName}] بتعديل كمية المنتج [{$productName}] في السلة إلى ({$quantity})",
            subjectType: 'Cart',
            subjectId: $cart->id,
            newValues: ['product_id' => $productId, 'quantity' => $quantity],
            userId: $user?->id,
            userName: $clientName
        );

        return [
            'status'  => true,
            'message' => __('messages.cart_item_updated_successfully'),
            'data'    => $cart->fresh(['items.product.brand', 'items.product.offers', 'user']),
        ];
    }

    /**
     * Remove a single item from the cart.
     */
    public function removeItem(int $productId, ?string $sessionId = null): array
    {
        $userId = auth('sanctum')->id();
        $cart = $this->resolveCart($userId, $sessionId);

        if (!$cart) {
            return [
                'status'  => false,
                'message' => __('messages.cart_not_found'),
                'code'    => 404,
            ];
        }

        $cartItem = CartItem::where('cart_id', $cart->id)->where('product_id', $productId)->first();
        if (!$cartItem) {
            return [
                'status'  => false,
                'message' => __('messages.cart_item_not_found'),
                'code'    => 404,
            ];
        }

        $product = $cartItem->product;
        $productName = $product?->name_ar ?: ($product?->name_en ?: 'منتج');
        $cartItem->delete();

        $user = auth('sanctum')->user() ?? auth()->user();
        $clientName = $user?->name ?? 'زائر المتجر';
        ActivityLogger::log(
            event: 'cart_removed',
            description: "قام العميل/الزائر [{$clientName}] بحذف المنتج [{$productName}] من سلة التسوق",
            subjectType: 'Cart',
            subjectId: $cart->id,
            oldValues: ['product_id' => $productId],
            userId: $user?->id,
            userName: $clientName
        );

        return [
            'status'  => true,
            'message' => __('messages.cart_item_removed_successfully'),
            'data'    => $cart->fresh(['items.product.brand', 'items.product.offers', 'user']),
        ];
    }

    /**
     * Clear all items from the cart.
     */
    public function clearCart(?string $sessionId = null): array
    {
        $userId = auth('sanctum')->id();
        $cart = $this->resolveCart($userId, $sessionId);

        if (!$cart) {
            return [
                'status'  => false,
                'message' => __('messages.cart_is_empty'),
                'code'    => 404,
            ];
        }

        $user = auth('sanctum')->user() ?? auth()->user();
        $clientName = $user?->name ?? 'زائر المتجر';
        ActivityLogger::log(
            event: 'cart_cleared',
            description: "قام العميل/الزائر [{$clientName}] بإفراغ سلة التسوق بالكامل",
            subjectType: 'Cart',
            subjectId: $cart->id,
            userId: $user?->id,
            userName: $clientName
        );

        $cart->items()->delete();
        $cart->delete();

        return [
            'status'  => true,
            'message' => __('messages.cart_cleared_successfully'),
            'data'    => null,
        ];
    }

    /**
     * Helper to find existing cart for user or session.
     */
    private function resolveCart(?int $userId = null, ?string $sessionId = null): ?Cart
    {
        if ($userId) {
            $cart = Cart::where('user_id', $userId)->first();
            if ($cart) {
                return $cart;
            }
        }

        if (!empty($sessionId)) {
            return Cart::where('session_id', $sessionId)->first();
        }

        return null;
    }
}
