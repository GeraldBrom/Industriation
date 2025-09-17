<template>
  <div class="quick-search" :class="{ 'quick-search--expanded': isExpanded }">
    <div class="quick-search__input-wrapper">
      <div class="quick-search__input-container">
        <svg class="quick-search__icon" width="20" height="20" viewBox="0 0 24 24" fill="none">
          <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>

        <input
          ref="searchInput"
          v-model="searchQuery"
          type="text"
          class="quick-search__input"
          :placeholder="placeholder"
          @input="handleInput"
          @focus="handleFocus"
          @blur="handleBlur"
          @keydown.enter.prevent="handleSearch"
          @keydown.arrow-down.prevent="highlightNext"
          @keydown.arrow-up.prevent="highlightPrevious"
          @keydown.escape.prevent="handleEscape"
          @keydown.tab="handleTab"
        />

        <button
          v-if="searchQuery && !isLoading"
          type="button"
          class="quick-search__clear"
          @click="clearSearch"
          title="Очистить"
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
            <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>

        <div v-if="isLoading" class="quick-search__spinner">
          <svg width="16" height="16" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none" opacity="0.3"/>
            <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round">
              <animateTransform attributeName="transform" type="rotate" dur="1s" repeatCount="indefinite" values="0 12 12;360 12 12"/>
            </path>
          </svg>
        </div>
      </div>
    </div>

    <!-- Dropdown с подсказками -->
    <div
      v-if="showDropdown"
      ref="dropdown"
      class="quick-search__dropdown"
      @click.stop
    >
      <!-- Популярные поисковые запросы (показываем когда пустой ввод) -->
      <div v-if="!searchQuery && popularQueries.length > 0" class="quick-search__section">
        <div class="quick-search__section-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
            <path d="M16 6L18.29 8.29L13.41 13.17L9.41 9.17L2 16.59L3.41 18L9.41 12L13.41 16L19.71 9.71L22 12V6H16Z"
                  fill="currentColor"/>
          </svg>
          Популярные запросы
        </div>
        <div class="quick-search__popular-queries">
          <button
            v-for="(query, index) in popularQueries.slice(0, 6)"
            :key="`popular-${index}`"
            class="quick-search__popular-query"
            @click="selectPopularQuery(query)"
          >
            {{ query }}
          </button>
        </div>
      </div>

      <!-- Популярные категории (показываем когда пустой ввод) -->
      <div v-if="!searchQuery && popularCategories.length > 0" class="quick-search__section">
        <div class="quick-search__section-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
            <path d="M3 3H21V7H3V3ZM3 9H21V13H3V9ZM3 15H21V19H3V15Z" fill="currentColor"/>
          </svg>
          Популярные категории
        </div>
        <div class="quick-search__categories">
          <a
            v-for="category in popularCategories.slice(0, 8)"
            :key="`category-${category.id}`"
            :href="category.url"
            class="quick-search__category"
            @click="selectCategory(category)"
          >
            <span class="quick-search__category-name">{{ category.name }}</span>
            <span v-if="category.count" class="quick-search__category-count">{{ category.count }}</span>
          </a>
        </div>
      </div>

      <!-- Результаты поиска -->
      <div v-if="searchQuery && (suggestions.length > 0 || productSuggestions.length > 0 || categorySuggestions.length > 0)">
        <!-- Товары -->
        <div v-if="productSuggestions.length > 0" class="quick-search__section">
          <div class="quick-search__section-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
              <path d="M3 7V5A2 2 0 0 1 5 3H19A2 2 0 0 1 21 5V7H3ZM3 7V17A2 2 0 0 0 5 19H19A2 2 0 0 0 21 17V7H3ZM9 11V13H15V11H9Z"
                    stroke="currentColor" stroke-width="2" fill="none"/>
            </svg>
            Товары
          </div>
          <div
            v-for="(suggestion, index) in productSuggestions.slice(0, 5)"
            :key="`product-${index}`"
            class="quick-search__suggestion"
            :class="{ 'quick-search__suggestion--highlighted': index === highlightedIndex }"
            @click="selectSuggestion(suggestion)"
            @mouseenter="highlightedIndex = index"
          >
            <div class="quick-search__suggestion-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="2" fill="none"/>
                <path d="M9 9H15V15H9V9Z" fill="currentColor"/>
              </svg>
            </div>
            <div class="quick-search__suggestion-content">
              <span class="quick-search__suggestion-text" v-html="highlightMatch(suggestion.text)"></span>
              <span v-if="suggestion.sku" class="quick-search__suggestion-meta">{{ suggestion.sku }}</span>
            </div>
            <div v-if="suggestion.price" class="quick-search__suggestion-price">
              {{ formatPrice(suggestion.price) }} ₽
            </div>
          </div>
        </div>

        <!-- Категории -->
        <div v-if="categorySuggestions.length > 0" class="quick-search__section">
          <div class="quick-search__section-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
              <path d="M3 3H21V7H3V3ZM3 9H21V13H3V9ZM3 15H21V19H3V15Z" fill="currentColor"/>
            </svg>
            Категории
          </div>
          <div
            v-for="(suggestion, index) in categorySuggestions.slice(0, 3)"
            :key="`category-${index}`"
            class="quick-search__suggestion"
            :class="{ 'quick-search__suggestion--highlighted': index + productSuggestions.length === highlightedIndex }"
            @click="selectSuggestion(suggestion)"
            @mouseenter="highlightedIndex = index + productSuggestions.length"
          >
            <div class="quick-search__suggestion-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                <path d="M10 2L3 9V22H21V9L14 2H10Z" stroke="currentColor" stroke-width="2" fill="none"/>
              </svg>
            </div>
            <div class="quick-search__suggestion-content">
              <span class="quick-search__suggestion-text" v-html="highlightMatch(suggestion.text)"></span>
              <span v-if="suggestion.count" class="quick-search__suggestion-meta">{{ suggestion.count }} товаров</span>
            </div>
          </div>
        </div>

        <!-- Все результаты -->
        <div class="quick-search__section">
          <a
            :href="`/search?q=${encodeURIComponent(searchQuery)}`"
            class="quick-search__show-all"
            @click="handleShowAll"
          >
            Показать все результаты по запросу "{{ searchQuery }}"
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
              <path d="M9 18L15 12L9 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </a>
        </div>
      </div>

      <!-- Пустое состояние -->
      <div v-if="searchQuery && !isLoading && suggestions.length === 0 && productSuggestions.length === 0 && categorySuggestions.length === 0" class="quick-search__empty">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none">
          <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <p>По запросу "{{ searchQuery }}" ничего не найдено</p>
        <p class="quick-search__empty-hint">Попробуйте изменить запрос или воспользуйтесь категориями</p>
      </div>
    </div>

    <!-- Overlay для закрытия -->
    <div v-if="showDropdown" class="quick-search__overlay" @click="closeDropdown"></div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { useSearchUseCase } from '../../../composables/useSearchUseCase'

