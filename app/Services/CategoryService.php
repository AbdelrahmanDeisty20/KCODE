<?php

namespace App\Services;

use App\Models\Category;
use App\Models\SubCategory;
use App\Support\StaticCache;

class CategoryService
{
    public function index()
    {
        $allCategories = StaticCache::remember('categories', 'all', fn () => Category::all());
        $perPage = max(1, min(100, (int) request('per_page', 50)));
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
    public function sub_categories()
    {
        $sub_categories = SubCategory::with('products')->paginate(10);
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
