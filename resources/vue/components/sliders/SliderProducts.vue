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
    if (!items) return { card: 0, gap: 0 }
    const first = cards[0] as HTMLElement | undefined
    if (!first) return { card: 0, gap: 0 }
    const rect = first.getBoundingClientRect()
    const styles = getComputedStyle(items)
    const gap = parseFloat(styles.gap || '0') || 0
    return { card: rect.width, gap }
  }

  function update() {
    if (total <= 0 || !items) return
    const { card, gap } = measure()
    const offsetPx = index * (card + gap)
    items.style.transform = `translateX(-${offsetPx}px)`
    
    // Кнопки всегда активны для бесконечной прокрутки
    if (prev) prev.disabled = false
    if (next) next.disabled = false
    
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
  
  // Инициализация
  update()
  window.addEventListener('resize', update)
})
</script>

<template></template>