interface SearchSuggestion {
  text: string
  type: 'product' | 'category' | 'brand'
  url?: string
  sku?: string
  price?: number
  count?: number
  data?: any
}

interface PopularQuery {
  query: string
  count: number
}

interface PopularCategory {
  id: number
  name: string
  url: string
  count?: number
}

interface Props {
  placeholder?: string
  debounceDelay?: number
  maxSuggestions?: number
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Поиск товаров...',
  debounceDelay: 300,
  maxSuggestions: 10
})

// Композаблы
const { getAutocomplete, getPopularData, isLoading } = useSearchUseCase()

// Refs
const searchInput = ref<HTMLInputElement>()
const dropdown = ref<HTMLElement>()

// Reactive data
const searchQuery = ref('')
const suggestions = ref<SearchSuggestion[]>([])
const popularQueries = ref<string[]>([
  'подшипники',
  'уплотнители',
  'ремни',
  'цепи',
  'фильтры',
  'насосы'
])
const popularCategories = ref<PopularCategory[]>([
  { id: 1, name: 'Подшипники', url: '/catalog/bearings', count: 1250 },
  { id: 2, name: 'Уплотнители', url: '/catalog/seals', count: 890 },
  { id: 3, name: 'Ремни и цепи', url: '/catalog/belts-chains', count: 650 },
  { id: 4, name: 'Фильтры', url: '/catalog/filters', count: 420 }
])

const showDropdown = ref(false)
const isExpanded = ref(false)
const highlightedIndex = ref(-1)
const debounceTimer = ref<ReturnType<typeof setTimeout> | null>(null)

// Computed
const productSuggestions = computed(() =>
  suggestions.value.filter(s => s.type === 'product')
)

const categorySuggestions = computed(() =>
  suggestions.value.filter(s => s.type === 'category')
)

const totalSuggestions = computed(() =>
  productSuggestions.value.length + categorySuggestions.value.length
)

