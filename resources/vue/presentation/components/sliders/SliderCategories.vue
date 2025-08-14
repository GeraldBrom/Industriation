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
  
  // Критические стили уже загружены в <head>, поэтому инициализируем быстрее
  // Но даем небольшую задержку для стабильности
  setTimeout(initializeSlider, 100)
})

function initializeSlider() {
  // Проверяем, что анимация еще не запущена
  if (isAnimating) {
    return
  }

  // Получаем корневой элемент более надежным способом
  const hookEl = rootElement.value || document.querySelector('.vue-hook[data-vue-index]')
  
  if (!hookEl) {
    return
  }

  const mountRoot = hookEl.parentElement as HTMLElement | null
  
  if (!mountRoot) {
    return
  }

  // Ищем родительский элемент с data-vue-component="SliderCategories"
  const sliderContainer = mountRoot.closest('[data-vue-component="SliderCategories"]') as HTMLElement | null
  
  if (!sliderContainer) {
    return
  }

  // Ищем элементы в контейнере слайдера
  const wrapper = sliderContainer.querySelector('.slider-categories__content') as HTMLElement | null
  const container = sliderContainer.querySelector('.slider-categories__container') as HTMLElement | null
  
  if (!wrapper || !container) {
    return
  }

  // Проверяем размеры для отладки
  console.log('SliderCategories: размеры', {
    wrapperWidth: wrapper.scrollWidth,
    containerWidth: container.clientWidth,
    originalItems: wrapper.children.length
  })

  // Проверяем, что контент шире контейнера и требует дублирования
  if (wrapper.scrollWidth <= container.clientWidth) {
    console.log('SliderCategories: контент не требует прокрутки')
    return
  }

  // Даем время DOM для полной готовности перед дублированием
  setTimeout(() => {
    // Дублируем контент для бесконечной прокрутки
    duplicateContent(wrapper)
    
    // Проверяем размеры после дублирования
    console.log('SliderCategories: после дублирования', {
      wrapperWidth: wrapper.scrollWidth,
      containerWidth: container.clientWidth,
      totalItems: wrapper.children.length
    })
    
    // Проверяем, что дублирование произошло
    const originalCount = wrapper.querySelectorAll(':not([data-clone])').length
    const cloneCount = wrapper.querySelectorAll('[data-clone]').length
    console.log('SliderCategories: статистика дублирования', {
      оригинальные: originalCount,
      клоны: cloneCount,
      всего: wrapper.children.length
    })

    // Запускаем анимацию только после дублирования
    startAnimation()
  }, 100)

  // Функция для запуска анимации
  function startAnimation() {
    if (!container) return
    
    isAnimating = true
    
    // Запускаем автопрокрутку
    animationFrameId = requestAnimationFrame(autoScroll)
    console.log('SliderCategories: анимация запущена')

    // Добавляем обработчики для паузы при наведении
    container.addEventListener('mouseenter', () => {
      currentSpeed = DEFAULT_SPEED * 0.3
      console.log('SliderCategories: скорость замедлена')
    })
    
    container.addEventListener('mouseleave', () => {
      currentSpeed = DEFAULT_SPEED
      console.log('SliderCategories: скорость восстановлена')
    })
  }

  // Функция автопрокрутки с transform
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
        // Плавный сброс позиции
        position = 0
        wrapper.style.transition = 'transform 0.5s ease-out'
        wrapper.style.transform = `translateX(${position}px)`
        
        // Убираем transition после анимации
        setTimeout(() => {
          if (wrapper) {
            wrapper.style.transition = ''
          }
        }, 500)
        
        console.log('SliderCategories: сброс позиции', { position, halfWidth })
      }
      
      // Применяем transform
      wrapper.style.transform = `translateX(${position}px)`
      
      // Продолжаем анимацию только если компонент еще активен
      if (isAnimating) {
        animationFrameId = requestAnimationFrame(autoScroll)
      }
    } catch (error) {
      stopAnimation()
    }
  }
}

// Функция для дублирования контента
function duplicateContent(wrapper: HTMLElement) {
  // Проверяем, что контент еще не дублирован
  if (wrapper.children.length === 0) {
    console.log('SliderCategories: нет элементов для дублирования')
    return
  }

  // Получаем оригинальные элементы
  const originalItems = Array.from(wrapper.children)
  
  // Если элементов меньше 2, дублирование не нужно
  if (originalItems.length < 2) {
    console.log('SliderCategories: недостаточно элементов для дублирования')
    return
  }

  // Проверяем, что дублирование еще не было выполнено
  // (оригинальные элементы должны быть в первой половине)
  const totalItems = wrapper.children.length
  if (totalItems > originalItems.length * 2) {
    console.log('SliderCategories: контент уже дублирован')
    return
  }

  console.log('SliderCategories: начинаем дублирование', {
    originalCount: originalItems.length,
    currentTotal: totalItems
  })

  // Создаем копии элементов
  originalItems.forEach((item, index) => {
    const clone = item.cloneNode(true) as HTMLElement
    // Добавляем атрибут для идентификации клона
    clone.setAttribute('data-clone', 'true')
    wrapper.appendChild(clone)
    console.log(`SliderCategories: клонирован элемент ${index + 1}`)
  })

  console.log(`SliderCategories: дублировано ${originalItems.length} элементов`)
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
  stopAnimation()
})
</script>

<template>
  <div ref="rootElement" class="slider-categories-vue-component">
  </div>
</template>
