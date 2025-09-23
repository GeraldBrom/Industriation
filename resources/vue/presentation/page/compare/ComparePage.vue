<script setup lang="ts">
import { onMounted, watch, nextTick, onUnmounted, ref, computed } from 'vue'
import { useCompareStore } from '../../../stores/compareStore'
import { useAuthStore } from '../../../stores/authStore'
import { ButtonInitializer } from '../../services/ButtonInitializer'
import CompareStickyPanel from './CompareStickyPanel.vue'
import CompareProductCard from '../../components/card/CompareProductCard.vue'
import ProductCard from '../../components/card/ProductCard.vue'

const isGuest = ref(true)
const userId = ref<string | null>(null)
const activeCategory = ref<string>('all')

// Инициализируем stores
const authStore = useAuthStore()
const compareStore = useCompareStore()

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU').format(price)
}

// Функция для получения значения атрибута для конкретного товара
const getAttributeValue = (attribute: any, productId: number): string => {

  if (!attribute || !attribute.values_by_product) {
    return '—'
  }

  const productValues = attribute.values_by_product.get(productId)

  if (!productValues) {
    return '—'
  }

  if (Array.isArray(productValues)) {
    const result = productValues.length > 0 ? productValues.join(', ') : '—'
    return result
  }

  const result = productValues ? String(productValues) : '—'
  return result
}

// Создание структуры сравнения из attributeGroups товаров
const processCompareData = computed(() => {
  if (!activeProducts.value || activeProducts.value.length === 0) {
    return []
  }

  // Логируем структуру каждого товара
  activeProducts.value.forEach((product, index) => {

    // Нормализуем данные если нужно
    if (!product.attributeGroups && product.attribute_groups) {
      product.attributeGroups = product.attribute_groups
    }
  })

  // Собираем все группы атрибутов из всех товаров
  const allGroupsMap = new Map()

  activeProducts.value.forEach((product, productIndex) => {

    if (product.attributeGroups && Array.isArray(product.attributeGroups)) {

      product.attributeGroups.forEach((group, groupIndex) => {

        // Пропускаем группу "Шапка" как в карточке товара
        if (group.name === 'Шапка') {
          return
        }

        if (!allGroupsMap.has(group.name)) {
          allGroupsMap.set(group.name, new Map())
        }

        const groupAttributes = allGroupsMap.get(group.name)

        if (group.attributes && Array.isArray(group.attributes)) {

          group.attributes.forEach((attribute, attrIndex) => {

            if (!groupAttributes.has(attribute.name)) {
              groupAttributes.set(attribute.name, {
                id: attribute.id || Math.random(),
                name: attribute.name,
                values_by_product: new Map()
              })
            }

            const attr = groupAttributes.get(attribute.name)
            // В структуре данных у каждого атрибута есть поле 'value', а не 'values'
            const attributeValue = attribute.value || attribute.value_from || ''
            attr.values_by_product.set(product.id, [attributeValue])
          })
        }
      })
    }
  })

  // Преобразуем в структуру для отображения
  const processedGroups = []

  allGroupsMap.forEach((attributes, groupName) => {
    const processedAttributes = []

    attributes.forEach((attribute, attributeName) => {
      // Получаем все уникальные значения для определения различий
      const uniqueValues = new Set()

      activeProducts.value.forEach(product => {
        const productValues = attribute.values_by_product.get(product.id) || []
        const value = Array.isArray(productValues) ? productValues.join(', ') : (productValues || '—')
        uniqueValues.add(value)
      })

      // Определяем, различаются ли значения
      const isDifferent = uniqueValues.size > 1

      processedAttributes.push({
        id: attribute.id,
        name: attributeName,
        is_different: isDifferent,
        unique_values_count: uniqueValues.size,
        values_by_product: attribute.values_by_product
      })
    })

    processedGroups.push({
      id: Math.random(), // Временный ID для группы
      name: groupName,
      attributes: processedAttributes
    })
  })

  return processedGroups
})