// Methods
const handleInput = () => {
  highlightedIndex.value = -1

  if (debounceTimer.value) {
    clearTimeout(debounceTimer.value)
  }

  if (searchQuery.value.length < 4) {
    suggestions.value = []
    return
  }

  debounceTimer.value = setTimeout(() => {
    loadSuggestions()
  }, props.debounceDelay)
}

const handleFocus = () => {
  showDropdown.value = true
  isExpanded.value = true

  if (searchQuery.value.length === 0) {
    // Показываем популярные запросы и категории
    loadPopularData()
  }
}

const handleBlur = () => {
  // Задержка чтобы успел обработаться клик
  setTimeout(() => {
    if (!dropdown.value?.contains(document.activeElement)) {
      closeDropdown()
    }
  }, 150)
}

const handleEscape = () => {
  if (showDropdown.value) {
    closeDropdown()
    searchInput.value?.blur()
  }
}

const handleTab = (event: KeyboardEvent) => {
  if (showDropdown.value) {
    event.preventDefault()
    closeDropdown()
  }
}

const handleSearch = () => {
  if (!searchQuery.value.trim()) return

  closeDropdown()
  window.location.href = `/search?q=${encodeURIComponent(searchQuery.value.trim())}`
}

const handleShowAll = () => {
  closeDropdown()
}

const clearSearch = () => {
  searchQuery.value = ''
  suggestions.value = []
  searchInput.value?.focus()
}

const closeDropdown = () => {
  showDropdown.value = false
  isExpanded.value = false
  highlightedIndex.value = -1
}

const loadSuggestions = async () => {
  if (!searchQuery.value || searchQuery.value.length < 4) return

  try {
    const result = await getAutocomplete(searchQuery.value.trim(), props.maxSuggestions)

    if (result.success && result.data) {
      suggestions.value = result.data.map((item: any) => ({
        text: item.text || item.name || item.title,
        type: item.type || 'product',
        url: item.url,
        sku: item.sku,
        price: item.price,
        count: item.count,
        data: item
      }))
    }
  } catch (error) {
    console.error('Ошибка загрузки подсказок:', error)
    suggestions.value = []
  }
}

const loadPopularData = async () => {
  try {
    const result = await getPopularData()

    if (result.success) {
      if (result.popular_queries) {
        popularQueries.value = result.popular_queries
      }

      if (result.popular_categories) {
        popularCategories.value = result.popular_categories
      }
    }
  } catch (error) {
    console.error('Ошибка загрузки популярных данных:', error)
  }
}

const selectSuggestion = (suggestion: SearchSuggestion) => {
  searchQuery.value = suggestion.text
  closeDropdown()

  if (suggestion.url) {
    window.location.href = suggestion.url
  } else {
    handleSearch()
  }
}

const selectPopularQuery = (query: string) => {
  searchQuery.value = query
  closeDropdown()
  handleSearch()
}

const selectCategory = (category: PopularCategory) => {
  closeDropdown()
  window.location.href = category.url
}

const highlightNext = () => {
  if (!showDropdown.value) return

  if (searchQuery.value.length === 0) {
    // Навигация по популярным элементам
    const totalItems = popularQueries.value.length + popularCategories.value.length
    highlightedIndex.value = Math.min(highlightedIndex.value + 1, totalItems - 1)
  } else {
    // Навигация по результатам поиска
    highlightedIndex.value = Math.min(highlightedIndex.value + 1, totalSuggestions.value - 1)
  }
}

const highlightPrevious = () => {
  if (!showDropdown.value) return
  highlightedIndex.value = Math.max(highlightedIndex.value - 1, -1)
}

const highlightMatch = (text: string): string => {
  if (!searchQuery.value.trim()) return text

  const query = searchQuery.value.trim()
  const regex = new RegExp(`(${query})`, 'gi')
  return text.replace(regex, '<mark>$1</mark>')
}

const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU').format(price)
}

// Обработчик клика вне компонента
const handleOutsideClick = (event: Event) => {
  const target = event.target as HTMLElement
  if (!target.closest('.quick-search')) {
    closeDropdown()
  }
}

// Lifecycle
onMounted(() => {
  document.addEventListener('click', handleOutsideClick)
})

onUnmounted(() => {
  document.removeEventListener('click', handleOutsideClick)
  if (debounceTimer.value) {
    clearTimeout(debounceTimer.value)
  }
})

