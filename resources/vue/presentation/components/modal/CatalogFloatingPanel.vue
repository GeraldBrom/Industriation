<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'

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

const handleCompare = () => {
  // Логика для сравнения товаров - переход на страницу сравнения
  window.location.href = '/compare'
}

const handleContact = () => {
  // Логика для связи - открытие модального окна обратной связи
  const callUsButtons = document.querySelectorAll('.form-popup[data-type="send_order"]')
  if (callUsButtons.length > 0) {
    (callUsButtons[0] as HTMLElement).click()
  } else {
    // Альтернативный способ - прямой вызов модального окна
    if ((window as any).openCallUsModal) {
      (window as any).openCallUsModal()
    }
  }
}

const handleBusiness = () => {
  // Логика для юридических лиц - переход на специальную страницу
  window.location.href = '/business'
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
  
  // Сохраняем observer и обработчики для очистки
  ;(window as any).catalogFloatingPanelObserver = observer
  ;(window as any).catalogFloatingPanelScrollHandler = handleScroll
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
            <img src="/assets/icons/filter.svg" alt="Фильтры" width="17" height="17">
            <span>Фильтры</span>
          </button>

          <!-- Кнопка сравнения -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--compare"
            @click="handleCompare"
            title="Сравнение"
          >
            <img src="/assets/icons/compare-modal.svg" alt="Сравнение" width="20" height="20">
            <span>Сравнение</span>
          </button>

          <!-- Кнопка связаться -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--contact"
            @click="handleContact"
            title="Связаться с нами"
          >
            <img src="/assets/icons/call-us-modal.svg" alt="Связаться с нами" width="20" height="21">
            <span>Связаться</span>
          </button>

          <!-- Кнопка для юрлиц -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--business"
            @click="handleBusiness"
            title="Для юридических лиц"
          >
            <img src="/assets/icons/inc-modal.svg" alt="Для юридических лиц" width="20" height="21">
            <span>Для юрлиц</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

