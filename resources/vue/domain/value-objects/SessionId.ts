export class SessionId {
  constructor(public readonly value: string) {
    if (!value || value.trim().length === 0) {
      throw new Error('Session ID не может быть пустым')
    }
    if (value.length < 10) {
      throw new Error('Session ID должен содержать минимум 10 символов')
    }
  }

  equals(other: SessionId): boolean {
    return this.value === other.value
  }

  toString(): string {
    return this.value
  }
}