// Expose methods
defineExpose({
  focus: () => searchInput.value?.focus(),
  clear: clearSearch,
  close: closeDropdown
})
</script>

<style lang="scss" scoped>
.quick-search {
  position: relative;
  width: 100%;

  &--expanded {
    z-index: 1000;
  }

  &__input-wrapper {
    position: relative;
  }

  &__input-container {
    position: relative;
    display: flex;
    align-items: center;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    transition: all 0.2s ease;

    &:focus-within {
      border-color: #009afe;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
  }

  &__icon {
    position: absolute;
    left: 16px;
    color: #9ca3af;
    pointer-events: none;
    z-index: 1;
  }

  &__input {
    width: 100%;
    padding: 14px 16px 14px 48px;
    border: none;
    outline: none;
    font-size: 16px;
    line-height: 1.5;
    background: transparent;
    border-radius: 10px;

    &::placeholder {
      color: #9ca3af;
    }
  }

  &__clear,
  &__spinner {
    position: absolute;
    right: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
  }

  &__clear {
    background: none;
    border: none;
    color: #9ca3af;
    cursor: pointer;
    border-radius: 4px;
    transition: all 0.2s ease;

    &:hover {
      background: #f3f4f6;
      color: #374151;
    }
  }

  &__spinner {
    color: #009afe;
  }

  &__dropdown {
    position: absolute;
    top: calc(100% + 8px);
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 20px 25px rgba(0, 0, 0, 0.1);
    max-height: 500px;
    overflow-y: auto;
    z-index: 50;
  }

  &__overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 40;
  }

  &__section {
    padding: 16px;
    border-bottom: 1px solid #f3f4f6;

    &:last-child {
      border-bottom: none;
    }
  }

  &__section-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    margin-bottom: 12px;
  }

  &__popular-queries {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  &__popular-query {
    padding: 6px 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    font-size: 14px;
    color: #4a5568;
    cursor: pointer;
    transition: all 0.2s ease;

    &:hover {
      background: #e2e8f0;
      color: #2d3748;
    }
  }

  &__categories {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 8px;
  }

  &__category {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    text-decoration: none;
    color: #4a5568;
    transition: all 0.2s ease;

    &:hover {
      background: #e2e8f0;
      color: #2d3748;
      border-color: #cbd5e0;
    }
  }

  &__category-name {
    font-size: 14px;
    font-weight: 500;
  }

  &__category-count {
    font-size: 12px;
    color: #9ca3af;
    background: white;
    padding: 2px 6px;
    border-radius: 10px;
  }

  &__suggestion {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    cursor: pointer;
    border-radius: 8px;
    transition: all 0.2s ease;

    &:hover,
    &--highlighted {
      background: #f8fafc;
    }

    &--highlighted {
      background: #eff6ff;
    }
  }

  &__suggestion-icon {
    flex-shrink: 0;
    color: #9ca3af;
  }

  &__suggestion-content {
    flex: 1;
    min-width: 0;
  }

  &__suggestion-text {
    display: block;
    font-size: 14px;
    line-height: 1.4;
    color: #1f2937;

    :deep(mark) {
      background: #fef3c7;
      color: #92400e;
      padding: 1px 2px;
      border-radius: 2px;
    }
  }

  &__suggestion-meta {
    display: block;
    font-size: 12px;
    color: #9ca3af;
    margin-top: 2px;
  }

  &__suggestion-price {
    flex-shrink: 0;
    font-size: 14px;
    font-weight: 600;
    color: #059669;
  }

  &__show-all {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    text-decoration: none;
    color: #009afe;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s ease;

    &:hover {
      background: #eff6ff;
      border-color: #bfdbfe;
    }
  }

  &__empty {
    padding: 32px 16px;
    text-align: center;
    color: #9ca3af;

    svg {
      margin-bottom: 16px;
      opacity: 0.5;
    }

    p {
      margin: 0 0 8px 0;
      font-size: 14px;

      &:first-of-type {
        color: #4b5563;
        font-weight: 500;
      }
    }
  }

  &__empty-hint {
    font-size: 13px !important;
  }
}

// Mobile styles
@media (max-width: 768px) {
  .quick-search {
    &__dropdown {
      left: -16px;
      right: -16px;
      max-height: 60vh;
    }

    &__categories {
      grid-template-columns: 1fr;
    }

    &__suggestion {
      padding: 16px 12px;
    }

    &__section {
      padding: 12px 16px;
    }
  }
}
</style>