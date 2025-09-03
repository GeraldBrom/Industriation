что <script setup lang="ts">
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'
import { GetCatalogCategorysUseCase } from '../../../application/useCase/GetCatalogCategorysUseCase'
import { ApiCatalogCategorys } from '../../../infrastructure/api/ApiCatalogCategorys'
import { CatalogCategory } from '../../../domain/entities/CatalogCategorys'
import { GetManufacturerUseCase } from '../../../application/useCase/GetManufacturerUseCase'
import { ApiManufacturer } from '../../../infrastructure/api/ApiManufacturer'
import { Manufacturer } from '../../../domain/entities/Manufacturer'

const manufacturerRepository = new ApiManufacturer()
const getManufacturerUseCase = new GetManufacturerUseCase(manufacturerRepository) 

const manufacturer = ref<Manufacturer[]>([])
const searchManufacturer = ref('')

// Используем серверный поиск вместо клиентской фильтрации
const filteredManufacturers = computed(() => manufacturer.value)

const fetchManufacturer = async (search?: string) => {
  try {
    const data = await getManufacturerUseCase.execute(search)
    manufacturer.value = data
  } catch (error) {
    console.error('Ошибка загрузки производителей:', error)
  }
}

// Реактивный поиск производителей с debounce
let searchTimeout: NodeJS.Timeout | null = null
watch(searchManufacturer, (newSearch) => {
  if (searchTimeout) {
    clearTimeout(searchTimeout)
  }
  searchTimeout = setTimeout(() => {
    fetchManufacturer(newSearch)
  }, 300)
})

const catalogCategorysRepository = new ApiCatalogCategorys()
const getCatalogCategorysUseCase = new GetCatalogCategorysUseCase(catalogCategorysRepository)

const catalogCategorys = ref<CatalogCategory[]>([])
const selectedCategory = ref<CatalogCategory | null>(null)
const selectedManufacturer = ref<Manufacturer | null>(null)

const fetchCatalogCategorys = async () => {
  try {
    const data = await getCatalogCategorysUseCase.execute()
    // Сортируем категории по sort_order
    catalogCategorys.value = sortCategoriesByOrder(data)
  } catch (error) {
    console.error('Ошибка загрузки категорий:', error)
  }
}

// Функция для рекурсивной сортировки категорий по sort_order
const sortCategoriesByOrder = (categories: CatalogCategory[]): CatalogCategory[] => {
  return categories
    .sort((a, b) => a.sort_order - b.sort_order)
    .map(category => ({
      ...category,
      children: category.children
        .sort((a, b) => a.sort_order - b.sort_order)
    }))
}

// Метод для выбора категории при клике
const selectCategory = (category: CatalogCategory) => {
  // Всегда показываем подкатегории выбранной категории
  selectedCategory.value = category
  // Сбрасываем выбранного производителя при выборе категории
  selectedManufacturer.value = null
}

// Метод для выбора производителя при клике
const selectManufacturer = (manufacturer: Manufacturer[]) => {
  // Переключаем состояние показа производителей
  selectedManufacturer.value = selectedManufacturer.value ? null : manufacturer[0] || null
  // Сбрасываем выбранную категорию при выборе производителей
  if (selectedManufacturer.value) {
    selectedCategory.value = null
  }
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
  await fetchManufacturer()
})

onUnmounted(() => {
  // Убираем слушатели
  document.removeEventListener('keydown', handleKeydown)
  
  const catalogButton = document.getElementById('external-catalog-btn')
  if (catalogButton) {
    catalogButton.removeEventListener('click', handleCatalogButtonClick)
  }
  
  // Очищаем timeout поиска
  if (searchTimeout) {
    clearTimeout(searchTimeout)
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
            <!-- Колонка категорий -->
            <div class="sidebar-catalog__categories-column">
              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Каталог товаров">
                <div class="sidebar-catalog__section">
                  <h3 class="sidebar-catalog__section-title">
                    <img src="/assets/icons/sidebar/filter-sidebar.svg" alt="Фильтр">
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
                        :class="{ 'sidebar-catalog__category-link--active': selectedCategory?.id === category.id }"
                        type="button"
                      >
                        {{ category.name }}
                      </button>
                    </li>
                  </ul>
                </div>
              </nav>

              <nav class="sidebar-catalog__nav sidebar-catalog__nav--manufacturers" role="navigation" aria-label="Производители">
                <div class="sidebar-catalog__section">
                  <button 
                    class="sidebar-catalog__section-title" 
                    :class="{ 'sidebar-catalog__section-title--active': selectedManufacturer }"
                    type="button" 
                    @click="selectManufacturer(manufacturer)"
                  >
                    <img src="/assets/icons/sidebar/store-sidebar.svg" alt="Магазин">
                    Производители
                  </button>
                </div>
              </nav>
            </div>

            <!-- Колонка деталей -->
            <div class="sidebar-catalog__details-column">
              <nav class="sidebar-catalog__nav" role="navigation" aria-label="Подкатегории">
                <div class="sidebar-catalog__section">
                  <!-- Подкатегории -->
                  <div v-if="selectedCategory && selectedCategory.children && selectedCategory.children.length > 0 && !selectedManufacturer">
                    <div class="sidebar-catalog__details-header">
                      <h3 class="sidebar-catalog__section-title">{{ selectedCategory.name }}</h3>
                      <a 
                        :href="`/${selectedCategory.slug}`" 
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
                          :href="`/${child.slug}`"
                          class="sidebar-catalog__category-link"
                        >
                          {{ child.name }}
                        </a>
                      </li>
                    </ul>
                  </div>
                  
                  <!-- Производители -->
                  <div v-if="selectedManufacturer">
                    <h3 class="sidebar-catalog__section-title">Производители</h3>
                    <div class="sidebar-catalog__search-wrapper">
                      <img src="/assets/icons/ui/search.svg" alt="Поиск" class="sidebar-catalog__search-icon">
                      <input class="sidebar-catalog__search-input" type="text" v-model="searchManufacturer" placeholder="Введите название бренда"></input>
                    </div>
                    <ul class="sidebar-catalog__manufacturer-list">
                      <li v-for="manufacturerItem in filteredManufacturers" :key="manufacturerItem.id" class="sidebar-catalog__manufacturer-item">
                        <a :href="`/${manufacturerItem.slug}`" class="sidebar-catalog__manufacturer-link">
                          {{ manufacturerItem.name }}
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

