<script setup lang="ts">
import { onMounted, getCurrentInstance } from 'vue'

onMounted(() => {

  const vm = getCurrentInstance()
  const hookEl = (vm?.proxy?.$el as HTMLElement) || null
  const mountRoot = hookEl?.parentElement as HTMLElement | null
  
  if (!mountRoot) {
    return
  }

  // Ищем родительский элемент с data-vue-component="SliderProducts"
  const sliderContainer = mountRoot.closest('[data-vue-component="SliderProducts"]') as HTMLElement | null
  
  if (!sliderContainer) {
    return
  }

  // Ищем элементы в контейнере слайдера
  const container = sliderContainer.querySelector('.slider-card') as HTMLElement | null
  const items = sliderContainer.querySelector('.slider-card__items') as HTMLElement | null
  const viewport = sliderContainer.querySelector('.slider-card__viewport') as HTMLElement | null
  const prev = sliderContainer.querySelector('.slider-card__btn--prev') as HTMLButtonElement | null
  const next = sliderContainer.querySelector('.slider-card__btn--next') as HTMLButtonElement | null
  
  if (!container || !items || !viewport || !prev || !next) {
    return
  }

  // Настройка видимых карточек/шага из data-атрибутов контейнера
  const visible = Number(sliderContainer.getAttribute('data-visible')) || 4
  const step = Number(sliderContainer.getAttribute('data-step')) || visible
  viewport.style.setProperty('--visible', String(visible))

  const cards = Array.from(items.querySelectorAll('.product-card'))
  const total = cards.length
  let index = 0

  function measure() {
    if (!items || cards.length === 0 || !viewport) return { card: 0, gap: 0 }
    const first = cards[0] as HTMLElement | undefined
    if (!first) return { card: 0, gap: 0 }
    const viewportRect = viewport.getBoundingClientRect()
    
    // Рассчитываем точную ширину карточки с учетом viewport
    const cardWidth = viewportRect.width / visible
    const gap = 0 // Убираем gap для точной прокрутки
    
    return { card: cardWidth, gap }
  }

  function update() {
    if (total <= 0 || !items) return
    const { card, gap } = measure()
    
    // Проверяем, что размеры корректно рассчитаны
    if (card <= 0) {
      // Если размеры не рассчитаны, пробуем еще раз через небольшую задержку
      setTimeout(update, 100)
      return
    }
    
    // Рассчитываем точное смещение для ровной прокрутки
    const offsetPx = index * card
    items.style.transform = `translateX(-${offsetPx}px)`
    
    // Кнопки всегда активны для бесконечной прокрутки
    if (prev) prev.disabled = false
    if (next) next.disabled = false
    
    // Добавляем отладочную информацию
    console.log('Slider update:', { index, offsetPx, card, gap, total, visible })
  }

  function nextSlide() {
    const maxIndex = Math.max(0, total - visible)
    index = index + step
    
    // Если достигли конца, сразу возвращаемся в начало
    if (index > maxIndex) {
      index = 0
    }
    
    update()
  }

  function prevSlide() {
    // Если находимся в начале, переходим к концу
    if (index - step < 0) {
      const maxIndex = Math.max(0, total - visible)
      index = maxIndex
    } else {
      index = index - step
    }
    
    update()
  }

  // Добавляем обработчики событий
  prev.addEventListener('click', (e) => {
    e.preventDefault()
    e.stopPropagation()
    prevSlide()
  })
  
  next.addEventListener('click', (e) => {
    e.preventDefault()
    e.stopPropagation()
    nextSlide()
  })
  
  // Инициализация с задержкой для корректного расчета размеров
  setTimeout(() => {
    update()
  }, 100)
  
  // Обработчик изменения размера окна
  window.addEventListener('resize', () => {
    setTimeout(update, 100)
  })
})
</script>

<template></template>


