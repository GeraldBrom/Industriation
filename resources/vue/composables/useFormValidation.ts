import { ref, computed } from 'vue'
import { ValidationDomainService, type ValidationResult } from '../domain/services/ValidationDomainService.ts'

export interface FormField {
  value: string
  error: string
  isValid: boolean
}

export interface ValidationConfig {
  required?: boolean
  type?: 'email' | 'phone' | 'inn' | 'kpp'
  customValidator?: (value: string, allValues?: Record<string, string>) => ValidationResult
}

export function useFormValidation() {
  const fields = ref<Record<string, FormField>>({})
  const configs = ref<Record<string, ValidationConfig>>({})

  /**
   * Регистрирует поле для валидации
   */
  const registerField = (name: string, config: ValidationConfig = {}) => {
    fields.value[name] = {
      value: '',
      error: '',
      isValid: true
    }
    configs.value[name] = config
  }

  /**
   * Устанавливает значение поля
   */
  const setValue = (name: string, value: string) => {
    if (fields.value[name]) {
      // Применяем форматирование в зависимости от типа поля
      const config = configs.value[name]
      let formattedValue = value

      if (config?.type === 'phone') {
        formattedValue = ValidationDomainService.formatPhone(value)
      } else if (config?.type === 'inn') {
        formattedValue = ValidationDomainService.formatINN(value)
      } else if (config?.type === 'kpp') {
        formattedValue = ValidationDomainService.formatKPP(value)
      }

      fields.value[name].value = formattedValue
      clearError(name)
    }
  }

  /**
   * Валидирует конкретное поле
   */
  const validateField = (name: string): boolean => {
    const field = fields.value[name]
    const config = configs.value[name]
    
    if (!field || !config) return true

    let result: ValidationResult = { valid: true, message: '' }

    // Проверка обязательности
    if (config.required) {
      result = ValidationDomainService.validateRequired(field.value, name)
      if (!result.valid) {
        setError(name, result.message)
        return false
      }
    }

    // Проверка по типу
    if (field.value.trim() && config.type) {
      switch (config.type) {
        case 'email':
          result = ValidationDomainService.validateEmail(field.value)
          break
        case 'phone':
          result = ValidationDomainService.validatePhone(field.value)
          break
        case 'inn':
          result = ValidationDomainService.validateINN(field.value)
          break
        case 'kpp':
          // КПП валидируется с учетом ИНН
          const innField = fields.value['inn']
          const innValue = innField ? innField.value : ''
          result = ValidationDomainService.validateKPP(field.value, innValue)
          break
      }
    }

    // Кастомная валидация
    if (result.valid && config.customValidator) {
      const allValues = Object.keys(fields.value).reduce((acc, key) => {
        acc[key] = fields.value[key].value
        return acc
      }, {} as Record<string, string>)
      
      result = config.customValidator(field.value, allValues)
    }

    if (!result.valid) {
      setError(name, result.message)
      return false
    }

    clearError(name)
    return true
  }

  /**
   * Валидирует все поля
   */
  const validateAll = (): boolean => {
    let isValid = true
    
    Object.keys(fields.value).forEach(name => {
      if (!validateField(name)) {
        isValid = false
      }
    })
    
    return isValid
  }

  /**
   * Устанавливает ошибку для поля
   */
  const setError = (name: string, error: string) => {
    if (fields.value[name]) {
      fields.value[name].error = error
      fields.value[name].isValid = false
    }
  }

  /**
   * Очищает ошибку поля
   */
  const clearError = (name: string) => {
    if (fields.value[name]) {
      fields.value[name].error = ''
      fields.value[name].isValid = true
    }
  }

  /**
   * Очищает все ошибки
   */
  const clearAllErrors = () => {
    Object.keys(fields.value).forEach(name => {
      clearError(name)
    })
  }

  /**
   * Получает значение поля
   */
  const getValue = (name: string): string => {
    return fields.value[name]?.value || ''
  }

  /**
   * Получает ошибку поля
   */
  const getError = (name: string): string => {
    return fields.value[name]?.error || ''
  }

  /**
   * Проверяет валидность поля
   */
  const isFieldValid = (name: string): boolean => {
    return fields.value[name]?.isValid ?? true
  }

  /**
   * Получает все значения полей
   */
  const getAllValues = (): Record<string, string> => {
    return Object.keys(fields.value).reduce((acc, key) => {
      acc[key] = fields.value[key].value
      return acc
    }, {} as Record<string, string>)
  }

  /**
   * Сбрасывает все поля
   */
  const reset = () => {
    Object.keys(fields.value).forEach(name => {
      fields.value[name].value = ''
      fields.value[name].error = ''
      fields.value[name].isValid = true
    })
  }

  // Computed properties
  const isFormValid = computed(() => {
    return Object.values(fields.value).every(field => field.isValid && !field.error)
  })

  const hasErrors = computed(() => {
    return Object.values(fields.value).some(field => field.error)
  })

  return {
    // State
    fields: computed(() => fields.value),
    isFormValid,
    hasErrors,

    // Actions
    registerField,
    setValue,
    validateField,
    validateAll,
    setError,
    clearError,
    clearAllErrors,
    getValue,
    getError,
    isFieldValid,
    getAllValues,
    reset
  }
}
