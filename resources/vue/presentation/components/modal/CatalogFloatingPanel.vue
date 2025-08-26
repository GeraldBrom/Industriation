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
const isMinimized = ref(false)

// Вычисляемые свойства
const panelClasses = computed(() => ({
  'catalog-floating-panel': true,
  'catalog-floating-panel--visible': isVisible.value,
  'catalog-floating-panel--minimized': isMinimized.value
}))

// Методы
const togglePanel = () => {
  isMinimized.value = !isMinimized.value
}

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

// Жизненный цикл
onMounted(() => {
  // Проверяем наличие товаров при монтировании
  checkProductsOnPage()
  
  // Наблюдаем за изменениями в DOM (для динамической загрузки товаров)
  const observer = new MutationObserver(() => {
    checkProductsOnPage()
  })
  
  const productsGrid = document.querySelector('#products-grid')
  if (productsGrid) {
    observer.observe(productsGrid, { childList: true, subtree: true })
  }
  
  // Сохраняем observer для очистки
  ;(window as any).catalogFloatingPanelObserver = observer
})

onUnmounted(() => {
  // Очищаем observer при размонтировании
  if ((window as any).catalogFloatingPanelObserver) {
    ;(window as any).catalogFloatingPanelObserver.disconnect()
  }
})

// Экспортируем методы для внешнего использования
defineExpose({
  show: () => { isVisible.value = true },
  hide: () => { isVisible.value = false },
  toggle: togglePanel
})
</script>

<template>
  <Teleport to="body">
    <div v-if="isVisible" :class="panelClasses">
      <!-- Кнопка сворачивания/разворачивания -->
      <button 
        class="catalog-floating-panel__toggle"
        @click="togglePanel"
        :aria-label="isMinimized ? 'Развернуть панель' : 'Свернуть панель'"
      >
        <svg 
          :class="{ 'rotated': isMinimized }" 
          width="16" 
          height="16" 
          viewBox="0 0 24 24" 
          fill="none" 
          xmlns="http://www.w3.org/2000/svg"
        >
          <path d="M18 15L12 9L6 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </button>

      <!-- Контент панели -->
      <div class="catalog-floating-panel__content" v-show="!isMinimized">
        <div class="catalog-floating-panel__buttons">
          <!-- Кнопка фильтры -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--filters"
            @click="handleFilters"
            title="Фильтры"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M22 3H2L10 12.46V19L14 21V12.46L22 3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Фильтры</span>
          </button>

          <!-- Кнопка сравнения -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--compare"
            @click="handleCompare"
            title="Сравнение"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M9 11H15M9 15H15M17 21H7C5.89543 21 5 20.1046 5 19V5C5 3.89543 5.89543 3 7 3H12.5858C12.851 3 13.1054 3.10536 13.2929 3.29289L18.7071 8.70711C18.8946 8.89464 19 9.149 19 9.41421V19C19 20.1046 18.1046 21 17 21Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Сравнение</span>
          </button>

          <!-- Кнопка связаться -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--contact"
            @click="handleContact"
            title="Связаться с нами"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M22 12C22 17.5228 17.5228 22 12 22C10.3596 22 8.77516 21.6039 7.35418 20.8583L2 22L3.14168 16.6458C2.39625 15.2248 2 13.6404 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M8 14L16 6M8 6H16V14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Связаться</span>
          </button>

          <!-- Кнопка для юрлиц -->
          <button 
            class="catalog-floating-panel__button catalog-floating-panel__button--business"
            @click="handleBusiness"
            title="Для юридических лиц"
          >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M3 21H21M5 21V7L12 3L19 7V21M9 9H10M14 9H15M9 13H10M14 13H15M9 17H10M14 17H15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Для юрлиц</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.catalog-floating-panel {
  position: fixed;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%) translateY(100%);
  background: #ffffff;
  border-radius: 20px;
  box-shadow: 
    0 10px 40px rgba(0, 0, 0, 0.1),
    0 4px 20px rgba(0, 0, 0, 0.08),
    0 2px 8px rgba(0, 0, 0, 0.06);
  z-index: 9999;
  min-width: 320px;
  max-width: 600px;
  width: 90%;
  transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  opacity: 0;
  pointer-events: none;
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.catalog-floating-panel--visible {
  transform: translateX(-50%) translateY(0);
  opacity: 1;
  pointer-events: all;
}

.catalog-floating-panel--minimized {
  transform: translateX(-50%) translateY(calc(100% - 70px));
}

