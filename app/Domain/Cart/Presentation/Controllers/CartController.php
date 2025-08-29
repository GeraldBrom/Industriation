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
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

class CartController extends Controller
{
    public function __construct(
        private CartApplicationService $cartService
    ) {}

    /**
     * Получить ID пользователя из токена или сессии
     */
    private function getUserId(Request $request): ?int
    {
        // Сначала пробуем получить из Sanctum (если есть Bearer токен)
        $user = Auth::guard('sanctum')->user();
        if ($user) {
            return $user->id;
        }

        // Затем пробуем получить из токена в cookie
        $token = $request->cookie('auth_token') ?? ($_COOKIE['auth_token'] ?? null);
        if ($token) {
            $accessToken = PersonalAccessToken::findToken($token);
            if ($accessToken && !$accessToken->expires_at?->isPast()) {
                return $accessToken->tokenable->id;
            }
        }

        return null;
    }

    /**
     * Получить session ID для гостевых корзин
     */
    private function getSessionId(Request $request): ?string
    {
        // Сначала пробуем получить из заголовка X-Session-ID (отправляется frontend)
        $sessionId = $request->header('X-Session-ID');
        if ($sessionId) {
            return $sessionId;
        }

        // Затем пробуем получить из тела запроса (для POST/PUT запросов)
        $sessionId = $request->input('session_id');
        if ($sessionId) {
            return $sessionId;
        }

        // Если есть Laravel сессия, используем её ID
        if ($request->hasSession()) {
            return $request->session()->getId();
        }

        // Иначе генерируем временный ID на основе IP и User-Agent
        return md5($request->ip() . $request->userAgent());
    }

    public function show(Request $request): JsonResponse
    {
        try {
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
            $userId = $this->getUserId($request);
            $sessionId = $this->getSessionId($request);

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
        $userId = $this->getUserId($request);
        $sessionId = $this->getSessionId($request);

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
        $userId = $this->getUserId($request);
        $sessionId = $this->getSessionId($request);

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
