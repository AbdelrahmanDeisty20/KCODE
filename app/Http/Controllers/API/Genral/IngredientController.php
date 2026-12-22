<?php

namespace App\Http\Controllers\API\Genral;

use App\Http\Controllers\Controller;
use App\Http\Resources\API\INGREDIENT\IngredientResource;
use App\Services\IngredientService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class IngredientController extends Controller
{
    use ApiResponse;

    public function __construct(
        private IngredientService $ingredientService
    ) {}

    public function index(): JsonResponse
    {
        $ingredients = $this->ingredientService->index();
        if (!$ingredients['status']) {
            return $this->error($ingredients['message'], 404);
        }

        return $this->success($ingredients['data'], $ingredients['message'], 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $ingredient = $this->ingredientService->show($id);
        if (!$ingredient['status']) {
            return $this->error($ingredient['message'], 404);
        }

        return $this->success(new IngredientResource($ingredient['data']), $ingredient['message']);
    }
}
