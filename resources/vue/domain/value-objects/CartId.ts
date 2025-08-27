export class CartId {
  constructor(public readonly value: number) {
    if (value <= 0) {
      throw new Error('Cart ID должен быть положительным числом')
    }
  }

  equals(other: CartId): boolean {
    return this.value === other.value
  }

  toString(): string {
    return this.value.toString()
  }
}
