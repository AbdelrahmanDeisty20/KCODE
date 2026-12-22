<?php

namespace App\Services;

use App\Http\Resources\API\INGREDIENT\IngredientResource;
use App\Models\Ingredient;
use App\Support\StaticCache;

class IngredientService
{
    /**
     * Get all active ingredients cached in StaticCache (same pattern as BrandService).
     */
    public function index(): array
    {
        $ingredients = StaticCache::remember('ingredients', 'all', function () {
            return Ingredient::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });

        if ($ingredients->isEmpty()) {
            return [
                'status'  => true,
                'message' => __('messages.ingredientsGetSuccessfully'),
                'data'    => [],
            ];
        }

        return [
            'status'  => true,
            'message' => __('messages.ingredientsGetSuccessfully'),
            'data'    => IngredientResource::collection($ingredients),
        ];
    }

    /**
     * Get a single active ingredient by numeric ID or slug.
     */
    public function show(int|string $id): array
    {
        $ingredients = StaticCache::remember('ingredients', 'all', function () {
            return Ingredient::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        });

        $ingredient = is_numeric($id)
            ? $ingredients->firstWhere('id', (int) $id)
            : $ingredients->firstWhere('slug', (string) $id);

        if (!$ingredient) {
            return [
                'status'  => false,
                'message' => __('messages.ingredientNotFound'),
                'data'    => null,
            ];
        }

        return [
            'status'  => true,
            'message' => __('messages.ingredientGetSuccessfully'),
            'data'    => $ingredient,
        ];
    }
}
