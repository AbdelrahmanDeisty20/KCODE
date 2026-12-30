<?php

namespace App\Http\Controllers\API\Genral;

use App\Http\Controllers\Controller;
use App\Http\Requests\API\ROUTINES\ConfirmRoutineRequest;
use App\Http\Requests\API\ROUTINES\DeleteRoutineRequest;
use App\Http\Requests\API\ROUTINES\RemoveProductRequest;
use App\Http\Requests\API\ROUTINES\SelectAlternativeRequest;
use App\Http\Resources\API\PRODUCT\ProductListResource;
use App\Http\Resources\API\QUIZ\RoutineResource;
use App\Services\RoutineService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class RoutineController extends Controller
{
    use ApiResponse;

    protected $routineService;

    public function __construct(RoutineService $routineService)
    {
        $this->routineService = $routineService;
    }

    /**
     * Get user's saved routine.
     */
    public function getRoutine(Request $request)
    {
        $routineId = $request->query('routine_id') ?? $request->input('routine_id');
        $result = $this->routineService->getUserRoutine($routineId ? (int) $routineId : null);

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        $paginator = $result['data'];

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'data' => $paginator->items(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Save/finalize routine to user account by routine_id.
     */
    public function saveFinalRoutine(ConfirmRoutineRequest $request)
    {
        $result = $this->routineService->saveFinalRoutine((int) $request->routine_id);

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success([], $result['message']);
    }

    /**
     * Select/replace product in routine with an alternative.
     */
    public function selectAlternative(SelectAlternativeRequest $request)
    {
        $result = $this->routineService->selectAlternativeProduct(
            $request->routine_step_id,
            $request->product_id
        );

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success(new ProductListResource($result['data']), $result['message']);
    }

    /**
     * Get the quiz-suggested routine (before confirm).
     */
    public function getSuggestedRoutine()
    {
        $result = $this->routineService->getSuggestedRoutine();

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success([
            'id'    => $result['data']['id'],
            'items' => RoutineResource::collection($result['data']['items']),
        ], $result['message']);
    }

    /**
     * Delete/reset routine by routine_id.
     */
    public function deleteRoutine(DeleteRoutineRequest $request)
    {
        $result = $this->routineService->deleteRoutine((int) $request->routine_id);

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success([], $result['message']);
    }

    /**
     * Remove a single product from the specified routine by routine_id.
     */
    public function removeProduct(RemoveProductRequest $request)
    {
        $result = $this->routineService->removeProduct(
            (int) $request->product_id,
            (int) $request->routine_id
        );

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success([], $result['message']);
    }

    /**
     * Get preset fixed routines automatically generated from database with pagination.
     */
    public function getPresetRoutines()
    {
        $result = $this->routineService->getPresetRoutines();

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination'] ?? null,
        ]);
    }

    /**
     * Get single preset routine details by ID.
     */
    public function getPresetRoutineDetails($id = null)
    {
        $result = $this->routineService->getPresetRoutineDetails($id);

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return $this->success($result['data'], $result['message']);
    }

    /**
     * Trigger generation of fresh preset routines in DB and return them.
     */
    public function generatePresetRoutines()
    {
        if (!$this->isAdminRequest()) {
            return $this->error('Unauthorized', 403);
        }

        $result = $this->routineService->generatePresetRoutines();

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * Get Men's Simple Preset Routines with pagination.
     */
    public function getMenPresetRoutines()
    {
        $result = $this->routineService->getMenPresetRoutines();

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination'] ?? null,
        ]);
    }

    /**
     * Trigger generation of fresh Men's Simple Preset Routines in DB and return them.
     */
    public function generateMenPresetRoutines()
    {
        if (!$this->isAdminRequest()) {
            return $this->error('Unauthorized', 403);
        }

        $result = $this->routineService->generateMenPresetRoutines();

        if (!$result['status']) {
            $code = $result['code'] ?? 400;
            return $this->error($result['message'], $code);
        }

        return response()->json([
            'status' => true,
            'message' => $result['message'],
            'data' => $result['data'],
            'pagination' => $result['pagination'] ?? null,
        ]);
    }

    private function isAdminRequest(): bool
    {
        $user = auth('sanctum')->user();

        return $user !== null && (
            $user->type === 'admin'
            || $user->hasAnyRole(['admin', 'super_admin'])
        );
    }
}
