import { CartItemId } from '../value-objects/CartItemId.ts'
import { Quantity } from '../value-objects/Quantity.ts'
import { Product } from './Product.ts'

export class CartItem {
  constructor(
    public readonly id: CartItemId | null,
    public readonly productId: number,
    public readonly quantity: number,
    public readonly unitPrice: number,
    public readonly totalPrice: number,
    public readonly currency: string,
    public readonly product?: Product
  ) {}

  static create(
    productId: number,
    quantity: number,
    unitPrice: number,
    currency: string = 'RUB',
    product?: Product
  ): CartItem {
    const qty = new Quantity(quantity)
    const totalPrice = unitPrice * qty.value

    return new CartItem(
      null,
      productId,
      qty.value,
      unitPrice,
      totalPrice,
      currency,
      product
    )
  }

  static fromApiResponse(data: any): CartItem {
    return new CartItem(
      data.id ? new CartItemId(data.id) : null,
      data.product_id,
      data.quantity,
      data.unit_price,
      data.total_price,
      data.currency || 'RUB',
      data.product ? Product.fromApiResponse(data.product) : undefined
    )
  }

  updateQuantity(newQuantity: number): CartItem {
    const qty = new Quantity(newQuantity)
    const newTotalPrice = this.unitPrice * qty.value

    return new CartItem(
      this.id,
      this.productId,
      qty.value,
      this.unitPrice,
      newTotalPrice,
      this.currency,
      this.product
    )
  }

  calculateTotalPrice(): number {
    return this.unitPrice * this.quantity
  }

  isValidQuantity(): boolean {
    return this.quantity > 0
  }

  toApiPayload(): any {
    return {
      id: this.id?.value || undefined,
      product_id: this.productId,
      quantity: this.quantity,
      unit_price: this.unitPrice,
      total_price: this.totalPrice,
      currency: this.currency,
      product: this.product?.toApiPayload()
    }
  }
}
