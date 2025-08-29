<?php

namespace App\Domain\Cart\Infrastructure\Repositories;

use App\Domain\Cart\Domain\Entities\Cart;
use App\Domain\Cart\Domain\Entities\CartItem;
use App\Domain\Cart\Domain\Repositories\CartRepositoryInterface;
use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\CartItemId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\ValueObjects\SessionId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Models\Cart as EloquentCart;
use App\Models\CartItem as EloquentCartItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class EloquentCartRepository implements CartRepositoryInterface
{
    public function find(CartId $id): ?Cart
    {
        $eloquentCart = EloquentCart::with('items')->find($id->value());

        if (! $eloquentCart) {
            return null;
        }

        return $this->mapToDomainEntity($eloquentCart);
    }

    public function findByUserId(int $userId): ?Cart
    {
        $eloquentCart = EloquentCart::with('items')
            ->where('user_id', $userId)
            ->first();

        if (! $eloquentCart) {
            return null;
        }

        return $this->mapToDomainEntity($eloquentCart);
    }

    public function findBySessionId(SessionId $sessionId): ?Cart
    {
        $eloquentCart = EloquentCart::with('items')
            ->where('session_id', $sessionId->value())
            ->first();

        if (! $eloquentCart) {
            return null;
        }

        return $this->mapToDomainEntity($eloquentCart);
    }

    public function save(Cart $cart): Cart
    {
        if ($cart->getId()) {
            return $this->updateCart($cart);
        } else {
            return $this->createCart($cart);
        }
    }

    public function delete(CartId $id): void
    {
        EloquentCart::destroy($id->value());
    }

    public function deleteExpiredCarts(): int
    {
        return EloquentCart::where('expires_at', '<', Carbon::now())->delete();
    }

    public function mergeCartToUser(int $userId, SessionId $sessionId): ?Cart
    {
        // Ищем корзину по session_id
        $guestCart = $this->findBySessionId($sessionId);
        
        // Ищем корзину пользователя, исключая ту, которая найдена по session_id
        $userCartQuery = EloquentCart::with('items')->where('user_id', $userId);
        if ($guestCart && $guestCart->getId()) {
            $userCartQuery->where('id', '!=', $guestCart->getId()->value());
        }
        $eloquentUserCart = $userCartQuery->first();
        $userCart = $eloquentUserCart ? $this->mapToDomainEntity($eloquentUserCart) : null;

        if (! $guestCart) {
            return $userCart;
        }

        if (! $userCart) {
            $guestCart->assignToUser($userId);
            return $this->save($guestCart);
        }

        foreach ($guestCart->getItems() as $guestItem) {
            $existingQuantity = $userCart->getItemQuantity($guestItem->getProductId());

            if ($existingQuantity) {
                $newQuantity = $existingQuantity->add($guestItem->getQuantity());
                $userCart->updateItemQuantity($guestItem->getProductId(), $newQuantity);
            } else {
                // Создаём новый элемент корзины вместо копирования старого
                $newItem = new CartItem(
                    productId: $guestItem->getProductId(),
                    quantity: $guestItem->getQuantity(),
                    unitPrice: $guestItem->getUnitPrice()
                );
                $userCart->addItem($newItem);
            }
        }

        $this->delete($guestCart->getId());

        return $this->save($userCart);
    }

    private function createCart(Cart $cart): Cart
    {
        $eloquentCart = EloquentCart::create([
            'user_id' => $cart->getUserId(),
            'session_id' => $cart->getSessionId()?->value(),
            'total_amount' => $cart->getTotalAmount()->getAmount(),
            'currency' => $cart->getTotalAmount()->getCurrency(),
            'items_count' => $cart->getTotalItemsCount(),
            'expires_at' => $cart->getExpiresAt(),
        ]);

        $cart->setId(CartId::fromInt($eloquentCart->id));

        $this->syncCartItems($cart, $eloquentCart);

        return $cart;
    }

    private function updateCart(Cart $cart): Cart
    {
        $eloquentCart = EloquentCart::findOrFail($cart->getId()->value());

        $eloquentCart->update([
            'user_id' => $cart->getUserId(),
            'session_id' => $cart->getSessionId()?->value(),
            'total_amount' => $cart->getTotalAmount()->getAmount(),
            'currency' => $cart->getTotalAmount()->getCurrency(),
            'items_count' => $cart->getTotalItemsCount(),
            'expires_at' => $cart->getExpiresAt(),
        ]);

        $this->syncCartItems($cart, $eloquentCart);

        return $cart;
    }

    private function syncCartItems(Cart $cart, EloquentCart $eloquentCart): void
    {
        $eloquentCart->items()->delete();

        foreach ($cart->getItems() as $item) {
            $eloquentCartItem = EloquentCartItem::create([
                'cart_id' => $eloquentCart->id,
                'product_id' => $item->getProductId()->value(),
                'quantity' => $item->getQuantity()->value(),
                'unit_price' => $item->getUnitPrice()->getAmount(),
                'currency' => $item->getUnitPrice()->getCurrency(),
                'total_price' => $item->getTotalPrice()->getAmount(),
            ]);

            $item->setId(CartItemId::fromInt($eloquentCartItem->id));
        }
    }

    private function mapToDomainEntity(EloquentCart $eloquentCart): Cart
    {
        $cart = new Cart(
            userId: $eloquentCart->user_id,
            sessionId: $eloquentCart->session_id ? SessionId::fromString($eloquentCart->session_id) : null,
            id: CartId::fromInt($eloquentCart->id),
            createdAt: $eloquentCart->created_at,
            updatedAt: $eloquentCart->updated_at,
            expiresAt: $eloquentCart->expires_at
        );

        foreach ($eloquentCart->items as $eloquentItem) {
            $item = new CartItem(
                productId: ProductId::fromInt($eloquentItem->product_id),
                quantity: Quantity::fromInt($eloquentItem->quantity),
                unitPrice: Money::fromAmount($eloquentItem->unit_price, $eloquentItem->currency),
                id: CartItemId::fromInt($eloquentItem->id),
                addedAt: $eloquentItem->created_at,
                updatedAt: $eloquentItem->updated_at
            );

            $cart->getItems()->push($item);
        }

        return $cart;
    }
}
