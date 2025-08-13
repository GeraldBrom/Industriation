<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted, watch, nextTick } from 'vue'

// Состояние модального окна
const isOpen = ref(false)
const isSubmitting = ref(false)
const isClosing = ref(false)

// Переменные для сохранения исходного состояния
let originalScrollY = 0

// Форма
const form = reactive({
  name: '',
  phone: '',
  email: '',
  message: ''
})

// Более простая функция получения ширины скроллбара
const getScrollbarWidth = (): number => {
  return window.innerWidth - document.documentElement.clientWidth
}

// Методы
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
  
  // Сброс формы
  Object.assign(form, {
    name: '',
    phone: '',
    email: '',
    message: ''
  })
  
  // Сбрасываем флаг закрытия
  setTimeout(() => {
    isClosing.value = false
  }, 150)
}

// Обработчик клика по overlay
const onOverlayClick = (event: Event) => {
  if (isClosing.value) return
  
  const target = event.target as HTMLElement
  const currentTarget = event.currentTarget as HTMLElement
  
  // Проверяем, что клик именно по overlay
  if (target === currentTarget && target.classList.contains('modal-overlay')) {
    close()
  }
}

const submitForm = async () => {
  if (isSubmitting.value) return
  
  isSubmitting.value = true
  
  try {
    console.log('Отправка формы:', form)
    
    // Имитация отправки
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    alert('Заявка успешно отправлена!')
    close()
  } catch (error) {
    console.error('Ошибка отправки формы:', error)
    alert('Произошла ошибка при отправке заявки. Попробуйте еще раз.')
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

          <!-- Правая колонка: форма -->
          <div class="modal-equipment-request__right">
            <button
              class="modal-equipment-request__close"
              type="button"
              @click.prevent="close"
              aria-label="Закрыть"
            >
              &times;
            </button>

            <form class="equipment-request-form" @submit.prevent="submitForm" novalidate>
              <div class="form-section">
                <label class="form-field">
                  <span class="form-field__label">Имя</span>
                  <input 
                    v-model="form.name"
                    class="form-field__input" 
                    type="text" 
                    name="name" 
                    placeholder="Введите ваше имя" 
                    required 
                  />
                </label>

                <label class="form-field">
                  <span class="form-field__label">Телефон</span>
                  <input 
                    v-model="form.phone"
                    class="form-field__input" 
                    type="tel" 
                    name="phone" 
                    placeholder="+7 (999) 123-45-67" 
                    required 
                    inputmode="tel" 
                  />
                </label>

                <label class="form-field">
                  <span class="form-field__label">Email</span>
                  <input 
                    v-model="form.email"
                    class="form-field__input" 
                    type="email" 
                    name="email" 
                    placeholder="example@email.com" 
                    required 
                  />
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
</style>
