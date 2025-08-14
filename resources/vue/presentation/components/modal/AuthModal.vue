<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted } from 'vue'

// Состояние модального окна
const isOpen = ref(false)
const isSubmitting = ref(false)

// Форма
const form = reactive({
  phone: '',
  code: ['', '', '', '']
})

// Состояние шага
const currentStep = ref<'phone' | 'code'>('phone')

// Методы
const open = () => {
  isOpen.value = true
  currentStep.value = 'phone'
  // Сброс формы
  Object.assign(form, {
    phone: '',
    code: ['', '', '', '']
  })
}

const close = () => {
  isOpen.value = false
}

const handlePhoneInput = (value: string) => {
  // Простая валидация телефона (только цифры)
  form.phone = value.replace(/\D/g, '').slice(0, 11)
}

const handleCodeInput = (index: number, value: string) => {
  if (value.length > 1) {
    // Если вставлено несколько символов
    const digits = value.replace(/\D/g, '').split('')
    for (let i = 0; i < 4 && i < digits.length; i++) {
      if (index + i < 4) {
        form.code[index + i] = digits[i]
      }
    }
  } else {
    form.code[index] = value.replace(/\D/g, '')
  }
}

const sendCode = () => {
  if (form.phone.length < 10) return
  
  isSubmitting.value = true
  
  // Имитация отправки кода
  setTimeout(() => {
    isSubmitting.value = false
    currentStep.value = 'code'
  }, 1000)
}

const verifyCode = () => {
  const code = form.code.join('')
  if (code.length < 4) return
  
  isSubmitting.value = true
  
  // Имитация проверки кода
  setTimeout(() => {
    isSubmitting.value = false
    alert('Успешная авторизация!')
    close()
  }, 1000)
}

const backToPhone = () => {
  currentStep.value = 'phone'
  form.code = ['', '', '', '']
}

const resendCode = () => {
  if (isSubmitting.value) return
  sendCode()
}

// Обработчик клавиши Escape
const handleEscape = (event: KeyboardEvent) => {
  if (event.key === 'Escape' && isOpen.value) {
    close()
  }
}

// Lifecycle hooks
onMounted(() => {
  document.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleEscape)
})

// Экспортируем методы для внешнего использования
defineExpose({
  open,
  close
})
</script>

<template>
  <Transition name="modal" appear>
    <div
      v-if="isOpen"
      class="modal-overlay"
      @click.self="close"
      role="dialog"
      aria-modal="true"
      aria-labelledby="auth-modal-title"
      :aria-hidden="!isOpen"
    >
      <div class="modal-content" @click.stop>
        <!-- Заголовок -->
        <div class="modal-header">
          <h3 id="auth-modal-title" class="modal-title">
            {{ currentStep === 'phone' ? 'Вход/Регистрация' : 'Подтверждение номера' }}
          </h3>
          <button class="modal-close" @click="close" type="button">✕</button>
        </div>

        <div class="modal-body">
          <form @submit.prevent="currentStep === 'phone' ? sendCode() : verifyCode()" class="auth-form">
            <!-- Поле ввода номера телефона -->
            <div v-if="currentStep === 'phone'" class="form-group">
              <div class="phone-input-container">
                <div class="floating-input-container">
                  <input
                    type="tel"
                    :value="form.phone"
                    class="form-control phone-input"
                    :class="{ 'has-value': form.phone.length > 0 }"
                    required
                    autocomplete="tel"
                    placeholder=" "
                    maxlength="11"
                    @input="(e) => handlePhoneInput((e.target as HTMLInputElement).value)"
                  />
                  <label 
                    class="floating-label" 
                    :class="{ floated: form.phone.length > 0 }"
                  >
                    Контактный телефон
                  </label>
                </div>
                <button
                  type="submit"
                  class="btn btn-primary phone-submit-btn"
                  :disabled="isSubmitting || form.phone.length < 10"
                >
                  {{ isSubmitting ? 'Отправляем...' : 'Получить код' }}
                </button>
              </div>
            </div>

            <!-- Поля ввода кода -->
            <div v-if="currentStep === 'code'" class="form-group">
              <p class="code-title">
                Введите код подтверждения из СМС
              </p>
              <div class="code-input-container">
                <input
                  v-for="(digit, index) in form.code"
                  :key="index"
                  type="text"
                  :value="digit"
                  class="form-control code-input"
                  placeholder=""
                  maxlength="1"
                  autocomplete="one-time-code"
                  inputmode="numeric"
                  pattern="[0-9]*"
                  required
                  @input="(e) => handleCodeInput(index, (e.target as HTMLInputElement).value)"
                />
                <div class="resend-btn-container">
                  <button
                    type="button"
                    class="btn btn-link resend-btn"
                    :disabled="isSubmitting"
                    @click="resendCode"
                  >
                    {{ isSubmitting ? "Отправляем..." : "Отправить повторно" }}
                  </button>
                </div>
              </div>
              
              <div class="form-actions">
                <button type="submit" class="btn btn-primary" :disabled="isSubmitting">
                  {{ isSubmitting ? 'Проверяем...' : 'Войти' }}
                </button>
                <button type="button" class="btn btn-link change-phone-btn" @click="backToPhone">
                  Изменить телефон
                </button>
              </div>
            </div>
          </form>

          <div class="submit-agreement">
            <p>
              Нажимая кнопку «Получить код», я соглашаюсь с условиями
              <a href="/privacy" target="_blank" rel="noopener">Политики конфиденциальности</a>
              и
              <a href="/terms" target="_blank" rel="noopener">Пользовательского соглашения</a>
            </p>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<style scoped>
/* CSS переходы для модального окна */
.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}
</style>
