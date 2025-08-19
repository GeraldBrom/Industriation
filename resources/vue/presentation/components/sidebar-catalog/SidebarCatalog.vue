<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { GetCatalogCategorysUseCase } from '../../../application/useCase/GetCatalogCategorysUseCase'
import { ApiCatalogCategorys } from '../../../infrastructure/api/ApiCatalogCategorys'
import { CatalogCategory } from '../../../domain/entities/CatalogCategorys'

const catalogCategorysRepository = new ApiCatalogCategorys()
const getCatalogCategorysUseCase = new GetCatalogCategorysUseCase(catalogCategorysRepository)

const catalogCategorys = ref<CatalogCategory[]>([])
const selectedCategory = ref<CatalogCategory | null>(null)

const fetchCatalogCategorys = async () => {
  try {
    const data = await getCatalogCategorysUseCase.execute(1)
    catalogCategorys.value = data
  } catch (error) {
    console.error('Ошибка загрузки категорий:', error)
  }
}

// Метод для выбора категории при клике
const selectCategory = (category: CatalogCategory) => {
  // Всегда показываем подкатегории выбранной категории
  selectedCategory.value = category
}


// Состояние сайдбара
const isOpen = ref(false)

// Методы для управления сайдбаром
const openSidebar = () => {
  isOpen.value = true
  // Блокируем прокрутку страницы когда сайдбар открыт
  document.body.style.overflow = 'hidden'
  
  // Автоматически выбираем первую категорию при открытии сайдбара
  if (catalogCategorys.value.length > 0 && !selectedCategory.value) {
    selectedCategory.value = catalogCategorys.value[0]
  }
}

const closeSidebar = () => {
  isOpen.value = false
  // Возвращаем прокрутку страницы
  document.body.style.overflow = 'auto'
  // Сбрасываем выбранную категорию при закрытии
  selectedCategory.value = null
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

onMounted(async () => {
  // Добавляем слушатель клавиатуры
  document.addEventListener('keydown', handleKeydown)
  
  // Добавляем слушатель для кнопки каталога
  const catalogButton = document.getElementById('external-catalog-btn')
  if (catalogButton) {
    catalogButton.addEventListener('click', handleCatalogButtonClick)
  }
  
  // Загружаем категории
  await fetchCatalogCategorys()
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
                    <li 
                      v-for="category in catalogCategorys" 
                      :key="category.id"
                      class="sidebar-catalog__category-item"
                    >
                      <button 
                        @click="selectCategory(category)"
                        class="sidebar-catalog__category-link"
                        type="button"
                      >
                        {{ category.name }}
                      </button>
                    </li>
                  </ul>
                </div>
              </nav>

              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Производители">
                <div class="sidebar-catalog__category-group">
                  <button class="sidebar-catalog__category-title" type="button">
                    <img src="/assets/icons/store-sidebar.svg" alt="Магазин">
                    Производители
                  </button>
                </div>
              </nav>
            </div>

            <!-- Вторая колонка -->
            <div class="sidebar-catalog__column sidebar-catalog__column--right">
              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Подкатегории">
                <div class="sidebar-catalog__category-group">
                  <!-- Подкатегории -->
                  <div v-if="selectedCategory && selectedCategory.children && selectedCategory.children.length > 0">
                    <div class="sidebar-catalog__subcategory-header">
                      <h3 class="sidebar-catalog__category-title">{{ selectedCategory.name }}</h3>
                      <a 
                        :href="`/catalog/${selectedCategory.slug}`" 
                        class="sidebar-catalog__view-all-link"
                      >
                        Смотреть все
                      </a>
                    </div>
                    
                    <ul class="sidebar-catalog__category-list">
                      <li 
                        v-for="child in selectedCategory.children"
                        :key="child.id"
                        class="sidebar-catalog__category-item"
                      >
                        <a    
                          :href="`/catalog/${child.slug}`"
                          class="sidebar-catalog__category-link"
                        >
                          {{ child.name }}
                        </a>
                      </li>
                    </ul>
                  </div>
                </div>
              </nav>
            </div>
          </div>
        </div>
      </aside>
    </Transition>
  </Teleport>
</template>

