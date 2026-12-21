<?php

namespace App\Services;

use App\Models\Product;

class OfferService
{
    /**
     * Get products that have active offers.
     */
    public function getOfferProducts()
    {
        $products = Product::whereHas('offers', function ($query) {
            $query->active();
        })
        ->with([
            'brand',
            'subCategory',
            'category',
            'offers' => function ($query) {
                $query->active();
            }
        ])
        ->paginate(10);

        return [
            'status' => true,
            'message' => $products->isEmpty()
                ? __('messages.no_offers_found')
                : __('messages.offers_retrieved_successfully'),
            'data' => $products,
        ];
    }
}
