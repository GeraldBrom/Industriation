<script setup lang="ts">
import { onMounted, onUnmounted, watch, nextTick } from 'vue'
import type { CatalogFilter } from '../../../domain/entities/CatalogFilter'
import { useCatalogFilters } from '../../../composables/useCatalogFilters'

// Props
interface Props {
  initialFilters?: CatalogFilter[]
  categorySlug?: string
}

const props = withDefaults(defineProps<Props>(), {
  initialFilters: () => [],
  categorySlug: ''
})

// Inject данные если переданы через provide
import { inject } from 'vue'
const injectedFilters = inject<CatalogFilter[]>('initialFilters', [])
const injectedCategorySlug = inject<string>('categorySlug', '')
const hydrateMode = inject<boolean>('hydrateMode', false)

// Use composable
const {
  filters,
  activeFilters,
  loading,
  error,
  totalActiveFilters,
  uiState,
  loadFilters,
  setInitialFilters,
  toggleFilterValue,
  addFilterValue,
  removeFilterValue,
  clearFilterType,
  clearAllFilters,
  applyFilters,
  toggleDropdown,
  closeAllDropdowns,
  setActiveAttributeFilter,
  isDropdownActive,
  isAttributeFilterActive,
  isManufacturerSelected,
  isAttributeValueSelected,
  getSelectedCountForAttributeGroup,
  formatFilterCount
} = useCatalogFilters(props.categorySlug)

let applyTimeout: NodeJS.Timeout | null = null

// Дублированная функция удалена, используем из composable

// Methods для работы с фильтрами
const handleFilterClick = async (filter: CatalogFilter) => {
  if (filter.disabled) return

  if (filter.type === 'all_filters') {
    // Логика для показа всех фильтров
    toggleDropdown(filter.slug)
  } else if (filter.type === 'sort') {
    // Обработка сортировки
    addFilterValue('sort', filter.slug)
    await applyFiltersDebounced()
  } else if (filter.type === 'category' || filter.type === 'manufacturer' || filter.type === 'attribute_group') {
    toggleDropdown(filter.slug)
  }
}

const handleCheckboxChange = async (event: Event) => {
  const checkbox = event.target as HTMLInputElement
  const filterType = checkbox.name
  const value = checkbox.value

  if (checkbox.checked) {
    addFilterValue(filterType, value)
  } else {
    removeFilterValue(filterType, value)
  }

  // Обновляем счетчик для dropdown
  updateDropdownCount(checkbox.closest('.catalog-filters__dropdown'))

  await applyFiltersDebounced()
}

const handleClearAll = async (event: Event) => {
  event.preventDefault()
  const dropdown = (event.target as HTMLElement).closest('.catalog-filters__dropdown-menu')
  
  if (dropdown) {
    const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>
    
    // Собираем все отмеченные значения для удаления
    const valuesToRemove: Array<{name: string, value: string}> = []
    
    checkboxes.forEach(checkbox => {
      if (checkbox.checked) {
        valuesToRemove.push({
          name: checkbox.name,
          value: checkbox.value
        })
      }
    })
    
    // Удаляем все значения из состояния
    valuesToRemove.forEach(({name, value}) => {
      removeFilterValue(name, value)
    })
    
    // Ждём следующий тик Vue для обновления реактивных данных
    await nextTick()
    
    // Теперь обновляем DOM на основе нового состояния
    checkboxes.forEach(checkbox => {
      checkbox.checked = false
    })
    
    // Обновляем счетчик в dropdown
    updateDropdownCount(dropdown.closest('.catalog-filters__dropdown'))
    
    // Применяем изменения
    await applyFiltersNow()
  }
}

const handleApplyFilters = async (event: Event) => {
  event.preventDefault()
  const dropdown = (event.target as HTMLElement).closest('.catalog-filters__dropdown')
  
  if (dropdown) {
    closeAllDropdowns()
  }
  
  await applyFiltersNow()
}

