<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted, watch, nextTick } from 'vue'

// Состояние модального окна
const isOpen = ref(false)
const isSubmitting = ref(false)
const isClosing = ref(false)

// Состояние уведомления об успехе
const showSuccess = ref(false)

// Переменные для сохранения исходного состояния
let originalScrollY = 0

// Форма
const form = reactive({
  name: '',
  phone: '',
  email: '',
  message: ''
})

// Ошибки валидации
const errors = reactive({
  name: '',
  phone: '',
  email: '',
  message: ''
})

// Функция валидации
const validateForm = (): boolean => {
  // Сброс ошибок
  Object.keys(errors).forEach(key => {
    errors[key] = ''
  })

  let isValid = true

  // Валидация имени
  if (!form.name.trim()) {
    errors.name = 'Поле "Имя" обязательно для заполнения'
    isValid = false
  } else if (form.name.trim().length < 2) {
    errors.name = 'Имя должно содержать минимум 2 символа'
    isValid = false
  }

  // Валидация телефона
  if (!form.phone.trim()) {
    errors.phone = 'Поле "Телефон" обязательно для заполнения'
    isValid = false
  } else if (form.phone.trim().length < 10) {
    errors.phone = 'Номер телефона слишком короткий'
    isValid = false
  }

  // Валидация email
  if (!form.email.trim()) {
    errors.email = 'Поле "Email" обязательно для заполнения'
    isValid = false
  } else {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(form.email.trim())) {
      errors.email = 'Некорректный формат email'
      isValid = false
    }
  }

  return isValid
}

// Более простая функция получения ширины скроллбара
const getScrollbarWidth = (): number => {
  return window.innerWidth - document.documentElement.clientWidth
}

// Методы для основного модального окна
const open = () => {
  if (isClosing.value) return
  isOpen.value = true
}

const close = async () => {
  if (isClosing.value) return
  
  isClosing.value = true
  isOpen.value = false
  
  // Ждем завершения реактивности
  await nextTick()
  
  // Сброс формы и ошибок
  Object.assign(form, {
    name: '',
    phone: '',
    email: '',
    message: ''
  })
  
  Object.assign(errors, {
    name: '',
    phone: '',
    email: '',
    message: ''
  })
  
  // Сбрасываем состояние успеха
  showSuccess.value = false
  
  // Сбрасываем флаг закрытия
  setTimeout(() => {
    isClosing.value = false
  }, 150)
}

// Методы для уведомления об успехе
const displaySuccess = () => {
  showSuccess.value = true
  
  // Автоматическое закрытие через 3 секунды
  setTimeout(() => {
    close()
  }, 1500)
}

const submitForm = async () => {
  if (isSubmitting.value) return
  
  // Валидация формы
  if (!validateForm()) {
    return
  }
  
  isSubmitting.value = true
  
  try {
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    
    const response = await fetch('/api/contacts/form', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(csrfToken && { 'X-CSRF-TOKEN': csrfToken })
      },
      credentials: 'include',
      body: JSON.stringify({
        name: form.name,
        phone: form.phone,
        email: form.email,
        message: form.message
      })
    })
    
    const result = await response.json()
    
    if (response.ok && result.success) {
      displaySuccess()
    } else {
      alert(result.message || 'Произошла ошибка при отправке заявки. Попробуйте еще раз.')
    }
  } catch (error) {
    alert('Произошла ошибка при отправке заявки. Проверьте подключение к интернету и попробуйте еще раз.')
  } finally {
    isSubmitting.value = false
  }
}

