<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

// Состояние сайдбара
const isOpen = ref(false)

// Методы для управления сайдбаром
const openSidebar = () => {
  isOpen.value = true
  // Блокируем прокрутку страницы когда сайдбар открыт
  document.body.style.overflow = 'hidden'
}

const closeSidebar = () => {
  isOpen.value = false
  // Возвращаем прокрутку страницы
  document.body.style.overflow = 'auto'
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
  
})

// Экспортируем методы для возможного внешнего управления
defineExpose({
  openSidebar,
  closeSidebar,
  isOpen
})
</script>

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
        <div class="sidebar-catalog__content">
          <div class="sidebar-catalog__columns">
            <!-- Первая колонка - Категории -->
            <div class="sidebar-catalog__column sidebar-catalog__column--left">
              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Каталог товаров">
                <div class="sidebar-catalog__category-group">
                  <h3 class="sidebar-catalog__category-title">
                    <img src="/assets/icons/filter-sidebar.svg" alt="Фильтр">
                    Категории
                  </h3>

                  <ul class="sidebar-catalog__category-list">
                    <li class="sidebar-catalog__category-item">
                      <a href="#" class="sidebar-catalog__category-link">
                        Пневматическое оборудование
                      </a>
                    </li>
                    <li class="sidebar-catalog__category-item">
                      <a href="#" class="sidebar-catalog__category-link">
                        Датчики и контрольно-измерительные приборы
                      </a>
                    </li>
                    <li class="sidebar-catalog__category-item">
                      <a href="#" class="sidebar-catalog__category-link">
                        Подшипники
                      </a>
                    </li>
                    <li class="sidebar-catalog__category-item">
                      <a href="#" class="sidebar-catalog__category-link">
                        Общие детали и узлы машин
                      </a>
                    </li>
                  </ul>
                </div>
              </nav>

              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Производители">
                <div class="sidebar-catalog__category-group">
                  <a class="sidebar-catalog__category-title">
                    <img src="/assets/icons/store-sidebar.svg" alt="Магазин">
                    Производители
                  </a>
                </div>
              </nav>
            </div>

            <!-- Вторая колонка -->
            <div class="sidebar-catalog__column sidebar-catalog__column--right">
              
            </div>
          </div>
        </div>
      </aside>
    </Transition>
  </Teleport>
</template>

