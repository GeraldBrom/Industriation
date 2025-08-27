export class CartItemId {
  constructor(public readonly value: number) {
    if (value <= 0) {
      throw new Error('Cart Item ID должен быть положительным числом')
    }
  }

  equals(other: CartItemId): boolean {
    return this.value === other.value
  }

  toString(): string {
    return this.value.toString()
  }
}
