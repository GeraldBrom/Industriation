/**
 * Доменный сервис для валидации данных
 */
export class ValidationDomainService {
  /**
   * Валидирует обязательное поле
   */
  static validateRequired(value: string, fieldName: string): { valid: boolean; message: string } {
    if (!value.trim()) {
      return { valid: false, message: `${fieldName} обязательно для заполнения` }
    }
    return { valid: true, message: '' }
  }

  /**
   * Валидирует email
   */
  static validateEmail(email: string): { valid: boolean; message: string } {
    if (!email.trim()) {
      return { valid: false, message: 'Email обязателен для заполнения' }
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(email)) {
      return { valid: false, message: 'Введите корректный email' }
    }
    return { valid: true, message: '' }
  }

  /**
   * Валидирует телефон
   */
  static validatePhone(phone: string): { valid: boolean; message: string } {
    if (!phone.trim()) {
      return { valid: false, message: 'Телефон обязателен для заполнения' }
    }
    const cleanPhone = phone.replace(/\D/g, '')
    if (cleanPhone.length < 10) {
      return { valid: false, message: 'Введите корректный номер телефона' }
    }
    return { valid: true, message: '' }
  }

  /**
   * Валидирует ИНН
   */
  static validateINN(inn: string): { valid: boolean; message: string } {
    if (!inn.trim()) {
      return { valid: false, message: 'ИНН обязателен для заполнения' }
    }
    const cleanInn = inn.replace(/\D/g, '')
    if (cleanInn.length !== 10 && cleanInn.length !== 12) {
      return { valid: false, message: 'ИНН должен содержать 10 или 12 цифр' }
    }
    return { valid: true, message: '' }
  }

  /**
   * Валидирует КПП
   */
  static validateKPP(kpp: string, inn: string): { valid: boolean; message: string } {
    const cleanInn = inn.replace(/\D/g, '')
    if (cleanInn.length !== 10) {
      return { valid: true, message: '' } // КПП не нужен для ИП
    }
    
    if (!kpp.trim()) {
      return { valid: false, message: 'КПП обязателен для юридических лиц' }
    }
    const cleanKpp = kpp.replace(/\D/g, '')
    if (cleanKpp.length !== 9) {
      return { valid: false, message: 'КПП должен содержать 9 цифр' }
    }
    return { valid: true, message: '' }
  }

  /**
   * Форматирует телефон
   */
  static formatPhone(value: string): string {
    let cleanValue = value.replace(/\D/g, '')
    
    if (cleanValue.length > 0) {
      if (cleanValue.startsWith('8')) {
        cleanValue = '7' + cleanValue.slice(1)
      }
      if (!cleanValue.startsWith('7')) {
        cleanValue = '7' + cleanValue
      }
    }
    
    let formattedValue = ''
    if (cleanValue.length > 0) {
      formattedValue = '+7'
      if (cleanValue.length > 1) {
        formattedValue += ' (' + cleanValue.slice(1, 4)
        if (cleanValue.length > 4) {
          formattedValue += ') ' + cleanValue.slice(4, 7)
          if (cleanValue.length > 7) {
            formattedValue += '-' + cleanValue.slice(7, 9)
            if (cleanValue.length > 9) {
              formattedValue += '-' + cleanValue.slice(9, 11)
            }
          }
        }
      }
    }
    
    return formattedValue
  }

  /**
   * Форматирует ИНН (только цифры и пробелы)
   */
  static formatINN(value: string): string {
    return value.replace(/[^\d\s]/g, '')
  }

  /**
   * Форматирует КПП (только цифры, максимум 9)
   */
  static formatKPP(value: string): string {
    return value.replace(/\D/g, '').substring(0, 9)
  }
}