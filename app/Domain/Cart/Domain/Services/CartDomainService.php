<?php

namespace App\Domain\Cart\Domain\Services;

use App\Domain\Cart\Domain\Entities\Cart;
use App\Domain\Cart\Domain\Entities\CartItem;
use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\ValueObjects\SessionId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductId;

class CartDomainService
{
    public function createCart(?int $userId = null, ?SessionId $sessionId = null): Cart
    {
        return new Cart($userId, $sessionId);
    }

    public function addItemToCart(Cart $cart, ProductId $productId, Quantity $quantity, Money $unitPrice): void
    {
        $item = new CartItem($productId, $quantity, $unitPrice);
        $cart->addItem($item);
    }

    public function updateCartItemQuantity(Cart $cart, ProductId $productId, Quantity $quantity): void
    {
        $cart->updateItemQuantity($productId, $quantity);
    }

    public function removeItemFromCart(Cart $cart, ProductId $productId): void
    {
        $cart->removeItem($productId);
    }

    public function clearCart(Cart $cart): void
    {
        $cart->clearItems();
    }

    public function mergeGuestCartToUserCart(Cart $guestCart, Cart $userCart): Cart
    {
        foreach ($guestCart->getItems() as $guestItem) {
            $existingQuantity = $userCart->getItemQuantity($guestItem->getProductId());
            
            if ($existingQuantity) {
                $newQuantity = $existingQuantity->add($guestItem->getQuantity());
                $userCart->updateItemQuantity($guestItem->getProductId(), $newQuantity);
            } else {
                $userCart->addItem($guestItem);
            }
        }

        return $userCart;
    }

    public function assignCartToUser(Cart $cart, int $userId): void
    {
        $cart->assignToUser($userId);
    }

    public function calculateCartTotal(Cart $cart): Money
    {
        return $cart->getTotalAmount();
    }

    public function isCartExpired(Cart $cart): bool
    {
        return $cart->isExpired();
    }

    public function extendCartExpiration(Cart $cart, int $days = 30): void
    {
        $cart->extendExpiration($days);
    }
}