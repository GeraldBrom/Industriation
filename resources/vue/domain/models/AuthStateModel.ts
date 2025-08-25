export type AuthMode = 'login' | 'confirmation' | 'registration'

export interface AuthState {
  isOpen: boolean
  currentStep: 'phone' | 'code'
  phone: string
  code: string[]
  isLoading: boolean
  isResending: boolean
  canResend: boolean
  timeLeft: number
  blockTimeLeft: number
  isBlocked: boolean
  isPhoneFocused: boolean
  mode: AuthMode
  errors: {
    phone: string
    code: string
  }
  successMessage: string
}
