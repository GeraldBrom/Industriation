// Общие типы для компонентов
export interface ComponentProps {
  id?: string
  class?: string
  disabled?: boolean
}

// Типы для форм
export interface FormField {
  name: string
  label: string
  type: 'text' | 'email' | 'password' | 'number' | 'select' | 'textarea' | 'checkbox' | 'radio'
  value?: any
  placeholder?: string
  required?: boolean
  rules?: ValidationRule[]
  options?: SelectOption[]
}

export interface SelectOption {
  value: any
  label: string
  disabled?: boolean
}

export interface ValidationRule {
  type: 'required' | 'email' | 'min' | 'max' | 'pattern'
  value?: any
  message: string
}

export interface FormErrors {
  [key: string]: string[]
}

// Типы для уведомлений
export interface Notification {
  id: string
  type: 'success' | 'error' | 'warning' | 'info'
  title: string
  message?: string
  duration?: number
  persistent?: boolean
  actions?: NotificationAction[]
}

export interface NotificationAction {
  label: string
  action: () => void
  style?: 'primary' | 'secondary' | 'danger'
}

// Типы для модальных окон
export interface ModalOptions {
  size?: 'sm' | 'md' | 'lg' | 'xl'
  closable?: boolean
  persistent?: boolean
  backdrop?: boolean
}

// Типы для загрузки данных
export interface LoadingState {
  loading: boolean
  error?: string | null
  success?: boolean
}

// Типы для пагинации
export interface PaginationOptions {
  page: number
  per_page: number
  total: number
  last_page: number
}

// Утилитарные типы
export type EventHandler<T = Event> = (event: T) => void
export type AsyncEventHandler<T = Event> = (event: T) => Promise<void>

export interface KeyValuePair<T = any> {
  [key: string]: T
}
