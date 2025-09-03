<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'

const showPopup = ref(false)
const popupRef = ref(null)
const buttonRef = ref(null)

// Определяем пропсы
interface Props {
  showOnProducts?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  showOnProducts: true
})

// Реактивные данные
const isVisible = ref(false)
const isFooterVisible = ref(false)

// Вычисляемые свойства
const panelClasses = computed(() => ({
  'catalog-floating-panel': true,
  'catalog-floating-panel--visible': isVisible.value && !isFooterVisible.value
}))

const handleFilters = () => {
  // Логика для открытия фильтров
  const sidebarToggle = document.querySelector('.sidebar-toggle') as HTMLElement
  if (sidebarToggle) {
    sidebarToggle.click()
  } else {
    // Альтернативный способ - показать/скрыть сайдбар
    const sidebar = document.querySelector('.sidebar-catalog') as HTMLElement
    if (sidebar) {
      sidebar.classList.toggle('sidebar-catalog--open')
    }
  }
}

// Проверка наличия товаров на странице
const checkProductsOnPage = () => {
  const productsGrid = document.querySelector('#products-grid')
  const hasProducts = productsGrid && productsGrid.children.length > 0
  
  if (props.showOnProducts && hasProducts) {
    isVisible.value = true
  } else {
    isVisible.value = false
  }
}

// Проверка видимости футера
const checkFooterVisibility = () => {
  const footer = document.querySelector('.site-footer')
  if (!footer) return

  const footerRect = footer.getBoundingClientRect()
  const windowHeight = window.innerHeight
  
  // Панель имеет высоту около 68px + 20px отступ снизу = 88px
  // Проверяем, виден ли футер в нижней части экрана с учетом высоты панели
  const panelHeight = 88
  const footerTopVisible = footerRect.top <= (windowHeight - panelHeight)
  
  isFooterVisible.value = footerTopVisible
}

// Функция для закрытия попапа при клике вне его
const handleClickOutside = (event: Event) => {
  if (!showPopup.value) return
  
  const target = event.target as HTMLElement
  const popup = popupRef.value as HTMLElement | null
  const button = buttonRef.value as HTMLElement | null
  
  // Проверяем, что клик не по попапу и не по кнопке
  if (popup && !popup.contains(target) && button && !button.contains(target)) {
    showPopup.value = false
  }
}

// Жизненный цикл
onMounted(() => {
  // Проверяем наличие товаров при монтировании
  checkProductsOnPage()
  
  // Проверяем видимость футера при монтировании
  checkFooterVisibility()
  
  // Наблюдаем за изменениями в DOM (для динамической загрузки товаров)
  const observer = new MutationObserver(() => {
    checkProductsOnPage()
  })
  
  const productsGrid = document.querySelector('#products-grid')
  if (productsGrid) {
    observer.observe(productsGrid, { childList: true, subtree: true })
  }
  
  // Добавляем обработчик прокрутки для отслеживания позиции футера
  const handleScroll = () => {
    checkFooterVisibility()
  }
  
  window.addEventListener('scroll', handleScroll, { passive: true })
  window.addEventListener('resize', handleScroll, { passive: true })
  
  // Добавляем обработчик для закрытия попапа при клике вне его
  document.addEventListener('click', handleClickOutside)
  
  // Сохраняем observer и обработчики для очистки
  ;(window as any).catalogFloatingPanelObserver = observer
  ;(window as any).catalogFloatingPanelScrollHandler = handleScroll
  ;(window as any).catalogFloatingPanelClickHandler = handleClickOutside
})

onUnmounted(() => {
  // Очищаем observer при размонтировании
  if ((window as any).catalogFloatingPanelObserver) {
    ;(window as any).catalogFloatingPanelObserver.disconnect()
  }
  
  // Очищаем обработчики прокрутки
  if ((window as any).catalogFloatingPanelScrollHandler) {
    window.removeEventListener('scroll', (window as any).catalogFloatingPanelScrollHandler)
    window.removeEventListener('resize', (window as any).catalogFloatingPanelScrollHandler)
  }
  
  // Очищаем обработчик клика
  if ((window as any).catalogFloatingPanelClickHandler) {
    document.removeEventListener('click', (window as any).catalogFloatingPanelClickHandler)
  }
})

// Экспортируем методы для внешнего использования
defineExpose({
  show: () => { isVisible.value = true },
  hide: () => { isVisible.value = false }
})
</script>

<template>
  <Teleport to="body">
    <div v-if="isVisible" :class="panelClasses">
      <!-- Контент панели -->
      <div class="catalog-floating-panel__content">
        <div class="catalog-floating-panel__buttons">
          <!-- Кнопка фильтры -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--filters"
            @click="handleFilters"
            title="Фильтры"
          >
            <img src="/assets/icons/ui/filter.svg" alt="Фильтры" width="17" height="17">
            <span>Фильтры</span>
          </button>

          <!-- Кнопка сравнения -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--compare"
            title="Сравнение"
          >
            <img src="/assets/icons/compare/compare-modal.svg" alt="Сравнение" width="20" height="20">
            <span>Сравнение</span>
          </button>

          <!-- Кнопка для юрлиц -->
          <div>
              <button 
              ref="buttonRef"
              @click="showPopup = !showPopup"
              class="catalog-floating-panel__button catalog-floating-panel__button--business"
              title="Для юридических лиц"
              >
              <img src="/assets/icons/catalog/inc-modal.svg" alt="Для юридических лиц" width="20" height="20">
              <span>Для юрлиц</span>
              </button>

            <div v-if="showPopup" ref="popupRef" class="catalog-floating-panel__popup">
              <div class="catalog-floating-panel__popup-content">
                <h3 class="catalog-floating-panel__popup-title">Для юридических лиц</h3>
                <div class="catalog-floating-panel__popup-text-wrapper">
                  <img src="/assets/icons/status/LikeBlack.svg" alt="" class="catalog-floating-panel__popup-icon">
                  <p class="catalog-floating-panel__popup-text">
                    Только оригинальные товары с гарантией
                  </p>
                </div>
                <div class="catalog-floating-panel__popup-text-wrapper">
                  <img src="/assets/icons/status/LikeBlack.svg" alt="" class="catalog-floating-panel__popup-icon">
                  <p class="catalog-floating-panel__popup-text">
                    Миллионы товаров: закроем заявку на 100%
                  </p>
                </div>
                <div class="catalog-floating-panel__popup-text-wrapper">
                  <img src="/assets/icons/status/LikeBlack.svg" alt="" class="catalog-floating-panel__popup-icon">
                  <p class="catalog-floating-panel__popup-text">
                    Оптовая система скидок
                  </p>
                </div>
                <a class="catalog-floating-panel__popup-button" href="/for-ul">
                  Узнать больше
                </a>
              </div>
            </div>
          </div>
         
        </div>
      </div>
    </div>
  </Teleport>
</template>