// Применение фильтров с задержкой
const applyFiltersDebounced = async () => {
  if (applyTimeout) {
    clearTimeout(applyTimeout)
  }
  
  applyTimeout = setTimeout(async () => {
    await applyFiltersNow()
  }, 500)
}

// Немедленное применение фильтров
const applyFiltersNow = async () => {
  try {
    const result = await applyFilters(props.categorySlug)
    // Можно эмитить событие для обновления списка товаров
    console.log('Фильтры применены:', result)
  } catch (err) {
    console.error('Ошибка применения фильтров:', err)
  }
}

// Utility functions
const updateDropdownCount = (dropdown: Element | null) => {
  if (!dropdown) return
  
  const checkedCount = dropdown.querySelectorAll('input[type="checkbox"]:checked').length
  const totalCountElement = dropdown.querySelector('.catalog-filters__total-count')
  
  if (totalCountElement) {
    const word = getCountWord(checkedCount)
    totalCountElement.textContent = `${checkedCount} ${word}`
  }
}

const getCountWord = (count: number): string => {
  if (count === 1) return 'товар'
  if (count >= 2 && count <= 4) return 'товара'
  return 'товаров'
}

// Функции доступны из composable

// Обработчик клика вне dropdown
const handleDocumentClick = (event: Event) => {
  const target = event.target as HTMLElement
  if (!target.closest('.catalog-filters__dropdown')) {
    closeAllDropdowns()
  }
}

// Lifecycle
onMounted(async () => {
  document.addEventListener('click', handleDocumentClick)
  
  // Читаем данные из data-атрибутов, если props пустые
  let categorySlug = props.categorySlug
  
  if (!categorySlug) {
    const container = document.querySelector('[data-vue-catalog-filters]')
    if (container) {
      categorySlug = (container as HTMLElement).dataset.categorySlug || ''
    }
  }
  
  // Определяем источник данных (props или inject)
  const initialFilters = props.initialFilters?.length > 0 ? props.initialFilters : injectedFilters
  const finalCategorySlug = categorySlug || injectedCategorySlug

  // Если есть начальные фильтры, используем их, иначе загружаем с сервера
  if (initialFilters && initialFilters.length > 0) {
    // Установить начальные фильтры в composable из props/inject
    setInitialFilters(initialFilters)
    console.log('Используем начальные фильтры:', initialFilters)
  } else {
    // Инициализируем фильтры с сервера
    await loadFilters(finalCategorySlug)
  }

  // Устанавливаем первый атрибут как активный для групп атрибутов
  const firstAttributeGroup = filters.value.find(f => f.type === 'attribute_group' && f.attributes?.length)
  if (firstAttributeGroup?.attributes?.[0]) {
    setActiveAttributeFilter(String(firstAttributeGroup.attributes[0].filter_id))
  }
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick)
  if (applyTimeout) {
    clearTimeout(applyTimeout)
  }
})

// Watch for category changes
watch(() => props.categorySlug, async (newSlug) => {
  if (newSlug !== undefined) {
    await loadFilters(newSlug)
  }
})
</script>

