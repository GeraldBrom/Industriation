<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Controllers;

use App\Domain\Wishlist\Application\Services\WishlistApplicationService;
use App\Domain\Wishlist\Presentation\Requests\AddToWishlistRequest;
use App\Domain\Wishlist\Presentation\Requests\RemoveFromWishlistRequest;
use App\Domain\Wishlist\Presentation\Requests\MergeWishlistRequest;
use App\Domain\Wishlist\Presentation\Resources\WishlistResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function __construct(
        private WishlistApplicationService $wishlistApplicationService
    ) {}

    /**
     * Получить избранное текущего пользователя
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

            $result = $this->wishlistApplicationService->getUserWishlist($userId);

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
                'message' => 'Ошибка при получении избранного'
            ], 500);
        }
    }

    /**
     * Добавить товар в избранное
     */
    public function store(AddToWishlistRequest $request): JsonResponse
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
            
            $result = $this->wishlistApplicationService->addToWishlist($userId, $productId);

            $statusCode = $result['success'] ? 200 : 400;

            return response()->json($result, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при добавлении товара в избранное'
            ], 500);
        }
    }

    /**
     * Удалить товар из избранного
     */
    public function destroy(RemoveFromWishlistRequest $request): JsonResponse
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
            
            $result = $this->wishlistApplicationService->removeFromWishlist($userId, $productId);

            $statusCode = $result['success'] ? 200 : 400;

            return response()->json($result, $statusCode);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при удалении товара из избранного'
            ], 500);
        }
    }

    /**
     * Объединить гостевое избранное с пользовательским
     */
    public function merge(MergeWishlistRequest $request): JsonResponse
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
            
            $result = $this->wishlistApplicationService->mergeGuestWishlist($userId, $guestProducts);

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при объединении избранного'
            ], 500);
        }
    }

    /**
     * Получить товары по ID для гостевого избранного
     */
    public function getGuestWishlistProducts(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_ids' => 'required|array|max:50',
                'product_ids.*' => 'integer|exists:products,id',
            ]);

            $productIds = $request->input('product_ids');
            
            $result = $this->wishlistApplicationService->getProductsByIds($productIds);

            return response()->json($result);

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
