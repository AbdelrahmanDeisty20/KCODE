<?php

namespace App\Http\Controllers\API\Genral;

use App\Http\Controllers\Controller;
use App\Http\Resources\API\CATEGORY\CategoryResource;
use App\Http\Resources\API\CATEGORY\SubCategoryResource;
use App\Services\CategoryService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use ApiResponse;
    private $categoryService;
    public function __construct(CategoryService $categoryService) {
        $this->categoryService = $categoryService;
    }
    public function index(Request $request)
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 50)));
        $categories = $this->categoryService->index($perPage);
        if (!$categories['status']) {
            return $this->error($categories['message'], 404);
        }
        return $this->paginated(CategoryResource::class, $categories['data'], __('messages.categories_retrieved_successfully'));
    }

    public function show($id)
    {
        $category = $this->categoryService->show($id);
        if (!$category['status']) {
            return $this->error($category['message'], 404);
        }
        return $this->success(new CategoryResource($category['data']), __('messages.category_retrieved_successfully'));
    }

    public function sub_categories(Request $request)
    {
        $filters = [
            'category_id'   => $request->query('category_id') ? (int) $request->query('category_id') : null,
            'with_products' => $request->boolean('with_products'),
            'per_page'      => max(1, min(100, (int) $request->query('per_page', 100))),
        ];
        $sub_categories = $this->categoryService->sub_categories($filters);
        if (!$sub_categories['status']) {
            return $this->error($sub_categories['message'], 404);
        }
        return $this->paginated(SubCategoryResource::class, $sub_categories['data'], __('messages.sub_categories_retrieved_successfully'));
    }
}
