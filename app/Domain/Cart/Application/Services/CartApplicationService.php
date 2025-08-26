<?php

namespace App\Domain\Cart\Application\Services;

use App\Domain\Cart\Domain\Entities\Cart;
use App\Domain\Cart\Domain\Events\CartCreated;
use App\Domain\Cart\Domain\Events\CartItemAdded;
use App\Domain\Cart\Domain\Events\CartItemRemoved;
use App\Domain\Cart\Domain\Events\CartItemUpdated;
use App\Domain\Cart\Domain\Repositories\CartRepositoryInterface;
use App\Domain\Cart\Domain\Services\CartDomainService;
use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\ValueObjects\SessionId;
use App\Models\Product;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use Illuminate\Support\Facades\Event;

class CartApplicationService
{
    public function __construct(
        private CartRepositoryInterface $cartRepository,
        private CartDomainService $cartDomainService
    ) {}

    public function getOrCreateCart(?int $userId = null, ?string $sessionId = null): Cart
    {
        // Сначала ищем по session_id (для гостей)
        if ($sessionId) {
            $sessionIdVO = SessionId::fromString($sessionId);
            $cart = $this->cartRepository->findBySessionId($sessionIdVO);
            if ($cart && !$cart->isExpired()) {
                return $cart;
            }
        }

        // Затем ищем по user_id (для авторизованных)
        if ($userId) {
            $cart = $this->cartRepository->findByUserId($userId);
            if ($cart && !$cart->isExpired()) {
                return $cart;
            }
        }

        // Создаем новую корзину только если не нашли существующую
        $cart = $this->cartDomainService->createCart($userId, $sessionId ? SessionId::fromString($sessionId) : null);
        $cart = $this->cartRepository->save($cart);

        Event::dispatch(new CartCreated($cart->getId(), $userId, $sessionId));

        return $cart;
    }

    public function addItemToCart(int $productId, int $quantity, ?int $userId = null, ?string $sessionId = null): Cart
    {
        $productIdVO = ProductId::fromInt($productId);
        $quantityVO = Quantity::fromInt($quantity);

        $product = Product::find($productId);
        if (!$product) {
            throw new \InvalidArgumentException("Product with ID {$productId} not found");
        }

        $cart = $this->getOrCreateCart($userId, $sessionId);
        $oldQuantity = $cart->getItemQuantity($productIdVO)?->value() ?? 0;

        $productPrice = \App\Domain\Products\Domain\ValueObjects\Money::fromAmount((float)$product->price);
        $this->cartDomainService->addItemToCart($cart, $productIdVO, $quantityVO, $productPrice);
        $cart = $this->cartRepository->save($cart);

        Event::dispatch(new CartItemAdded(
            $cart->getId(),
            $productIdVO,
            $quantity,
            (float)$product->price
        ));

        return $cart;
    }

    public function updateCartItemQuantity(int $productId, int $quantity, ?int $userId = null, ?string $sessionId = null): Cart
    {
        $productIdVO = ProductId::fromInt($productId);
        $quantityVO = Quantity::fromInt($quantity);

        $cart = $this->getOrCreateCart($userId, $sessionId);
        $oldQuantity = $cart->getItemQuantity($productIdVO)?->value() ?? 0;

        if ($quantity === 0) {
            return $this->removeItemFromCart($productId, $userId, $sessionId);
        }

        $this->cartDomainService->updateCartItemQuantity($cart, $productIdVO, $quantityVO);
        $cart = $this->cartRepository->save($cart);

        Event::dispatch(new CartItemUpdated(
            $cart->getId(),
            $productIdVO,
            $oldQuantity,
            $quantity
        ));

        return $cart;
    }

    public function removeItemFromCart(int $productId, ?int $userId = null, ?string $sessionId = null): Cart
    {
        $productIdVO = ProductId::fromInt($productId);

        $cart = $this->getOrCreateCart($userId, $sessionId);
        $oldQuantity = $cart->getItemQuantity($productIdVO)?->value() ?? 0;

        $this->cartDomainService->removeItemFromCart($cart, $productIdVO);
        $cart = $this->cartRepository->save($cart);

        Event::dispatch(new CartItemRemoved(
            $cart->getId(),
            $productIdVO,
            $oldQuantity
        ));

        return $cart;
    }

    public function clearCart(?int $userId = null, ?string $sessionId = null): Cart
    {
        $cart = $this->getOrCreateCart($userId, $sessionId);
        
        foreach ($cart->getItems() as $item) {
            Event::dispatch(new CartItemRemoved(
                $cart->getId(),
                $item->getProductId(),
                $item->getQuantity()->value()
            ));
        }

        $this->cartDomainService->clearCart($cart);
        return $this->cartRepository->save($cart);
    }

    public function mergeGuestCartToUser(int $userId, ?string $sessionId): ?Cart
    {
        if (!$sessionId) {
            return null;
        }
        return $this->cartRepository->mergeCartToUser($userId, SessionId::fromString($sessionId));
    }

    public function getCart(?int $userId = null, ?string $sessionId = null): ?Cart
    {
        if ($userId) {
            $cart = $this->cartRepository->findByUserId($userId);
            if ($cart && !$cart->isExpired()) {
                return $cart;
            }
        }

        if ($sessionId) {
            $sessionIdVO = SessionId::fromString($sessionId);
            $cart = $this->cartRepository->findBySessionId($sessionIdVO);
            if ($cart && !$cart->isExpired()) {
                return $cart;
            }
        }

        return null;
    }

    public function deleteExpiredCarts(): int
    {
        return $this->cartRepository->deleteExpiredCarts();
    }
}