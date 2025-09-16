<template>
  <div class="search-component">
    <div class="search-form" @click.stop>
      <div class="search-form__wrapper">
        <input
          ref="searchInput"
          v-model="searchQuery"
          type="text"
          class="search-form__input"
          :placeholder="placeholder"
          @input="handleInput"
          @focus="handleFocus"
          @blur="handleBlur"
          @keydown.enter="handleSearch"
          @keydown.arrow-down.prevent="highlightNext"
          @keydown.arrow-up.prevent="highlightPrevious"
          @keydown.escape="hideSuggestions"
        />

        <button
          type="button"
          class="search-form__button"
          @click="handleSearch"
          :disabled="isLoading"
        >
          <svg v-if="!isLoading" width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M21 21L16.514 16.506L21 21ZM19 10.5C19 15.194 15.194 19 10.5 19C5.806 19 2 15.194 2 10.5C2 5.806 5.806 2 10.5 2C15.194 2 19 5.806 19 10.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span v-else class="search-form__spinner"></span>
          Найти
        </button>

        <button
          v-if="searchQuery"
          type="button"
          class="search-form__clear"
          @click="clearSearch"
        >
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
      </div>

      <!-- Автодополнение -->
      <div
        v-if="showSuggestions && suggestions.length > 0"
        class="search-suggestions"
        @click.stop
      >
        <div
          v-for="(suggestion, index) in suggestions"
          :key="index"
          class="search-suggestions__item"
          :class="{ 'search-suggestions__item--highlighted': index === highlightedIndex }"
          @click="selectSuggestion(suggestion)"
          @mouseenter="highlightedIndex = index"
        >
          <div class="search-suggestions__content">
            <span class="search-suggestions__text" v-html="highlightMatch(suggestion.text)"></span>
            <span v-if="suggestion.type" class="search-suggestions__type">{{ suggestion.type }}</span>
          </div>
          <div v-if="suggestion.count" class="search-suggestions__count">
            {{ suggestion.count }}
          </div>
        </div>
      </div>

      <!-- Индикатор загрузки автодополнения -->
      <div v-if="isLoadingSuggestions" class="search-suggestions search-suggestions--loading">
        <div class="search-suggestions__item">
          <span class="search-form__spinner"></span>
          Загрузка...
        </div>
      </div>

      <!-- Пустое состояние для автодополнения -->
      <div v-if="showSuggestions && !isLoadingSuggestions && suggestions.length === 0 && searchQuery.length >= 2" class="search-suggestions">
        <div class="search-suggestions__item search-suggestions__item--empty">
          Ничего не найдено
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'
import { useSearchUseCase } from '../../../composables/useSearchUseCase'

interface SearchSuggestion {
  text: string
  type?: string
  count?: number
  url?: string
  data?: any
}

interface Props {
  placeholder?: string
  showAutocomplete?: boolean
  minChars?: number
  debounceDelay?: number
  initialQuery?: string
  searchUrl?: string
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Поиск товаров...',
  showAutocomplete: true,
  minChars: 2,
  debounceDelay: 300,
  initialQuery: '',
  searchUrl: '/catalog/search'
})

const emit = defineEmits<{
  search: [query: string]
  suggestion: [suggestion: SearchSuggestion]
  clear: []
}>()

// Композаблы
const { getAutocomplete, isLoading: isLoadingSuggestions } = useSearchUseCase()

// Реф на инпут
const searchInput = ref<HTMLInputElement>()

// Реактивные данные
const searchQuery = ref(props.initialQuery)
const suggestions = ref<SearchSuggestion[]>([])
const showSuggestions = ref(false)
const highlightedIndex = ref(-1)
const isLoading = ref(false)
const debounceTimer = ref<number | null>(null)

// Вычисляемые свойства
const canShowAutocomplete = computed(() => {
  return props.showAutocomplete && searchQuery.value.length >= props.minChars
})

// Методы
const handleInput = () => {
  highlightedIndex.value = -1

  if (!canShowAutocomplete.value) {
    hideSuggestions()
    return
  }

  // Дебаунс для автодополнения
  if (debounceTimer.value) {
    clearTimeout(debounceTimer.value)
  }

  debounceTimer.value = setTimeout(() => {
    loadSuggestions()
  }, props.debounceDelay)
}

const handleFocus = () => {
  if (canShowAutocomplete.value && suggestions.value.length > 0) {
    showSuggestions.value = true
  }
}

const handleBlur = () => {
  // Задержка чтобы успел обработаться клик по подсказке
  setTimeout(() => {
    hideSuggestions()
  }, 150)
}

const handleSearch = async () => {
  if (!searchQuery.value.trim()) return

  hideSuggestions()
  isLoading.value = true

  try {
    emit('search', searchQuery.value.trim())

    // Если есть URL для поиска, переходим на него
    if (props.searchUrl) {
      const url = new URL(props.searchUrl, window.location.origin)
      url.searchParams.set('q', searchQuery.value.trim())
      window.location.href = url.toString()
    }
  } finally {
    isLoading.value = false
  }
}

