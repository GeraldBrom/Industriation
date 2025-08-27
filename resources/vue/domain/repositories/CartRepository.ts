import { Cart } from '../entities/Cart.ts'
import { CartId } from '../value-objects/CartId.ts'
import { SessionId } from '../value-objects/SessionId.ts'

export interface CartRepository {
  /**
   * Получить корзину по ID
   */
  findById(id: CartId): Promise<Cart | null>

  /**
   * Получить корзину пользователя
   */
  findByUserId(userId: number): Promise<Cart | null>

  /**
   * Получить корзину по session ID
   */
  findBySessionId(sessionId: SessionId): Promise<Cart | null>

  /**
   * Получить текущую корзину (пользователя или сессии)
   */
  getCurrentCart(): Promise<Cart | null>

  /**
   * Сохранить корзину
   */
  save(cart: Cart): Promise<Cart>

  /**
   * Добавить товар в корзину
   */
  addItem(productId: number, quantity: number): Promise<Cart>

  /**
   * Обновить количество товара в корзине
   */
  updateItemQuantity(productId: number, quantity: number): Promise<Cart>

  /**
   * Удалить товар из корзины
   */
  removeItem(productId: number): Promise<Cart>

  /**
   * Очистить корзину
   */
  clear(): Promise<Cart>

  /**
   * Объединить корзины (например, при авторизации)
   */
  merge(): Promise<Cart>
}