// Фильтрованные данные для отображения (с учетом "только различающиеся")
const filteredCompareData = computed(() => {
  if (!compareStore.showOnlyDifferent) {
    return processCompareData.value
  }

  return processCompareData.value.map(category => ({
    ...category,
    attributes: category.attributes.filter(attr => attr.is_different)
  })).filter(category => category.attributes.length > 0)
})

// Группировка товаров по категориям
const groupedProducts = computed(() => {
  const groups = new Map<string, any[]>()

  compareStore.compareProducts.forEach(product => {
    const categoryName = 'Все товары'
    if (!groups.has(categoryName)) {
      groups.set(categoryName, [])
    }
    groups.get(categoryName)!.push(product)
  })

  const result = Array.from(groups.entries()).map(([name, products]) => ({
    name,
    count: products.length,
    products
  }))

  // Инициализируем активную категорию при изменении товаров
  if (result.length > 0 && activeCategory.value === 'all') {
    activeCategory.value = result[0].name
  }

  return result
})

// Получение активных товаров для отображения
const activeProducts = computed(() => {
  if (activeCategory.value === 'all') {
    return compareStore.compareProducts
  }

  const group = groupedProducts.value.find(g => g.name === activeCategory.value)
  return group ? group.products : []
})

// Проверка различий в ценах
const pricesAreDifferent = computed(() => {
  if (!activeProducts.value || activeProducts.value.length < 2) {
    return false
  }

  const uniquePrices = new Set(activeProducts.value.map(product => product.price))
  return uniquePrices.size > 1
})

// Проверка различий в SKU
const skusAreDifferent = computed(() => {
  if (!activeProducts.value || activeProducts.value.length < 2) {
    return false
  }

  const uniqueSkus = new Set(activeProducts.value.map(product => product.sku))
  return uniqueSkus.size > 1
})

// Переключение активной категории
const setActiveCategory = (categoryName: string) => {
  activeCategory.value = categoryName
}

// Переключение режима "только различающиеся"
const toggleDifferentOnly = () => {
  compareStore.setShowOnlyDifferent(!compareStore.showOnlyDifferent)
}

const loadCompare = async () => {
  await compareStore.initCompare() // Обычная инициализация без принудительной перезагрузки
  if (compareStore.hasItems) {
    await compareStore.loadCompareProducts()
    // Обновляем состояние кнопок после загрузки товаров
    await updateCompareButtonsState()
  }
}

// Очистка сравнения без подтверждения
const clearCompare = async () => {
  await compareStore.clearCompare()
}

// Функция для инициализации кнопок сравнения в динамических карточках
const initDynamicCompareButtons = async () => {
  // Ждем следующий тик, чтобы DOM обновился
  await nextTick()
  
  // Ищем все кнопки в динамических сетках сравнения
  const dynamicGrids = [
    document.getElementById('dynamic-compare-grid'),
    document.getElementById('dynamic-compare-products-grid')
  ].filter(Boolean)
  
  for (const grid of dynamicGrids) {
    if (!grid) continue
    
    const buttons = grid.querySelectorAll('[data-vue-component]:not([data-vue-initialized])')
    
    // Используем статический импорт ButtonInitializer
    try {
      const initializer = new ButtonInitializer()
      
      // Инициализируем каждую кнопку
      for (const button of buttons) {
        const element = button as HTMLElement
        
        // Для кнопки сравнения устанавливаем активное состояние
        if (element.getAttribute('data-vue-component') === 'BtnCompareCard') {
          // Все товары на странице сравнения должны быть активными
          element.setAttribute('data-initial-active', 'true')
        }
        
        await initializer.initializeVueComponent(element)
      }
      
      // После инициализации принудительно обновляем состояние всех кнопок сравнения
      await updateCompareButtonsState()
    } catch (error) {
      console.error('Ошибка инициализации кнопок:', error)
    }
  }
}

// Функция для обновления состояния кнопок сравнения
const updateCompareButtonsState = async () => {
  await nextTick()

  // Генерируем событие обновления состояния сравнения для всех кнопок
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('compare:state-updated', {
      detail: {
        compareItems: compareStore.compareProducts.map(p => p.id)
      }
    }))
  }
}

