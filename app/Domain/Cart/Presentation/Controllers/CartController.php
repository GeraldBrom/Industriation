<?php

namespace App\Domain\Cart\Presentation\Controllers;

use App\Domain\Cart\Application\Services\CartApplicationService;
use App\Domain\Cart\Presentation\Requests\AddToCartRequest;
use App\Domain\Cart\Presentation\Requests\UpdateCartItemRequest;
use App\Domain\Cart\Presentation\Resources\CartResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function __construct(
        private CartApplicationService $cartService
    ) {}

    public function show(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $cart = $this->cartService->getCart($userId, $sessionId);

            if (! $cart) {
                $cart = $this->cartService->getOrCreateCart($userId, $sessionId);
            }

            return response()->json([
                'success' => true,
                'data' => new CartResource($cart),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function addItem(AddToCartRequest $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $cart = $this->cartService->addItemToCart(
                $request->validated('product_id'),
                $request->validated('quantity'),
                $userId,
                $sessionId
            );

            return response()->json([
                'success' => true,
                'message' => 'Товар добавлен в корзину',
                'data' => new CartResource($cart),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function updateItem(UpdateCartItemRequest $request, int $productId): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $cart = $this->cartService->updateCartItemQuantity(
                $productId,
                $request->validated('quantity'),
                $userId,
                $sessionId
            );

            return response()->json([
                'success' => true,
                'message' => 'Количество товара обновлено',
                'data' => new CartResource($cart),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function removeItem(Request $request, int $productId): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $cart = $this->cartService->removeItemFromCart(
                $productId,
                $userId,
                $sessionId
            );

            return response()->json([
                'success' => true,
                'message' => 'Товар удален из корзины',
                'data' => new CartResource($cart),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function clear(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            $cart = $this->cartService->clearCart($userId, $sessionId);

            return response()->json([
                'success' => true,
                'message' => 'Корзина очищена',
                'data' => new CartResource($cart),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function merge(Request $request): JsonResponse
    {
        try {
            $userId = Auth::id();
            $sessionId = $request->hasSession() ? $request->session()->getId() : null;

            if (! $userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Требуется авторизация для объединения корзин',
                ], 401);
            }

            $cart = $this->cartService->mergeGuestCartToUser($userId, $sessionId);

            return response()->json([
                'success' => true,
                'message' => 'Корзины объединены',
                'data' => $cart ? new CartResource($cart) : null,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function getItemsCount(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        $cart = $this->cartService->getCart($userId, $sessionId);

        $itemsCount = $cart ? $cart->getTotalItemsCount() : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'items_count' => $itemsCount,
            ],
        ]);
    }

    public function getTotalAmount(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        $cart = $this->cartService->getCart($userId, $sessionId);

        $totalAmount = $cart ? $cart->getTotalAmount() : null;

        return response()->json([
            'success' => true,
            'data' => [
                'total_amount' => $totalAmount ? $totalAmount->getAmount() : 0,
                'currency' => $totalAmount ? $totalAmount->getCurrency() : 'RUB',
            ],
        ]);
    }
}
