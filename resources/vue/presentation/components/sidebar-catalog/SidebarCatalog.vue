<template>
  <Teleport to="body">
    <!-- Затемняющий оверлей для всего body -->
    <Transition name="overlay">
      <div 
        v-if="isOpen"
        class="sidebar-catalog-overlay"
        @click="closeSidebar"
      ></div>
    </Transition>

    <!-- Сайдбар -->
    <Transition name="sidebar">
      <aside 
        v-if="isOpen"
        class="sidebar-catalog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="sidebar-catalog-title"
      >
        <div class="sidebar-catalog__header">
          <h2 id="sidebar-catalog-title" class="sidebar-catalog__title">
            Каталог товаров
          </h2>
          <button 
            class="sidebar-catalog__close-btn"
            @click="closeSidebar"
            aria-label="Закрыть каталог"
          >
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
              <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </button>
        </div>

        <div class="sidebar-catalog__content">
          <nav class="sidebar-catalog__nav" role="navigation" aria-label="Каталог товаров">
            <div class="sidebar-catalog__category-group">
              <h3 class="sidebar-catalog__category-title">Основные категории</h3>
              <ul class="sidebar-catalog__category-list">
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    <span class="sidebar-catalog__category-icon">🔧</span>
                    Инструменты
                  </a>
                </li>
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    <span class="sidebar-catalog__category-icon">⚙️</span>
                    Автоматизация
                  </a>
                </li>
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    <span class="sidebar-catalog__category-icon">🔌</span>
                    Электрооборудование
                  </a>
                </li>
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    <span class="sidebar-catalog__category-icon">📊</span>
                    Измерительные приборы
                  </a>
                </li>
              </ul>
            </div>

            <div class="sidebar-catalog__category-group">
              <h3 class="sidebar-catalog__category-title">Популярные бренды</h3>
              <ul class="sidebar-catalog__category-list">
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    Siemens
                  </a>
                </li>
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    ABB
                  </a>
                </li>
                <li class="sidebar-catalog__category-item">
                  <a href="#" class="sidebar-catalog__category-link">
                    Schneider Electric
                  </a>
                </li>
              </ul>
            </div>
          </nav>
        </div>
      </aside>
    </Transition>
  </Teleport>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

// Состояние сайдбара
const isOpen = ref(false)

// Методы для управления сайдбаром
const openSidebar = () => {
  isOpen.value = true
  // Блокируем прокрутку страницы когда сайдбар открыт
  document.body.style.overflow = 'hidden'
  console.log('Сайдбар открыт')
}

const closeSidebar = () => {
  isOpen.value = false
  // Возвращаем прокрутку страницы
  document.body.style.overflow = 'auto'
  console.log('Сайдбар закрыт')
}

// Закрытие по нажатию Escape
const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape' && isOpen.value) {
    closeSidebar()
  }
}

// Слушатель для кнопки каталога
const handleCatalogButtonClick = () => {
  openSidebar()
}

onMounted(() => {
  // Добавляем слушатель клавиатуры
  document.addEventListener('keydown', handleKeydown)
  
  // Добавляем слушатель для кнопки каталога
  const catalogButton = document.getElementById('external-catalog-btn')
  if (catalogButton) {
    catalogButton.addEventListener('click', handleCatalogButtonClick)
  }
  
  console.log('SidebarCatalog смонтирован')
})

onUnmounted(() => {
  // Убираем слушатели
  document.removeEventListener('keydown', handleKeydown)
  
  const catalogButton = document.getElementById('external-catalog-btn')
  if (catalogButton) {
    catalogButton.removeEventListener('click', handleCatalogButtonClick)
  }
  
  // Восстанавливаем прокрутку если компонент удаляется
  document.body.style.overflow = 'auto'
  
  console.log('SidebarCatalog размонтирован')
})

// Экспортируем методы для возможного внешнего управления
defineExpose({
  openSidebar,
  closeSidebar,
  isOpen
})
</script>

<style scoped lang="scss">
// Анимация для оверлея
.overlay-enter-active,
.overlay-leave-active {
  transition: opacity 0.3s ease;
}

.overlay-enter-from,
.overlay-leave-to {
  opacity: 0;
}

// Анимация для сайдбара
.sidebar-enter-active,
.sidebar-leave-active {
  transition: transform 0.3s ease;
}

.sidebar-enter-from,
.sidebar-leave-to {
  transform: translateX(-100%);
}

// Затемняющий оверлей
.sidebar-catalog-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.5);
  z-index: 1001;
  cursor: pointer;
}

// Основной сайдбар
.sidebar-catalog {
  position: fixed;
  top: 0;
  left: 0;
  width: 320px;
  height: 100%;
  background: #ffffff;
  box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
  z-index: 1002;
  display: flex;
  flex-direction: column;
  
  @media (max-width: 480px) {
    width: 280px;
  }
}

// Заголовок сайдбара
.sidebar-catalog__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20px;
  border-bottom: 1px solid #e5e7eb;
  background: #f9fafb;
}

.sidebar-catalog__title {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.sidebar-catalog__close-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  background: none;
  border: none;
  border-radius: 6px;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s ease;
  
  &:hover {
    background: #e5e7eb;
    color: #374151;
  }
  
  &:focus {
    outline: 2px solid #3b82f6;
    outline-offset: 2px;
  }
}

// Контент сайдбара
.sidebar-catalog__content {
  flex: 1;
  overflow-y: auto;
  padding: 0;
}

.sidebar-catalog__nav {
  padding: 0;
}

// Группы категорий
.sidebar-catalog__category-group {
  border-bottom: 1px solid #e5e7eb;
  
  &:last-child {
    border-bottom: none;
  }
}

.sidebar-catalog__category-title {
  font-size: 14px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0;
  padding: 16px 20px 8px;
}

.sidebar-catalog__category-list {
  list-style: none;
  margin: 0;
  padding: 0 0 16px;
}

.sidebar-catalog__category-item {
  margin: 0;
}

.sidebar-catalog__category-link {
  display: flex;
  align-items: center;
  padding: 12px 20px;
  color: #374151;
  text-decoration: none;
  font-size: 15px;
  transition: all 0.2s ease;
  
  &:hover {
    background: #f3f4f6;
    color: #111827;
  }
  
  &:focus {
    outline: 2px solid #3b82f6;
    outline-offset: -2px;
  }
}

.sidebar-catalog__category-icon {
  margin-right: 12px;
  font-size: 16px;
  width: 20px;
  text-align: center;
}
</style>