// Функция для удаления товара из DOM
const removeProductFromDOM = (productId: number) => {
  const productCard = document.querySelector(`[data-testid="product-card-${productId}"]`)
  if (productCard) {
    const compareItem = productCard.closest('.compare-item, .compare-product-item') as HTMLElement
    if (compareItem) {
      compareItem.style.opacity = '0'
      compareItem.style.transform = 'translateY(-20px)'
      setTimeout(() => {
        compareItem.remove()
      }, 300)
    }
  }
}

// Функция для удаления товара из сравнения (для sticky панели)
const handleRemoveProduct = async (productId: number) => {
  try {
    // Используем toggleCompare для удаления товара из сравнения
    await compareStore.toggleCompare(productId)
  } catch (error) {
    console.error('ComparePage: ошибка при удалении товара из сравнения:', error)
  }
}

// Слушаем события удаления товаров из сравнения
const handleCompareToggle = (event: CustomEvent) => {
  const { productId, isActive } = event.detail
  if (!isActive) {
    // Товар удален из сравнения
    removeProductFromDOM(parseInt(productId))
  }
}

// Добавляем глобальный слушатель событий
if (typeof window !== 'undefined') {
  window.addEventListener('compare:toggle', handleCompareToggle as EventListener)
}

// Отслеживаем изменения в списке товаров
watch(() => compareStore.compareProducts.length, (newLength, oldLength) => {
  // Если товары закончились, показываем пустое состояние
  if (newLength === 0 && oldLength > 0) {
    setTimeout(() => {
      window.location.reload() // Только при полной очистке
    }, 1000)
  }
})

onMounted(async () => {
  
  // Определяем авторизацию по токену
  if (authStore.token) {
    // Если есть токен, но пользователь не загружен - загружаем
    if (!authStore.isAuthenticated) {
      await authStore.fetchUser()
    }
    
    // Если после загрузки пользователь авторизован - устанавливаем правильные значения
    if (authStore.isAuthenticated && authStore.user) {
      isGuest.value = false
      userId.value = authStore.user.id?.toString() || null
    } else {
      isGuest.value = true
      userId.value = null
    }
  } else {
    isGuest.value = true
    userId.value = null
  }
  
  // Загружаем сравнение
  await loadCompare()
  
  
  await initDynamicCompareButtons()
  
  // Обновляем состояние всех кнопок после полной инициализации
  await updateCompareButtonsState()
})

// Отслеживаем изменения в списке товаров для переинициализации кнопок
watch(() => compareStore.compareProducts.length, async (newLength, oldLength) => {
  // Инициализируем кнопки только если товары добавились (не при первой загрузке)
  if (newLength > 0 && oldLength !== undefined) {
    await nextTick() // Ждем обновления DOM
    await initDynamicCompareButtons()
  }
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:toggle', handleCompareToggle as EventListener)
  }
})
</script>

