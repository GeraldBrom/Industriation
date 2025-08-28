<?php

namespace App\Domain\Orders\Presentation\Controllers;

use App\Domain\Orders\Application\Services\OrderService;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\ValueObjects\CustomerInfo;
use App\Domain\Orders\Presentation\Requests\CreateOrderRequest;
use App\Domain\Orders\Presentation\Resources\OrderResource;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $sessionId = $request->session()->getId();

        $orders = $user 
            ? $this->orderService->getOrdersForUser($user, $request->all())
            : $this->orderService->getOrdersForSession($sessionId, $request->all());

        return OrderResource::collection($orders);
    }

    public function store(CreateOrderRequest $request)
    {
        $validated = $request->validated();
        
        $cart = Cart::find($validated['cart_id']);
        if (!$cart) {
            return response()->json(['message' => 'Корзина не найдена'], Response::HTTP_NOT_FOUND);
        }

        $customerInfo = new CustomerInfo(
            $validated['customer_inn'] ?? null,
            $validated['customer_kpp'] ?? null,
            $validated['customer_first_name'],
            $validated['customer_last_name'],
            $validated['customer_phone'],
            $validated['customer_email']
        );

        $deliveryType = DeliveryType::from($validated['delivery_type']);

        // Получаем session ID безопасно
        $sessionId = null;
        if ($request->hasSession()) {
            // Стартуем сессию если она еще не стартована
            if (!$request->session()->isStarted()) {
                $request->session()->start();
            }
            $sessionId = $request->session()->getId();
        } elseif (!Auth::user()) {
            // Для неавторизованных пользователей без сессии создаем временный идентификатор
            $sessionId = 'api_' . $request->ip() . '_' . time();
        }
        
        // Отладочная информация
        $user = Auth::user();
        Log::info('Creating order', [
            'user_id' => $user?->id,
            'session_id' => $sessionId,
            'has_session' => $request->hasSession(),
            'session_started' => $request->hasSession() ? $request->session()->isStarted() : false,
            'auth_check' => Auth::check(),
            'request_cookies' => $request->cookies->all(),
        ]);

        $order = $this->orderService->createOrderFromCart(
            $cart,
            $customerInfo,
            $deliveryType,
            $validated['delivery_city'] ?? null,
            $validated['delivery_address'] ?? null,
            $user,
            $sessionId,
            $validated['notes'] ?? null
        );

        return new OrderResource($order->load(['items.product']));
    }

    public function show($orderNumber)
    {
        $order = $this->orderService->getOrderByNumber($orderNumber);
        
        if (!$order) {
            return response()->json(['message' => 'Заказ не найден'], Response::HTTP_NOT_FOUND);
        }

        $this->authorizeOrderAccess($order);

        return new OrderResource($order->load(['items.product']));
    }

    public function confirm($orderNumber)
    {
        $order = $this->orderService->getOrderByNumber($orderNumber);
        
        if (!$order) {
            return response()->json(['message' => 'Заказ не найден'], Response::HTTP_NOT_FOUND);
        }

        if (!$this->orderService->confirmOrder($order)) {
            return response()->json([
                'message' => 'Невозможно подтвердить заказ в текущем статусе'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new OrderResource($order->fresh());
    }

    public function ship($orderNumber)
    {
        $order = $this->orderService->getOrderByNumber($orderNumber);
        
        if (!$order) {
            return response()->json(['message' => 'Заказ не найден'], Response::HTTP_NOT_FOUND);
        }

        if (!$this->orderService->shipOrder($order)) {
            return response()->json([
                'message' => 'Невозможно отгрузить заказ в текущем статусе'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new OrderResource($order->fresh());
    }

    public function deliver($orderNumber)
    {
        $order = $this->orderService->getOrderByNumber($orderNumber);
        
        if (!$order) {
            return response()->json(['message' => 'Заказ не найден'], Response::HTTP_NOT_FOUND);
        }

        if (!$this->orderService->deliverOrder($order)) {
            return response()->json([
                'message' => 'Невозможно доставить заказ в текущем статусе'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new OrderResource($order->fresh());
    }

    public function cancel($orderNumber)
    {
        $order = $this->orderService->getOrderByNumber($orderNumber);
        
        if (!$order) {
            return response()->json(['message' => 'Заказ не найден'], Response::HTTP_NOT_FOUND);
        }

        $this->authorizeOrderAccess($order);

        if (!$this->orderService->cancelOrder($order)) {
            return response()->json([
                'message' => 'Невозможно отменить заказ в текущем статусе'
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new OrderResource($order->fresh());
    }

    private function authorizeOrderAccess($order): void
    {
        $user = Auth::user();
        
        // Безопасно получаем session_id (может быть null для API запросов)
        $sessionId = null;
        if (request()->hasSession()) {
            $sessionId = request()->session()->getId();
        }

        $hasAccess = ($user && $order->user_id === $user->id) ||
                     (!$user && $sessionId && $order->session_id === $sessionId);

        if (!$hasAccess) {
            abort(Response::HTTP_FORBIDDEN, 'Доступ к заказу запрещен');
        }
    }
}