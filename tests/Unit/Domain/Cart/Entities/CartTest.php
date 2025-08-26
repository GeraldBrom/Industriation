<?php

namespace Tests\Unit\Domain\Cart\Entities;

use App\Domain\Cart\Domain\Entities\Cart;
use App\Domain\Cart\Domain\Entities\CartItem;
use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\ValueObjects\SessionId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Cart\Domain\Exceptions\CartItemNotFoundException;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class CartTest extends TestCase
{
    public function test_can_create_cart_for_user()
    {
        $cart = new Cart(userId: 123);
        
        $this->assertEquals(123, $cart->getUserId());
        $this->assertNull($cart->getSessionId());
        $this->assertTrue($cart->isEmpty());
        $this->assertEquals(0, $cart->getTotalItemsCount());
        $this->assertInstanceOf(Carbon::class, $cart->getCreatedAt());
        $this->assertInstanceOf(Carbon::class, $cart->getExpiresAt());
    }

    public function test_can_create_cart_for_session()
    {
        $sessionId = SessionId::fromString('test-session-123');
        $cart = new Cart(sessionId: $sessionId);
        
        $this->assertNull($cart->getUserId());
        $this->assertEquals($sessionId, $cart->getSessionId());
        $this->assertTrue($cart->isEmpty());
    }

    public function test_can_add_item_to_cart()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        $quantity = Quantity::fromInt(2);
        $unitPrice = Money::fromAmount(100.0);
        
        $item = new CartItem($productId, $quantity, $unitPrice);
        $cart->addItem($item);
        
        $this->assertFalse($cart->isEmpty());
        $this->assertEquals(1, $cart->getItems()->count());
        $this->assertEquals(2, $cart->getTotalItemsCount());
        $this->assertTrue($cart->hasItem($productId));
        $this->assertEquals($quantity, $cart->getItemQuantity($productId));
    }

    public function test_can_add_same_product_multiple_times()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        $unitPrice = Money::fromAmount(100.0);
        
        $item1 = new CartItem($productId, Quantity::fromInt(2), $unitPrice);
        $item2 = new CartItem($productId, Quantity::fromInt(3), $unitPrice);
        
        $cart->addItem($item1);
        $cart->addItem($item2);
        
        $this->assertEquals(1, $cart->getItems()->count());
        $this->assertEquals(5, $cart->getTotalItemsCount());
        $this->assertEquals(5, $cart->getItemQuantity($productId)->value());
    }

    public function test_can_update_item_quantity()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        $unitPrice = Money::fromAmount(100.0);
        
        $item = new CartItem($productId, Quantity::fromInt(2), $unitPrice);
        $cart->addItem($item);
        
        $cart->updateItemQuantity($productId, Quantity::fromInt(5));
        
        $this->assertEquals(5, $cart->getItemQuantity($productId)->value());
        $this->assertEquals(5, $cart->getTotalItemsCount());
    }

    public function test_can_remove_item_by_zero_quantity()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        $unitPrice = Money::fromAmount(100.0);
        
        $item = new CartItem($productId, Quantity::fromInt(2), $unitPrice);
        $cart->addItem($item);
        
        $cart->updateItemQuantity($productId, Quantity::zero());
        
        $this->assertTrue($cart->isEmpty());
        $this->assertFalse($cart->hasItem($productId));
        $this->assertNull($cart->getItemQuantity($productId));
    }

    public function test_can_remove_item_directly()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        $unitPrice = Money::fromAmount(100.0);
        
        $item = new CartItem($productId, Quantity::fromInt(2), $unitPrice);
        $cart->addItem($item);
        
        $cart->removeItem($productId);
        
        $this->assertTrue($cart->isEmpty());
        $this->assertFalse($cart->hasItem($productId));
    }

    public function test_throws_exception_when_updating_nonexistent_item()
    {
        $cart = new Cart();
        $productId = ProductId::fromInt(1);
        
        $this->expectException(CartItemNotFoundException::class);
        $this->expectExceptionMessage('Item not found in cart');
        
        $cart->updateItemQuantity($productId, Quantity::fromInt(5));
    }

    public function test_can_clear_all_items()
    {
        $cart = new Cart();
        $productId1 = ProductId::fromInt(1);
        $productId2 = ProductId::fromInt(2);
        $unitPrice = Money::fromAmount(100.0);
        
        $cart->addItem(new CartItem($productId1, Quantity::fromInt(2), $unitPrice));
        $cart->addItem(new CartItem($productId2, Quantity::fromInt(3), $unitPrice));
        
        $cart->clearItems();
        
        $this->assertTrue($cart->isEmpty());
        $this->assertEquals(0, $cart->getTotalItemsCount());
    }

    public function test_can_calculate_total_amount()
    {
        $cart = new Cart();
        $productId1 = ProductId::fromInt(1);
        $productId2 = ProductId::fromInt(2);
        
        $cart->addItem(new CartItem($productId1, Quantity::fromInt(2), Money::fromAmount(100.0)));
        $cart->addItem(new CartItem($productId2, Quantity::fromInt(1), Money::fromAmount(50.0)));
        
        $totalAmount = $cart->getTotalAmount();
        
        $this->assertEquals(250.0, $totalAmount->getAmount()); // 2*100 + 1*50
    }

    public function test_can_assign_cart_to_user()
    {
        $sessionId = SessionId::fromString('test-session');
        $cart = new Cart(sessionId: $sessionId);
        
        $cart->assignToUser(123);
        
        $this->assertEquals(123, $cart->getUserId());
        $this->assertNull($cart->getSessionId());
    }

    public function test_can_check_if_cart_is_expired()
    {
        $expiredDate = Carbon::now()->subDay();
        $cart = new Cart(expiresAt: $expiredDate);
        
        $this->assertTrue($cart->isExpired());
        
        $futureDate = Carbon::now()->addDay();
        $cart = new Cart(expiresAt: $futureDate);
        
        $this->assertFalse($cart->isExpired());
    }

    public function test_can_extend_expiration()
    {
        $cart = new Cart();
        $originalExpiration = $cart->getExpiresAt();
        
        $cart->extendExpiration(60);
        
        $this->assertTrue($cart->getExpiresAt()->greaterThan($originalExpiration));
    }

    public function test_can_convert_to_array()
    {
        $cart = new Cart(userId: 123);
        $productId = ProductId::fromInt(1);
        $unitPrice = Money::fromAmount(100.0);
        
        $item = new CartItem($productId, Quantity::fromInt(2), $unitPrice);
        $cart->addItem($item);
        
        $array = $cart->toArray();
        
        $this->assertIsArray($array);
        $this->assertEquals(123, $array['user_id']);
        $this->assertEquals(2, $array['items_count']);
        $this->assertEquals(200.0, $array['total_amount']);
        $this->assertFalse($array['is_empty']);
        $this->assertIsArray($array['items']);
        $this->assertCount(1, $array['items']);
    }
}