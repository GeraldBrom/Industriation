<script setup lang="ts">
import { onMounted, onUnmounted, ref, nextTick } from 'vue'

const DEFAULT_SPEED = 1
let currentSpeed = DEFAULT_SPEED
let position = 0
let animationFrameId: number | null = null
let isAnimating = false

// Реактивная ссылка на корневой элемент
const rootElement = ref<HTMLElement | null>(null)

onMounted(async () => {
  // Ждем полной инициализации DOM
  await nextTick()
  
  // Даем время для завершения других инициализаций
  setTimeout(initializeSlider, 600) // Увеличиваем задержку
})

function initializeSlider() {
  // Проверяем, что анимация еще не запущена
  if (isAnimating) {
    console.log('Slider уже инициализирован')
    return
  }

  // Получаем корневой элемент более надежным способом
  const hookEl = rootElement.value || document.querySelector('.vue-hook[data-vue-index]')
  
  if (!hookEl) {
    console.warn('Hook element не найден')
    return
  }

  const mountRoot = hookEl.parentElement as HTMLElement | null
  
  if (!mountRoot) {
    console.warn('Mount root не найден')
    return
  }

  // Ищем родительский элемент с data-vue-component="SliderCategories"
  const sliderContainer = mountRoot.closest('[data-vue-component="SliderCategories"]') as HTMLElement | null
  
  if (!sliderContainer) {
    console.warn('Slider container не найден')
    return
  }

  // Ищем элементы в контейнере слайдера
  const wrapper = sliderContainer.querySelector('.slider-categories__content') as HTMLElement | null
  const container = sliderContainer.querySelector('.slider-categories__container') as HTMLElement | null
  
  if (!wrapper || !container) {
    console.warn('Wrapper или container не найдены')
    return
  }

  console.log('Инициализация слайдера успешна')
  isAnimating = true

  // Простая функция автопрокрутки с transform
  function autoScroll() {
    // Проверяем, что анимация все еще должна работать
    if (!isAnimating || !wrapper) {
      return
    }

    try {
      // Двигаем позицию влево (прокрутка вправо)
      position -= currentSpeed
      
      // Сбрасываем позицию когда прошли половину контента (дублированная часть)
      const halfWidth = wrapper.scrollWidth / 2
      if (Math.abs(position) >= halfWidth) {
        position = 0
      }
      
      // Применяем transform
      wrapper.style.transform = `translateX(${position}px)`
      
      // Продолжаем анимацию только если компонент еще активен
      if (isAnimating) {
        animationFrameId = requestAnimationFrame(autoScroll)
      }
    } catch (error) {
      console.error('Ошибка в автопрокрутке:', error)
      stopAnimation()
    }
  }

  // Запускаем автопрокрутку
  animationFrameId = requestAnimationFrame(autoScroll)
}

function stopAnimation() {
  isAnimating = false
  if (animationFrameId) {
    cancelAnimationFrame(animationFrameId)
    animationFrameId = null
  }
}

// Очистка при размонтировании
onUnmounted(() => {
  console.log('Размонтирование слайдера')
  stopAnimation()
})
</script>

<template>
  <div ref="rootElement" class="slider-categories-vue-component">
    <!-- Контент компонента, если нужен -->
  </div>
</template>
