export class Quantity {
  constructor(public readonly value: number) {
    if (value < 0) {
      throw new Error('Количество не может быть отрицательным')
    }
    if (!Number.isInteger(value)) {
      throw new Error('Количество должно быть целым числом')
    }
  }

  add(other: Quantity): Quantity {
    return new Quantity(this.value + other.value)
  }

  subtract(other: Quantity): Quantity {
    const result = this.value - other.value
    if (result < 0) {
      throw new Error('Результат вычитания не может быть отрицательным')
    }
    return new Quantity(result)
  }

  isZero(): boolean {
    return this.value === 0
  }

  isPositive(): boolean {
    return this.value > 0
  }

  equals(other: Quantity): boolean {
    return this.value === other.value
  }

  toString(): string {
    return this.value.toString()
  }
}
