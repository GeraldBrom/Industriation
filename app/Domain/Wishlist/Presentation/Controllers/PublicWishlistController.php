<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Presentation\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicWishlistController extends Controller
{
    /**
     * Получить информацию о товарах по их ID (для гостевого избранного)
     */
    public function getProductsByIds(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'product_ids' => 'required|array|max:50',
                'product_ids.*' => 'integer|exists:products,id',
            ]);

            $productIds = $request->input('product_ids');

            $products = DB::table('products')
                ->whereIn('id', $productIds)
                ->where('status', true) // Только активные товары
                ->select([
                    'id',
                    'name',
                    'sku',
                    'price',
                    'main_image',
                    'quantity',
                    'is_featured',
                    'created_at'
                ])
                ->get()
                ->toArray();

            return response()->json([
                'success' => true,
                'products' => $products,
                'count' => count($products)
            ]);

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

    /**
     * Получить гостевое избранное по session ID
     */
    public function getGuestWishlist(string $sessionId): JsonResponse
    {
        try {
            // Здесь должна быть логика получения гостевого wishlist
            // Пока возвращаем пустой массив
            return response()->json([
                'success' => true,
                'products' => [],
                'count' => 0
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при получении избранного'
            ], 500);
        }
    }

    /**
     * Добавить товар в гостевое избранное
     */
    public function addToGuestWishlist(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string|max:255',
                'product_id' => 'required|integer|exists:products,id',
            ]);

            // Здесь должна быть логика добавления в гостевое wishlist
            // Пока просто возвращаем успех
            return response()->json([
                'success' => true,
                'message' => 'Товар добавлен в избранное'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при добавлении товара'
            ], 500);
        }
    }

    /**
     * Удалить товар из гостевого избранного
     */
    public function removeFromGuestWishlist(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'session_id' => 'required|string|max:255',
                'product_id' => 'required|integer|exists:products,id',
            ]);

            // Здесь должна быть логика удаления из гостевого wishlist
            // Пока просто возвращаем успех
            return response()->json([
                'success' => true,
                'message' => 'Товар удален из избранного'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ошибка при удалении товара'
            ], 500);
        }
    }
}
