import { CartItem } from './CartItem.ts'
import { CartId } from '../value-objects/CartId.ts'
import { SessionId } from '../value-objects/SessionId.ts'

export class Cart {
  constructor(
    public readonly id: CartId | null,
    public readonly userId: number | null,
    public readonly sessionId: SessionId | null,
    public readonly totalAmount: number,
    public readonly currency: string,
    public readonly itemsCount: number,
    public readonly expiresAt: Date | null,
    public readonly items: CartItem[]
  ) {}

  static create(
    userId: number | null = null,
    sessionId: SessionId | null = null,
    currency: string = 'RUB'
  ): Cart {
    return new Cart(
      null,
      userId,
      sessionId,
      0,
      currency,
      0,
      null,
      []
    )
  }

  static fromApiResponse(data: any): Cart {
    return new Cart(
      data.id ? new CartId(data.id) : null,
      data.user_id || null,
      data.session_id ? new SessionId(data.session_id) : null,
      data.total_amount || 0,
      data.currency || 'RUB',
      data.items_count || 0,
      data.expires_at ? new Date(data.expires_at) : null,
      (data.items || []).map((item: any) => CartItem.fromApiResponse(item))
    )
  }

  isEmpty(): boolean {
    return this.items.length === 0
  }

  hasItem(productId: number): boolean {
    return this.items.some(item => item.productId === productId)
  }

  getItemQuantity(productId: number): number {
    const item = this.items.find(item => item.productId === productId)
    return item ? item.quantity : 0
  }

  getTotalItemsCount(): number {
    return this.items.reduce((total, item) => total + item.quantity, 0)
  }

  calculateTotalAmount(): number {
    return this.items.reduce((total, item) => total + item.totalPrice, 0)
  }

  toApiPayload(): any {
    return {
      id: this.id?.value || undefined,
      user_id: this.userId,
      session_id: this.sessionId?.value || undefined,
      total_amount: this.totalAmount,
      currency: this.currency,
      items_count: this.itemsCount,
      expires_at: this.expiresAt?.toISOString() || undefined,
      items: this.items.map(item => item.toApiPayload())
    }
  }
}