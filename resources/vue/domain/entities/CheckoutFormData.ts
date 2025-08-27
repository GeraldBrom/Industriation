export interface CustomerData {
  firstname: string
  lastname: string
  email: string
  phone: string
}

export interface ShippingData {
  method: string
  city: string
  address: string
}

export interface PaymentData {
  inn: string
  kpp: string
}

export interface CheckoutFormData {
  customer: CustomerData
  shipping: ShippingData
  payment: PaymentData
}

export interface ValidationResult {
  valid: boolean
  message?: string
}

export interface FieldValidationState {
  shippingCity: boolean
  shippingAddress: boolean
  paymentInn: boolean
  paymentKpp: boolean
  customerFirstname: boolean
  customerLastname: boolean
  customerEmail: boolean
  customerPhone: boolean
}

export interface ValidationErrors {
  shippingCity: string
  shippingAddress: string
  paymentInn: string
  paymentKpp: string
  customerFirstname: string
  customerLastname: string
  customerEmail: string
  customerPhone: string
}
