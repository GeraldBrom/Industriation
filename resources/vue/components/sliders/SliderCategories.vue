<script setup lang="ts">
import { onMounted, getCurrentInstance, onUnmounted} from 'vue'

const DEFAULT_SPEED = 1;
let currentSpeed = DEFAULT_SPEED;
let position = 0;
let animationFrameId: number | null = null;

onMounted(() => {
  
  const vm = getCurrentInstance()
  const hookEl = (vm?.proxy?.$el as HTMLElement) || null
  const mountRoot = hookEl?.parentElement as HTMLElement | null
  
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

  // Простая функция автопрокрутки с transform
  function autoScroll() {
    if (wrapper) {
      // Двигаем позицию влево (прокрутка вправо)
      position -= currentSpeed;
      
      // Сбрасываем позицию когда прошли половину контента (дублированная часть)
      const halfWidth = wrapper.scrollWidth / 2;
      if (Math.abs(position) >= halfWidth) {
        position = 0;
      }
      
      // Применяем transform
      wrapper.style.transform = `translateX(${position}px)`;
      
      // Продолжаем анимацию
      animationFrameId = requestAnimationFrame(autoScroll);
    }
  }

  // Запускаем автопрокрутку с небольшой задержкой для инициализации DOM
  setTimeout(() => {
    animationFrameId = requestAnimationFrame(autoScroll)
  }, 500)
  
  // Очистка при размонтировании
  onUnmounted(() => {
    if (animationFrameId) {
      cancelAnimationFrame(animationFrameId)
      animationFrameId = null
    }
  })
})
</script>

<template></template>


