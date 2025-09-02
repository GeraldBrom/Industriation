import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import type { Auth } from '../domain/entities/Auth'
import { ApiAuth } from '../infrastructure/api/ApiAuth'
import { GetAuthUseCase } from '../application/useCase/GetAuthUseCase'

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref<Auth | null>(null)
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  
  // Dependencies
  const authRepository = new ApiAuth()
  const getAuthUseCase = new GetAuthUseCase(authRepository)
  
  // Getters
  const isAuthenticated = computed(() => !!user.value)
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isManager = computed(() => user.value?.role === 'manager')
  const isCustomer = computed(() => user.value?.role === 'customer')
  const isStaff = computed(() => isAdmin.value || isManager.value)
  const token = computed(() => localStorage.getItem('auth_token'))
  
  // Actions
  const fetchUser = async (): Promise<void> => {
    if (isLoading.value) return
    
    isLoading.value = true
    error.value = null
    
    try {
      user.value = await getAuthUseCase.execute()
    } catch (err: any) {
      error.value = err.message || 'Ошибка получения данных пользователя'
      user.value = null
      // Очищаем невалидный токен
      authRepository.clearToken()
    } finally {
      isLoading.value = false
    }
  }
  
  const login = async (phone: string, code: string): Promise<boolean> => {
    isLoading.value = true
    error.value = null
    
    try {
      const result = await authRepository.verifyCode(phone, code)
      
      if (result && result.success) {
        // Получаем данные пользователя после успешной авторизации
        await fetchUser()
        return true
      } else {
        error.value = result?.message || 'Ошибка авторизации'
        return false
      }
    } catch (err: any) {
      error.value = err.message || 'Ошибка авторизации'
      return false
    } finally {
      isLoading.value = false
    }
  }
  
  const logout = async (): Promise<void> => {
    isLoading.value = true
    
    try {
      await authRepository.logout()
    } catch (err) {
      console.warn('Ошибка при выходе:', err)
    } finally {
      user.value = null
      error.value = null
      isLoading.value = false
      
      // Перезагружаем страницу для полной очистки состояния
      window.location.reload()
    }
  }
  
  const sendCode = async (phone: string): Promise<boolean> => {
    isLoading.value = true
    error.value = null
    
    try {
      await authRepository.sendCode(phone)
      return true
    } catch (err: any) {
      error.value = err.message || 'Ошибка отправки кода'
      return false
    } finally {
      isLoading.value = false
    }
  }

  const verifyPhoneForRegistration = async (phone: string, code: string): Promise<boolean> => {
    isLoading.value = true
    error.value = null
    
    try {
      const result = await authRepository.verifyPhoneForRegistration(phone, code)
      
      if (result && result.success) {
        return true
      } else {
        error.value = result?.message || 'Ошибка подтверждения номера'
        return false
      }
    } catch (err: any) {
      error.value = err.message || 'Ошибка подтверждения номера'
      return false
    } finally {
      isLoading.value = false
    }
  }
  
  const clearError = (): void => {
    error.value = null
  }
  
  const setUser = (userData: Auth | null): void => {
    user.value = userData
  }
  
  // Инициализация при создании store
  const initialize = async (): Promise<void> => {
    // Проверяем, есть ли токен
    if (authRepository.hasToken()) {
      await fetchUser()
    }
  }
  
  return {
    // State
    user,
    isLoading,
    error,
    
    // Getters
    isAuthenticated,
    isAdmin,
    isManager,
    isCustomer,
    isStaff,
    token,
    
    // Actions
    fetchUser,
    login,
    logout,
    sendCode,
    verifyPhoneForRegistration,
    clearError,
    setUser,
    initialize
  }
})