return;
<template>
  <!-- В режиме гидратации не меняем структуру DOM -->
  <div v-if="!hydrateMode" class="catalog-filters">
    <div class="catalog-filters__container">
      <!-- Первая группа фильтров -->
      <div class="catalog-filters__buttons catalog-filters__buttons--1">
        <template v-for="filter in filters" :key="filter.slug">
          <!-- Сортировка (временно отключена) -->
          <template v-if="false && filter.type === 'sort'">
            <button 
              type="button" 
              :class="['catalog-filters__button', 'catalog-filters__button--sort', { active: filter.is_active }]"
              @click="handleFilterClick(filter)"
            >
              <img src="/assets/icons/catalog/filters/up-down-arrows.svg" class="catalog-filters__button-icon" alt="Сортировка" width="12" height="10">
              <span class="catalog-filters__button-text">{{ filter.name }}</span>
              <img src="/assets/icons/catalog/filters/arrow-v-down.svg" class="catalog-filters__down-icon" alt="Раскрыть" width="16" height="16">
            </button>
          </template>

          <!-- Все фильтры -->
          <template v-if="filter.type === 'all_filters'">
            <button 
              type="button" 
              :class="['catalog-filters__button', 'catalog-filters__button--all-filters', { active: filter.is_active }]"
              @click="handleFilterClick(filter)"
            >
              <img src="/assets/icons/catalog/filters/gear.svg" alt="Все фильтры" class="catalog-filters__button-icon" width="12.67" height="13.33">
              <span class="catalog-filters__button-text">{{ filter.name }}</span>
            </button>
          </template>

          <!-- Категории -->
          <template v-else-if="filter.type === 'category' && filter.options?.length">
            <div class="catalog-filters__dropdown" :class="{ active: isDropdownActive(filter.slug) }">
              <button 
                type="button" 
                :class="['catalog-filters__button', 'catalog-filters__button--dropdown', { active: filter.is_active }]"
                @click="handleFilterClick(filter)"
              >
                <img src="/assets/icons/catalog/filters/catalog.svg" class="catalog-filters__button-icon" alt="Категории" width="13.3" height="13.3">
                <span class="catalog-filters__button-text">
                  {{ filter.name }}
                  <span v-if="filter.active_count && filter.active_count > 0" class="catalog-filters__count">({{ filter.active_count }})</span>
                </span>
                <img src="/assets/icons/catalog/filters/arrow-v-down.svg" class="catalog-filters__down-icon" alt="Раскрыть" width="16" height="16">
              </button>
              
              <div class="catalog-filters__dropdown-menu">
                <a 
                  v-for="option in filter.options" 
                  :key="option.id"
                  :href="option.url" 
                  class="catalog-filters__dropdown-item"
                  :data-category-id="option.id"
                >
                  {{ option.name }}
                </a>
              </div>
            </div>
          </template>

          <!-- Цена (временно отключена) -->
          <template v-else-if="false && filter.type === 'price'">
            <button 
              type="button" 
              :class="['catalog-filters__button', 'catalog-filters__button--price', { disabled: filter.disabled }]"
              :disabled="filter.disabled"
            >
              <span class="catalog-filters__button-text">{{ filter.name }}, ₽</span>
              <small v-if="filter.disabled" class="catalog-filters__button-soon">(скоро)</small>
            </button>
          </template>

          <!-- Производители -->
          <template v-else-if="filter.type === 'manufacturer' && filter.options?.length">
            <div class="catalog-filters__dropdown catalog-filters__dropdown--manufacturer" :class="{ active: isDropdownActive(filter.slug) }">
              <button 
                type="button" 
                :class="['catalog-filters__button', 'catalog-filters__button--dropdown', 'catalog-filters__button--manufacturer', { active: filter.is_active }]"
                @click="handleFilterClick(filter)"
              >
                <span class="catalog-filters__button-text">
                  {{ filter.name }}
                  <span v-if="filter.active_count && filter.active_count > 0" class="catalog-filters__count">({{ filter.active_count }})</span>
                </span>
                <svg class="catalog-filters__button-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M7 10L12 15L17 10H7Z" fill="currentColor"/>
                </svg>
              </button>
              
              <div class="catalog-filters__dropdown-menu">
                <label 
                  v-for="option in filter.options" 
                  :key="option.id"
                  class="catalog-filters__dropdown-item catalog-filters__dropdown-item--checkbox"
                >
                  <input 
                    type="checkbox" 
                    name="manufacturers[]" 
                    :value="option.id"
                    :data-manufacturer-slug="option.slug"
                    :checked="isManufacturerSelected(option.id)"
                    @change="handleCheckboxChange"
                  >
                  <span class="catalog-filters__checkbox-text">
                    {{ option.name }}
                    <span v-if="option.products_count && option.products_count > 0" class="catalog-filters__count">({{ option.products_count }})</span>
                  </span>
                </label>
              </div>
            </div>
          </template>
        </template>
      </div>

      <!-- Вторая группа фильтров -->
      <div class="catalog-filters__buttons catalog-filters__buttons--2">
        <template v-for="filter in filters" :key="filter.slug">
          <!-- Группы атрибутов -->
          <template v-if="filter.type === 'attribute_group' && filter.attributes?.length">
            <div class="catalog-filters__dropdown" :class="{ active: isDropdownActive(filter.slug) }">
              <button 
                type="button" 
                :class="['catalog-filters__button', 'catalog-filters__button--dropdown', { active: filter.is_active }]"
                @click="handleFilterClick(filter)"
              >
                <span class="catalog-filters__button-text">
                  {{ filter.name }}
                  <span v-if="getSelectedCountForAttributeGroup(filter) > 0" class="catalog-filters__count">({{ getSelectedCountForAttributeGroup(filter) }})</span>
                </span>
                <svg class="catalog-filters__button-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M7 10L12 15L17 10H7Z" fill="currentColor"/>
                </svg>
              </button>
              
              <div class="catalog-filters__dropdown-menu catalog-filters__dropdown-menu--attribute-groups">
                <div class="catalog-filters__two-column-layout">
                  <!-- Левая колонка с атрибутами -->
                  <div class="catalog-filters__attributes-list">
                    <button 
                      v-for="(attribute, index) in filter.attributes" 
                      :key="attribute.filter_id"
                      type="button"
                      :class="['catalog-filters__attribute-item', { 
                        active: isAttributeFilterActive(attribute.filter_id) || (index === 0 && !uiState.activeAttributeFilter) 
                      }]"
                      @click="setActiveAttributeFilter(String(attribute.filter_id))"
                    >
                      <span class="catalog-filters__attribute-name">{{ attribute.filter_name }}</span>
                      <svg class="catalog-filters__attribute-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                    </button>
                  </div>

                  <!-- Правая колонка со значениями выбранного атрибута -->
                  <div class="catalog-filters__values-list">
                    <div 
                      v-for="(attribute, index) in filter.attributes" 
                      :key="`values-${attribute.filter_id}`"
                      :class="['catalog-filters__values-panel', { 
                        active: isAttributeFilterActive(attribute.filter_id) || (index === 0 && !uiState.activeAttributeFilter) 
                      }]"
                    >
                      <label 
                        v-for="value in attribute.values" 
                        :key="value.value_id"
                        class="catalog-filters__value-item"
                      >
                        <input 
                          type="checkbox" 
                          :name="`attributes[${attribute.filter_id}][]`" 
                          :value="value.value_id"
                          :data-filter-id="attribute.filter_id"
                          :data-filter-slug="attribute.filter_slug"
                          :data-filter-type="attribute.filter_type"
                          :data-value-name="value.value_name"
                          :checked="isAttributeValueSelected(attribute.filter_id, value.value_id)"
                          @change="handleCheckboxChange"
                        >
                        <span class="catalog-filters__value-text">{{ value.label }}</span>
                        <span v-if="value.count && value.count > 0" class="catalog-filters__value-count">{{ value.count }}</span>
                      </label>
                    </div>
                  </div>
                </div>
                
                <!-- Подвал с кнопками -->
                <div class="catalog-filters__panel-footer">
                  <button type="button" class="catalog-filters__clear-btn" @click="handleClearAll">Очистить всё</button>
                  <span class="catalog-filters__total-count">{{ getSelectedCountForAttributeGroup(filter) }} товара</span>
                  <button type="button" class="catalog-filters__apply-btn" @click="handleApplyFilters">Применить все фильтры</button>
                </div>
              </div>
            </div>
          </template>
        </template>
      </div>
    </div>

    <!-- Индикатор загрузки -->
    <div v-if="loading" class="catalog-filters__loading">
      Загрузка фильтров...
    </div>

    <!-- Сообщение об ошибке -->
    <div v-if="error" class="catalog-filters__error">
      {{ error }}
    </div>
  </div>

  <!-- В режиме гидратации просто добавляем обработчики к существующей разметке -->
  <teleport v-else-if="hydrateMode" to="body" disabled>
    <!-- Vue обработчики подключаются к существующим элементам -->
  </teleport>
</template>
