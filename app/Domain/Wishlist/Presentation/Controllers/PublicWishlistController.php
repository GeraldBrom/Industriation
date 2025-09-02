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
                ->select([
                    'id',
                    'name',
                    'slug',
                    'price',
                    'old_price',
                    'image',
                    'in_stock',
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
}
