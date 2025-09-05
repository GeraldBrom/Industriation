<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Controllers;

use App\Domain\Products\Application\Services\CompareApplicationService;
use App\Domain\Products\Presentation\Requests\AddToCompareRequest;
use App\Domain\Products\Presentation\Requests\RemoveFromCompareRequest;
use App\Domain\Products\Presentation\Requests\MergeCompareRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompareController extends Controller
{
    public function __construct(
        private CompareApplicationService $compareApplicationService
    ) {}

    /**
     * Получить сравнение текущего пользователя
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Необходима авторизация'
                ], 401);
            }

            $result = $this->compareApplicationService->getUserCompare($userId);

            return response()->json([
                'success' => true,
                'data' => [
                    'products' => $result['products'],
                    'count' => $result['count']
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении сравнения'
            ], 500);
        }
    }

    /**
     * Добавить товар в сравнение
     */
    public function store(AddToCompareRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Необходима авторизация'
                ], 401);
            }

            $productId = $request->validated()['product_id'];
            
            $result = $this->compareApplicationService->addToCompare($userId, $productId);

            $statusCode = $result['success'] ? 200 : 400;

            return response()->json($result, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при добавлении товара в сравнение'
            ], 500);
        }
    }

    /**
     * Удалить товар из сравнения
     */
    public function destroy(RemoveFromCompareRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Необходима авторизация'
                ], 401);
            }

            $productId = $request->validated()['product_id'];
            
            $result = $this->compareApplicationService->removeFromCompare($userId, $productId);

            $statusCode = $result['success'] ? 200 : 400;

            return response()->json($result, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при удалении товара из сравнения'
            ], 500);
        }
    }

    /**
     * Объединить гостевое сравнение с пользовательским
     */
    public function merge(MergeCompareRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Необходима авторизация'
                ], 401);
            }

            $guestProducts = $request->validated()['guest_products'] ?? [];
            
            $result = $this->compareApplicationService->mergeGuestCompare($userId, $guestProducts);

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при объединении сравнения'
            ], 500);
        }
    }

    /**
     * Получить товары по ID для гостевого сравнения
     */
    public function getGuestCompareProducts(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_ids' => 'required|array|min:2|max:10',
                'product_ids.*' => 'integer|exists:products,id',
            ]);

            $productIds = $request->input('product_ids');

            $result = $this->compareApplicationService->getProductsByIds($productIds);

            $statusCode = $result['success'] ? 200 : 404;

            return response()->json($result, $statusCode);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении товаров'
            ], 500);
        }
    }
}