const clearSearch = () => {
  searchQuery.value = ''
  hideSuggestions()
  emit('clear')
  searchInput.value?.focus()
}

const loadSuggestions = async () => {
  if (!canShowAutocomplete.value) return

  try {
    const result = await getAutocomplete(searchQuery.value.trim())

    if (result.success && result.data) {
      suggestions.value = result.data.map((item: any) => ({
        text: item.text || item.name || item.title,
        type: item.type || 'товар',
        count: item.count,
        url: item.url,
        data: item
      }))

      if (suggestions.value.length > 0) {
        showSuggestions.value = true
      }
    }
  } catch (error) {
    console.error('Ошибка загрузки автодополнения:', error)
    suggestions.value = []
  }
}

const selectSuggestion = (suggestion: SearchSuggestion) => {
  searchQuery.value = suggestion.text
  hideSuggestions()

  emit('suggestion', suggestion)

  if (suggestion.url) {
    window.location.href = suggestion.url
  } else {
    handleSearch()
  }
}

const hideSuggestions = () => {
  showSuggestions.value = false
  highlightedIndex.value = -1
}

const highlightNext = () => {
  if (!showSuggestions.value || suggestions.value.length === 0) return

  highlightedIndex.value = Math.min(
    highlightedIndex.value + 1,
    suggestions.value.length - 1
  )
}

const highlightPrevious = () => {
  if (!showSuggestions.value || suggestions.value.length === 0) return

  highlightedIndex.value = Math.max(highlightedIndex.value - 1, -1)
}

const highlightMatch = (text: string): string => {
  if (!searchQuery.value.trim()) return text

  const query = searchQuery.value.trim()
  const regex = new RegExp(`(${query})`, 'gi')
  return text.replace(regex, '<mark>$1</mark>')
}

// Обработчик клика вне компонента
const handleOutsideClick = (event: Event) => {
  const target = event.target as HTMLElement
  if (!target.closest('.search-component')) {
    hideSuggestions()
  }
}

// Хуки жизненного цикла
onMounted(() => {
  document.addEventListener('click', handleOutsideClick)
})

onUnmounted(() => {
  document.removeEventListener('click', handleOutsideClick)
  if (debounceTimer.value) {
    clearTimeout(debounceTimer.value)
  }
})

// Экспорт методов для внешнего использования
defineExpose({
  focus: () => searchInput.value?.focus(),
  clear: clearSearch,
  search: handleSearch
})
</script>

<style lang="scss" scoped>
.search-component {
  position: relative;
  width: 100%;
}

.search-form {
  position: relative;
  width: 100%;

  &__wrapper {
    position: relative;
    display: flex;
    align-items: center;
    background: white;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    transition: border-color 0.2s ease;

    &:focus-within {
      border-color: #009afe;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
  }

  &__input {
    flex: 1;
    padding: 12px 16px;
    border: none;
    outline: none;
    font-size: 16px;
    line-height: 1.5;
    background: transparent;

    &::placeholder {
      color: #9ca3af;
    }
  }

  &__button {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    margin: 4px;
    background: #009afe;
    color: white;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;

    &:hover:not(:disabled) {
      background: #0088e6;
    }

    &:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    svg {
      width: 16px;
      height: 16px;
    }
  }

  &__clear {
    position: absolute;
    right: 116px;
    top: 50%;
    transform: translateY(-50%);
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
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
    width: 16px;
    height: 16px;
    border: 2px solid currentColor;
    border-top-color: transparent;
    border-radius: 50%;
    animation: spin 1s linear infinite;
  }
}

.search-suggestions {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  z-index: 50;
  background: white;
  border: 1px solid #e5e7eb;
  border-top: none;
  border-radius: 0 0 8px 8px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  max-height: 300px;
  overflow-y: auto;

  &--loading {
    .search-suggestions__item {
      justify-content: center;
      color: #9ca3af;
    }
  }

  &__item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f3f4f6;
    transition: background-color 0.2s ease;

    &:last-child {
      border-bottom: none;
    }

    &:hover,
    &--highlighted {
      background: #f8fafc;
    }

    &--empty {
      color: #9ca3af;
      cursor: default;

      &:hover {
        background: transparent;
      }
    }
  }

  &__content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  &__text {
    font-size: 14px;
    line-height: 1.4;

    :deep(mark) {
      background: #fef3c7;
      color: #92400e;
      padding: 1px 2px;
      border-radius: 2px;
    }
  }

  &__type {
    font-size: 12px;
    color: #6b7280;
    text-transform: capitalize;
  }

  &__count {
    font-size: 12px;
    color: #9ca3af;
    background: #f3f4f6;
    padding: 2px 6px;
    border-radius: 10px;
    min-width: 20px;
    text-align: center;
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

// Responsive
@media (max-width: 768px) {
  .search-form {
    &__button {
      padding: 12px 16px;
      font-size: 0;

      svg {
        margin: 0;
      }
    }

    &__clear {
      right: 52px;
    }
  }
}
</style>