// Обработчик клавиши Escape
const handleEscape = (event: KeyboardEvent) => {
  if (event.key === 'Escape' && isOpen.value && !isClosing.value) {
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

// Отслеживаем изменения состояния модального окна
watch(isOpen, (newValue) => {
  if (typeof document === 'undefined') return

  if (newValue) {
    // Модальное окно открывается
    originalScrollY = window.scrollY
    
    // Получаем ширину скроллбара
    const scrollbarWidth = getScrollbarWidth()
    
    // Устанавливаем CSS переменные
    document.documentElement.style.setProperty('--scrollbar-width', `${scrollbarWidth}px`)
    document.documentElement.style.setProperty('--scroll-y', `-${originalScrollY}px`)
    
    // Добавляем класс к body
    document.body.classList.add('modal-open')
    
  } else {
    // Модальное окно закрывается
    
    // Убираем класс
    document.body.classList.remove('modal-open')
    
    // Восстанавливаем скролл
    window.scrollTo(0, originalScrollY)
    
    // Убираем CSS переменные
    document.documentElement.style.removeProperty('--scrollbar-width')
    document.documentElement.style.removeProperty('--scroll-y')
  }
})

// Экспортируем методы для внешнего использования
defineExpose({
  open,
  close
})
</script>

<template>
  <!-- Убираем Teleport и рендерим модальное окно напрямую -->
  <Transition name="modal" appear>
    <div
      v-if="isOpen"
      class="modal-overlay"
      @click.self="close"
      role="dialog"
      aria-modal="true"
      aria-labelledby="equipment-request-title"
      :aria-hidden="!isOpen"
    >
      <div class="modal-equipment-request" @click.stop>
        <div class="modal-equipment-request__content">
          <!-- Левая колонка: информация + загрузка файлов -->
          <div class="modal-equipment-request__left">
            <h3 id="equipment-request-title" class="equipment-title">
              Оставить заявку на подбор оборудования
            </h3>
            <p class="equipment-subtitle">Хотите сэкономить время?</p>
            <p class="equipment-description">
              Напишите, какое оборудование вам нужно, и мы подготовим для вас коммерческое
              предложение с ценами, сроками поставки и всей необходимой информацией.
            </p>
            <p class="equipment-note">
              Укажите список нужного оборудования в поле «Комментарий» или прикрепите файл со спецификациями
            </p>

            <!-- Заглушки зон загрузки файлов -->
            <div class="file-upload-section">
              <div class="file-upload-area">
                <div class="file-upload-zone" tabindex="0" aria-label="Загрузка спецификации">
                  <div class="upload-icon">📄</div>
                  <div class="upload-content">
                    <div class="upload-text">Загрузите спецификацию или перетащите её сюда</div>
                    <div class="upload-hint">не более 10 МБ (.pdf, .doc, .docx, .xls, .xlsx)</div>
                  </div>
                </div>
              </div>

              <div class="file-upload-area">
                <div class="file-upload-zone" tabindex="0" aria-label="Загрузка реквизитов">
                  <div class="upload-icon">📋</div>
                  <div class="upload-content">
                    <div class="upload-text">Загрузите реквизиты или перетащите их сюда</div>
                    <div class="upload-hint">не более 10 МБ (.pdf, .doc, .docx, .xls, .xlsx)</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Правая колонка: форма или сообщение об успехе -->
          <div class="modal-equipment-request__right">
            <button
              class="modal-equipment-request__close"
              type="button"
              @click.prevent="close"
              aria-label="Закрыть"
            >
              &times;
            </button>

            <!-- Сообщение об успехе -->
            <div v-if="showSuccess" class="success-content">
              <div class="success-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <circle cx="12" cy="12" r="10" fill="#10B981"/>
                  <path d="m9 12 2 2 4-4" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </div>
              
              <h3 class="success-title">
                Заявка отправлена
              </h3>
              
              <p class="success-description">
                Мы свяжемся с вами в ближайшее время
              </p>
            </div>

            <!-- Форма -->
            <form v-else class="equipment-request-form" @submit.prevent="submitForm" novalidate>
              <div class="form-section">
                <label class="form-field">
                  <span class="form-field__label">Имя</span>
                  <input 
                    v-model="form.name"
                    class="form-field__input" 
                    :class="{ 'form-field__input--error': errors.name }"
                    type="text" 
                    name="name" 
                    placeholder="Введите ваше имя" 
                    required 
                  />
                  <div v-if="errors.name" class="form-field__error">{{ errors.name }}</div>
                </label>

                <label class="form-field">
                  <span class="form-field__label">Телефон</span>
                  <input 
                    v-model="form.phone"
                    class="form-field__input" 
                    :class="{ 'form-field__input--error': errors.phone }"
                    type="tel" 
                    name="phone" 
                    placeholder="+7 (999) 123-45-67" 
                    required 
                    inputmode="tel" 
                  />
                  <div v-if="errors.phone" class="form-field__error">{{ errors.phone }}</div>
                </label>

                <label class="form-field">
                  <span class="form-field__label">Email</span>
                  <input 
                    v-model="form.email"
                    class="form-field__input" 
                    :class="{ 'form-field__input--error': errors.email }"
                    type="email" 
                    name="email" 
                    placeholder="example@email.com" 
                    required 
                  />
                  <div v-if="errors.email" class="form-field__error">{{ errors.email }}</div>
                </label>

                <label class="form-field">
                  <span class="form-field__label">Комментарий</span>
                  <textarea 
                    v-model="form.message"
                    class="form-field__textarea" 
                    name="message" 
                    rows="3" 
                    placeholder="Опишите нужное оборудование"
                  ></textarea>
                </label>
              </div>

              <div class="form-actions">
                <button type="submit" class="submit-button" :disabled="isSubmitting">
                  {{ isSubmitting ? 'Отправка...' : 'Отправить' }}
                </button>
              </div>

              <p class="privacy-notice">
                Нажимая кнопку «Отправить», я соглашаюсь с условиями
                <a href="/privacy" target="_blank" rel="noopener">Политики конфиденциальности</a>
                и
                <a href="/personal" target="_blank" rel="noopener">Пользовательского соглашения</a>
              </p>
            </form>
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

/* Стили для ошибок валидации */
.form-field__input--error {
  border-color: #dc3545 !important;
  box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
}

.form-field__error {
  color: #dc3545;
  font-size: 0.875rem;
  margin-top: 0.25rem;
  display: block;
}

/* Стили для сообщения об успехе внутри формы */
.success-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  padding: 40px 20px;
  height: 100%;
  min-height: 400px;
}

.success-icon {
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.success-title {
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 12px;
  line-height: 1.3;
}

.success-description {
  font-size: 1rem;
  color: #fff;
  margin: 0;
  line-height: 1.4;
}
</style>
