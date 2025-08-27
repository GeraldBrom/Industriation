import { Cart } from '../entities/Cart.ts'
import { CartItem } from '../entities/CartItem.ts'
import { Quantity } from '../value-objects/Quantity.ts'
import { Product } from '../entities/Product.ts'

export class CartDomainService {
  /**
   * Добавить товар в корзину или увеличить количество если товар уже есть
   */
  static addItemToCart(
    cart: Cart, 
    product: Product, 
    quantity: number
  ): Cart {
    const qty = new Quantity(quantity)
    const existingItemIndex = cart.items.findIndex(
      item => item.productId === product.id
    )

    let newItems: CartItem[]

    if (existingItemIndex >= 0) {
      // Товар уже есть в корзине - увеличиваем количество
      const existingItem = cart.items[existingItemIndex]
      const newQuantity = existingItem.quantity + qty.value
      const updatedItem = existingItem.updateQuantity(newQuantity)
      
      newItems = [...cart.items]
      newItems[existingItemIndex] = updatedItem
    } else {
      // Новый товар - добавляем в корзину
      const newItem = CartItem.create(
        product.id,
        qty.value,
        product.price,
        cart.currency,
        product
      )
      newItems = [...cart.items, newItem]
    }

    return this.recalculateCart(cart, newItems)
  }

  /**
   * Обновить количество товара в корзине
   */
  static updateItemQuantity(
    cart: Cart, 
    productId: number, 
    quantity: number
  ): Cart {
    const qty = new Quantity(quantity)
    const itemIndex = cart.items.findIndex(item => item.productId === productId)

    if (itemIndex === -1) {
      throw new Error('Товар не найден в корзине')
    }

    const newItems = [...cart.items]
    
    if (qty.isZero()) {
      // Удаляем товар если количество = 0
      newItems.splice(itemIndex, 1)
    } else {
      // Обновляем количество
      const existingItem = cart.items[itemIndex]
      newItems[itemIndex] = existingItem.updateQuantity(qty.value)
    }

    return this.recalculateCart(cart, newItems)
  }

  /**
   * Удалить товар из корзины
   */
  static removeItemFromCart(cart: Cart, productId: number): Cart {
    const newItems = cart.items.filter(item => item.productId !== productId)
    return this.recalculateCart(cart, newItems)
  }

  /**
   * Очистить корзину
   */
  static clearCart(cart: Cart): Cart {
    return this.recalculateCart(cart, [])
  }

  /**
   * Объединить две корзины
   */
  static mergeCarts(userCart: Cart, sessionCart: Cart): Cart {
    let mergedItems = [...userCart.items]

    // Добавляем товары из сессионной корзины
    for (const sessionItem of sessionCart.items) {
      const existingItemIndex = mergedItems.findIndex(
        item => item.productId === sessionItem.productId
      )

      if (existingItemIndex >= 0) {
        // Товар уже есть - увеличиваем количество
        const existingItem = mergedItems[existingItemIndex]
        const newQuantity = existingItem.quantity + sessionItem.quantity
        mergedItems[existingItemIndex] = existingItem.updateQuantity(newQuantity)
      } else {
        // Новый товар - добавляем
        mergedItems.push(sessionItem)
      }
    }

    return this.recalculateCart(userCart, mergedItems)
  }

  /**
   * Пересчитать итоги корзины
   */
  private static recalculateCart(cart: Cart, items: CartItem[]): Cart {
    const totalAmount = items.reduce((sum, item) => sum + item.totalPrice, 0)
    const itemsCount = items.reduce((sum, item) => sum + item.quantity, 0)

    return new Cart(
      cart.id,
      cart.userId,
      cart.sessionId,
      totalAmount,
      cart.currency,
      itemsCount,
      cart.expiresAt,
      items
    )
  }

  /**
   * Валидация корзины
   */
  static validateCart(cart: Cart): { isValid: boolean; errors: string[] } {
    const errors: string[] = []

    if (cart.items.length === 0) {
      errors.push('Корзина пуста')
    }

    for (const item of cart.items) {
      if (!item.isValidQuantity()) {
        errors.push(`Некорректное количество для товара ${item.productId}`)
      }
    }

    const calculatedTotal = cart.calculateTotalAmount()
    if (Math.abs(cart.totalAmount - calculatedTotal) > 0.01) {
      errors.push('Некорректная сумма корзины')
    }

    return {
      isValid: errors.length === 0,
      errors
    }
  }
}