<template>
  <div class="compare-page-content">
    <!-- Sticky панель с мини-карточками товаров -->
    <CompareStickyPanel 
      v-if="compareStore.hasItems && compareStore.compareProducts.length > 0"
      :products="compareStore.compareProducts"
      :clear-compare="clearCompare"
      @remove-product="handleRemoveProduct"
    />

    <!-- Состояние загрузки -->
    <div v-if="compareStore.isLoading" class="compare-loading">
      <div class="loading-spinner"></div>
      <p>Загрузка товаров для сравнения...</p>
    </div>

    <!-- Ошибка -->
    <div v-else-if="compareStore.error" class="compare-error">
      <div class="error-icon">⚠️</div>
      <h3>Ошибка загрузки</h3>
      <p>{{ compareStore.error }}</p>
      <button @click="loadCompare" class="btn-retry">
        Попробовать снова
      </button>
    </div>

    <!-- Пустое сравнение -->
    <div v-else-if="!compareStore.hasItems" class="compare-empty">
      <div class="compare-empty-icon">⚖️</div>
      <h2 class="compare-empty-title">Список сравнения пуст</h2>
      <p class="compare-empty-text">
        Добавляйте товары в сравнение, чтобы найти лучший вариант
      </p>
      
      
      <a href="http://127.0.0.1:8000/catalog" class="btn-catalog">
        Перейти в каталог
      </a>
    </div>

    <!-- Недостаточно товаров для полного сравнения -->
    <div v-else-if="compareStore.compareCount === 1" class="compare-insufficient">
      <div class="compare-insufficient-icon">📊</div>
      <h2 class="compare-insufficient-title">Добавьте еще товары для сравнения</h2>
      <p class="compare-insufficient-text">
        Для полноценного сравнения рекомендуется добавить еще товары. У вас: {{ compareStore.compareCount }}
      </p>
      
      <!-- Показываем товары в сравнении -->
      <div class="compare-grid" id="dynamic-compare-grid">
        <div
          v-for="product in compareStore.compareProducts"
          :key="product.id"
          class="compare-item"
        >
          <ProductCard
            :product="product"
            :compare-active="true"
          />
        </div>
      </div>
      
      <a href="http://127.0.0.1:8000/catalog" class="btn-catalog">
        Добавить товары из каталога
      </a>
    </div>

    <!-- Полное сравнение товаров -->
    <div v-else class="compare-content-loaded">
      <!-- Заголовок сравнения с кнопкой очистки -->
      <div class="compare-header">
        <h1 class="compare-title">Сравнение товаров</h1>
        <button @click="clearCompare" class="btn-clear-all">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 4L11.466 12.0086C11.4193 12.71 11.3959 13.0607 11.2444 13.3267C11.111 13.5608 10.9098 13.749 10.6674 13.8665C10.392 14 10.0404 14 9.33743 14H6.66247C5.95947 14 5.60797 14 5.33255 13.8665C5.09007 13.749 4.88889 13.5608 4.75551 13.3267C4.60401 13.0607 4.58063 12.71 4.53387 12.0086L3.99996 4M2.66663 4H13.3333M10.6666 4L10.4862 3.45871C10.3114 2.93417 10.2239 2.67189 10.0618 2.47799C9.91856 2.30675 9.73469 2.17421 9.52696 2.09252C9.29169 2 9.01529 2 8.46236 2H7.53756C6.98463 2 6.70823 2 6.47297 2.09252C6.26524 2.17421 6.08135 2.30675 5.93815 2.47799C5.77599 2.67189 5.68857 2.93417 5.51372 3.45871L5.33329 4" stroke="#595959" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Удалить все</span>
        </button>
      </div>

      <!-- Табы категорий -->
      <div v-if="groupedProducts.length > 1" class="compare-category-tabs">
        <button
          v-for="group in groupedProducts"
          :key="group.name"
          :class="['compare-category-tab', { 'active': activeCategory === group.name }]"
          @click="setActiveCategory(group.name)"
        >
          {{ group.name }} {{ group.count }}
        </button>
      </div>

      <!-- Товары для сравнения -->
      <div class="compare-products-grid" id="dynamic-compare-products-grid">
        <div
          v-for="product in activeProducts"
          :key="product.id"
          class="compare-product-item"
        >
          <CompareProductCard :product="product" />
        </div>
      </div>

    </div>

    <!-- Блок сравнения характеристик (вне контейнера) -->
    <div v-if="filteredCompareData && filteredCompareData.length > 0" class="compare-characteristics">
      <div class="container">
        <!-- Заголовок с переключателем -->
        <div class="compare-characteristics-header">
          <h2 class="compare-characteristics-title">Сравнение характеристик</h2>
          <div class="compare-filter-controls">
            <div class="compare-filter-toggle">
              <div class="compare-filter-icon">
                <img src="/assets/icons/compare/CompareToggle.svg" alt="Только различающиеся"></img>
              </div>
              <span class="compare-filter-label">Только различающиеся</span>
            </div>
            <button 
              class="compare-toggle-switch"
              :class="{ 'active': compareStore.showOnlyDifferent }"
              @click="toggleDifferentOnly"
              :aria-label="compareStore.showOnlyDifferent ? 'Показать все характеристики' : 'Показать только различающиеся'"
            >
              <div class="switch-track">
                <div class="switch-thumb"></div>
              </div>
            </button>
          </div>
        </div>

        <!-- Таблица сравнения характеристик в стиле карточки товара -->
        <div class="product-characteristics">
          <!-- Заголовки с ценами и артикулами -->
          <div class="compare-products-header">
            <div
              v-for="product in activeProducts"
              :key="`header-${product.id}`"
              class="compare-product-header"
            >
              <div class="compare-product-price">{{ formatPrice(product.price) }} ₽</div>
              <div class="compare-product-sku">{{ product.sku }}</div>
            </div>
          </div>

          <!-- Цена как атрибут -->
          <div class="characteristics-group">
            <div class="characteristics-grid">
              <div class="characteristics-row" :class="{ 'different': pricesAreDifferent }">
                <div
                  v-for="(product, productIndex) in activeProducts"
                  :key="`price-${product.id}`"
                  class="characteristics-item"
                >
                  <div class="characteristics-item-header">
                    <div
                      v-if="pricesAreDifferent && productIndex === 0"
                      class="compare-different-icon"
                      title="Различающееся значение"
                    >
                      <img src="/assets/icons/compare/CompareAttribute.svg" alt="Различающееся значение" />
                    </div>
                    <dt class="characteristics-item__term">Цена</dt>
                  </div>
                  <dd class="characteristics-item__definition">
                    {{ formatPrice(product.price) }} ₽
                  </dd>
                </div>
              </div>
            </div>
          </div>

          <!-- Код товара на сайте как атрибут -->
          <div class="characteristics-group">
            <div class="characteristics-grid">
              <div class="characteristics-row" :class="{ 'different': skusAreDifferent }">
                <div
                  v-for="(product, productIndex) in activeProducts"
                  :key="`sku-${product.id}`"
                  class="characteristics-item"
                >
                  <div class="characteristics-item-header">
                    <div
                      v-if="skusAreDifferent && productIndex === 0"
                      class="compare-different-icon"
                      title="Различающееся значение"
                    >
                      <img src="/assets/icons/compare/CompareAttribute.svg" alt="Различающееся значение" />
                    </div>
                    <dt class="characteristics-item__term">Код товара на сайте</dt>
                  </div>
                  <dd class="characteristics-item__definition">
                    {{ product.sku }}
                  </dd>
                </div>
              </div>
            </div>
          </div>

          <!-- Категории характеристик -->
          <div
            v-for="category in filteredCompareData"
            :key="category.id"
            class="characteristics-group"
          >
            <!-- Заголовок категории -->
            <h3 class="characteristics-group__title">{{ category.name }}</h3>

            <!-- Сетка характеристик -->
            <div class="characteristics-grid">
              <!-- Строки атрибутов категории -->
              <div
                v-for="attribute in (category.attributes || [])"
                :key="attribute.id || Math.random()"
                class="characteristics-row"
                :class="{ 'different': attribute.is_different }"
              >
                <!-- Значения для каждого товара с названием атрибута над каждым -->
                <div
                  v-for="(product, productIndex) in activeProducts"
                  :key="`${attribute.id}-${product.id}`"
                  class="characteristics-item"
                >
                  <div class="characteristics-item-header">
                    <div
                      v-if="attribute.is_different && productIndex === 0"
                      class="compare-different-icon"
                      title="Различающееся значение"
                    >
                      <img src="/assets/icons/compare/CompareAttribute.svg" alt="Различающееся значение" />
                    </div>
                    <dt class="characteristics-item__term">{{ attribute.name }}</dt>
                  </div>
                  <dd class="characteristics-item__definition">
                    {{ getAttributeValue(attribute, product.id) }}
                  </dd>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.container{
  padding: 32px 0;
}

</style>
