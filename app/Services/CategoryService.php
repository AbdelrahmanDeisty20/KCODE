<?php

namespace App\Services;

use App\Models\Category;
use App\Models\SubCategory;
use App\Support\StaticCache;

class CategoryService
{
    public function index(int $perPage = 50)
    {
        $allCategories = StaticCache::remember('categories', 'all', fn () => Category::all());
        $perPage = max(1, min(100, $perPage));
        $categories = StaticCache::paginateCollection($allCategories, $perPage);

        if ($categories->isEmpty()) {
            return [
                'status' => false,
                'message' => __('messages.no_categories_found'),
                'data' => [],
            ];
        }
        return [
            'status' => true,
            'message' => __('messages.categories_retrieved_successfully'),
            'data' => $categories,
        ];
    }

    public function show($id)
    {
        $allCategories = StaticCache::remember('categories', 'all', fn () => Category::all());
        $category = $allCategories->firstWhere('id', $id);
        if (!$category) {
            return [
                'status' => false,
                'message' => __('messages.category_not_found'),
                'data' => null,
            ];
        }
        return [
            'status' => true,
            'message' => __('messages.category_retrieved_successfully'),
            'data' => $category,
        ];
    }
    public function sub_categories(array $filters = [])
    {
        $categoryId = !empty($filters['category_id']) ? (int) $filters['category_id'] : null;
        $withProducts = !empty($filters['with_products']);
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 100)));

        if ($withProducts) {
            $sub_categories = SubCategory::with(['category', 'products'])
                ->withCount('products')
                ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
                ->orderBy('id')
                ->paginate($perPage);
        } else {
            $cacheKey = 'cat_' . ($categoryId ?: 'all');
            $all = StaticCache::remember('sub_categories', $cacheKey, fn () => SubCategory::with('category')
                ->withCount('products')
                ->when($categoryId, fn ($q) => $q->where('category_id', (int) $categoryId))
                ->orderBy('id')
                ->get());
            $sub_categories = StaticCache::paginateCollection($all, $perPage);
        }

        if ($sub_categories->isEmpty()) {
            return [
                'status' => false,
                'message' => __('messages.sub_categories_not_found'),
                'data' => [],
            ];
        }
        return [
            'status' => true,
            'message' => __('messages.sub_categories_retrieved_successfully'),
            'data' => $sub_categories,
        ];
    }
}