.catalog-floating-panel__toggle {
  position: absolute;
  top: 16px;
  right: 20px;
  background: rgba(255, 255, 255, 0.9);
  border: none;
  cursor: pointer;
  padding: 10px;
  border-radius: 50%;
  color: #666;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1;
  width: 40px;
  height: 40px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.catalog-floating-panel__toggle:hover {
  background: rgba(255, 255, 255, 1);
  color: #333;
  transform: scale(1.05);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.catalog-floating-panel__toggle svg {
  transition: transform 0.3s ease;
}

.catalog-floating-panel__toggle svg.rotated {
  transform: rotate(180deg);
}

.catalog-floating-panel__content {
  padding: 24px;
  padding-top: 20px;
}

.catalog-floating-panel__buttons {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 16px;
  max-width: 100%;
}

.catalog-floating-panel__button {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 20px 16px;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  border: 2px solid transparent;
  border-radius: 16px;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
  font-size: 13px;
  font-weight: 500;
  color: #333;
  min-height: 90px;
  position: relative;
  overflow: hidden;
}

.catalog-floating-panel__button::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.3) 0%, rgba(255, 255, 255, 0.1) 100%);
  opacity: 0;
  transition: opacity 0.3s ease;
}

.catalog-floating-panel__button:hover {
  transform: translateY(-4px) scale(1.02);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

.catalog-floating-panel__button:hover::before {
  opacity: 1;
}

.catalog-floating-panel__button--filters {
  border-color: #007bff;
  background: linear-gradient(135deg, #f0f8ff 0%, #e6f3ff 100%);
  color: #007bff;
}

.catalog-floating-panel__button--filters:hover {
  background: linear-gradient(135deg, #e6f3ff 0%, #cce7ff 100%);
  border-color: #0056b3;
  box-shadow: 0 8px 25px rgba(0, 123, 255, 0.2);
}

.catalog-floating-panel__button--compare {
  border-color: #28a745;
  background: linear-gradient(135deg, #f0fff4 0%, #e6ffed 100%);
  color: #28a745;
}

.catalog-floating-panel__button--compare:hover {
  background: linear-gradient(135deg, #e6ffed 0%, #d4edda 100%);
  border-color: #1e7e34;
  box-shadow: 0 8px 25px rgba(40, 167, 69, 0.2);
}

.catalog-floating-panel__button--contact {
  border-color: #ffc107;
  background: linear-gradient(135deg, #fffbf0 0%, #fff8e1 100%);
  color: #856404;
}

.catalog-floating-panel__button--contact:hover {
  background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%);
  border-color: #d39e00;
  box-shadow: 0 8px 25px rgba(255, 193, 7, 0.2);
}

.catalog-floating-panel__button--business {
  border-color: #6f42c1;
  background: linear-gradient(135deg, #f8f4ff 0%, #f0e6ff 100%);
  color: #6f42c1;
}

.catalog-floating-panel__button--business:hover {
  background: linear-gradient(135deg, #f0e6ff 0%, #e1d4ff 100%);
  border-color: #5a2d91;
  box-shadow: 0 8px 25px rgba(111, 66, 193, 0.2);
}

.catalog-floating-panel__button svg {
  flex-shrink: 0;
  filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.1));
}

.catalog-floating-panel__button span {
  text-align: center;
  line-height: 1.2;
  font-weight: 600;
}

/* Адаптивность */
@media (max-width: 768px) {
  .catalog-floating-panel {
    width: 95%;
    min-width: 280px;
    bottom: 16px;
  }
  
  .catalog-floating-panel__buttons {
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
  }
  
  .catalog-floating-panel__button {
    padding: 16px 12px;
    font-size: 12px;
    min-height: 75px;
    gap: 8px;
  }
  
  .catalog-floating-panel__content {
    padding: 20px;
  }
  
  .catalog-floating-panel__toggle {
    width: 36px;
    height: 36px;
    top: 12px;
    right: 16px;
  }
}

@media (max-width: 480px) {
  .catalog-floating-panel {
    bottom: 12px;
  }
  
  .catalog-floating-panel__buttons {
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
  }
  
  .catalog-floating-panel__button {
    padding: 12px 8px;
    font-size: 11px;
    min-height: 65px;
    gap: 6px;
  }
  
  .catalog-floating-panel__button svg {
    width: 16px;
    height: 16px;
  }
  
  .catalog-floating-panel__content {
    padding: 16px;
  }
}

/* Анимация появления с парящим эффектом */
@keyframes floatUp {
  0% {
    transform: translateX(-50%) translateY(100%);
    opacity: 0;
    filter: blur(4px);
  }
  50% {
    transform: translateX(-50%) translateY(-10px);
    opacity: 0.8;
    filter: blur(2px);
  }
  100% {
    transform: translateX(-50%) translateY(0);
    opacity: 1;
    filter: blur(0);
  }
}

.catalog-floating-panel--visible {
  animation: floatUp 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

/* Дополнительный парящий эффект */
@keyframes float {
  0%, 100% {
    transform: translateX(-50%) translateY(0px);
  }
  50% {
    transform: translateX(-50%) translateY(-3px);
  }
}

.catalog-floating-panel--visible:not(.catalog-floating-panel--minimized) {
  animation: floatUp 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94), 
             float 4s ease-in-out infinite 0.6s;
}
</style>
