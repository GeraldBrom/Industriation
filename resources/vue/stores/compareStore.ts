import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useAuthStore } from './authStore'
import type { CompareProduct } from '../types/product'
import { getProductImageUrl } from '../utils/images'

// Утилиты для debouncing и кэширования
const debounce = (func: Function, delay: number) => {
  let timeoutId: NodeJS.Timeout
  return (...args: any[]) => {
    clearTimeout(timeoutId)
    timeoutId = setTimeout(() => func.apply(null, args), delay)
  }
}

// Кэш для продуктов
const productCache = new Map<string, { data: CompareProduct[], timestamp: number }>()
const CACHE_DURATION = 5 * 60 * 1000 // 5 минут

interface CompareResponse {
  success: boolean
  data?: {
    products: CompareProduct[]
    count: number
    categories?: CompareCategory[]
  }
  products?: CompareProduct[]
  count?: number
  message?: string
}

interface CompareCategory {
  id: number
  name: string
  attributes: CompareAttribute[]
  products?: CompareProduct[]
}

interface CompareAttribute {
  id: number
  name: string
  values: CompareAttributeValue[]
  is_different?: boolean
}

interface CompareAttributeValue {
  product_id: number
  value: string
}

const COMPARE_STORAGE_KEY = 'guest_compare'
const STORAGE_EVENT_KEY = 'compare_sync'
const MAX_COMPARE_ITEMS = 10

export const useCompareStore = defineStore('compare', () => {
  // State
  const compareItems = ref<number[]>([])
  const compareProducts = ref<CompareProduct[]>([])
  const compareData = ref<CompareCategory[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  const isInitialized = ref(false)
  const showOnlyDifferent = ref(false)
  const lastSyncTimestamp = ref(0)

  // Computed
  const compareCount = computed(() => compareItems.value.length)
  const hasItems = computed(() => compareCount.value > 0)
  const canCompare = computed(() => compareCount.value >= 1)

  // Генерация session ID для гостей
  const getSessionId = (): string => {
    let sessionId = localStorage.getItem('guest_session_id')
    if (!sessionId) {
      sessionId = 'guest_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
      localStorage.setItem('guest_session_id', sessionId)
    }
    return sessionId
  }

  // Загрузка сравнения из localStorage для гостей
  const loadGuestCompare = (): number[] => {
    try {
      const stored = localStorage.getItem(COMPARE_STORAGE_KEY)
      return stored ? JSON.parse(stored) : []
    } catch {
      return []
    }
  }

  // Сохранение сравнения в localStorage для гостей + синхронизация между вкладками
  const saveGuestCompare = (items: number[]): void => {
    try {
      localStorage.setItem(COMPARE_STORAGE_KEY, JSON.stringify(items))

      // Генерируем событие для синхронизации между вкладками
      localStorage.setItem(STORAGE_EVENT_KEY, JSON.stringify({
        timestamp: Date.now(),
        action: 'update',
        items: items
      }))
    } catch (error) {
      console.error('Ошибка сохранения в localStorage:', error)
    }
  }

  // Debounced версия для уменьшения частоты сохранений
  const debouncedSaveGuestCompare = debounce(saveGuestCompare, 300)

  // Инициализация сравнения
  const initCompare = async (force: boolean = false): Promise<void> => {
    if (isInitialized.value && !force) {
      return
    }

    const authStore = useAuthStore()

    if (authStore.isAuthenticated) {
      await loadUserCompare()
    } else {
      const loadedItems = loadGuestCompare()
      const existingItems = [...compareItems.value]
      const mergedItems = [...new Set([...existingItems, ...loadedItems])]

      compareItems.value = mergedItems

      if (compareItems.value.length > 0) {
        await loadCompareProducts()
      }
    }

    isInitialized.value = true
  }

  // Загрузка сравнения авторизованного пользователя
  const loadUserCompare = async (): Promise<void> => {
    const authStore = useAuthStore()
    if (!authStore.isAuthenticated) return

    isLoading.value = true
    error.value = null

    try {
      const response = await window.axios.get('/api/compare', {
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
        },
      })

      const data: CompareResponse = response.data

      if (data.success && data.data) {
        const normalizedProducts = data.data.products.map(product => ({
          ...product,
          main_image: getProductImageUrl(product.main_image, '/assets/images/no-image.jpg')
        }))

        compareProducts.value = normalizedProducts
        compareItems.value = normalizedProducts.map(p => p.id)

        if (data.data.categories) {
          compareData.value = data.data.categories
        }
      } else {
        error.value = data.message || 'Ошибка загрузки сравнения'
      }
    } catch (err) {
      error.value = 'Ошибка сети при загрузке сравнения'
      console.error('Ошибка загрузки compare:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Функция для проверки кэша
  const getCachedProducts = (items: number[]): CompareProduct[] | null => {
    const cacheKey = items.sort((a, b) => a - b).join(',')
    const cached = productCache.get(cacheKey)

    if (cached && Date.now() - cached.timestamp < CACHE_DURATION) {
      return cached.data
    }

    return null
  }

  // Функция для сохранения в кэш
  const setCachedProducts = (items: number[], products: CompareProduct[]): void => {
    const cacheKey = items.sort((a, b) => a - b).join(',')
    productCache.set(cacheKey, {
      data: products,
      timestamp: Date.now()
    })
  }

  // Загрузка информации о товарах по ID (для гостей) с кэшированием
  const loadCompareProducts = async (): Promise<void> => {
    if (compareItems.value.length === 0) {
      compareProducts.value = []
      compareData.value = []
      return
    }

    // Проверяем кэш
    const cachedProducts = getCachedProducts(compareItems.value)
    if (cachedProducts) {
      compareProducts.value = cachedProducts
      return
    }

    // Проверяем, не загружаем ли мы уже данные
    if (isLoading.value) {
      return
    }

    isLoading.value = true
    error.value = null

    try {
      const response = await window.axios.post('/api/compare/products', {
        product_ids: compareItems.value
      })

      const data: CompareResponse = response.data

      if (data.success && data.data) {
        let processedProducts: CompareProduct[] = []

        if (data.data.categories) {
          const allProducts = data.data.categories.flatMap(category => category.products || [])
          processedProducts = allProducts.map(product => ({
            ...product,
            main_image: getProductImageUrl(product.main_image, '/assets/images/no-image.jpg'),
            // Нормализуем snake_case к camelCase
            attributeGroups: product.attribute_groups || product.attributeGroups || []
          }))
          compareData.value = data.data.categories
        } else if (data.products) {
          processedProducts = data.products.map(product => ({
            ...product,
            main_image: getProductImageUrl(product.main_image, '/assets/images/no-image.jpg'),
            // Нормализуем snake_case к camelCase
            attributeGroups: product.attribute_groups || product.attributeGroups || []
          }))
        }

        // Если у товаров нет attributeGroups, запрашиваем их отдельно
        const productsNeedingDetails = processedProducts.filter(product =>
          !product.attributeGroups || product.attributeGroups.length === 0
        )

        if (productsNeedingDetails.length > 0) {
          await fetchProductDetails(productsNeedingDetails)
        }

        compareProducts.value = processedProducts

        // Сохраняем в кэш
        if (processedProducts.length > 0) {
          setCachedProducts(compareItems.value, processedProducts)
        }
      } else {
        error.value = data.message || 'Ошибка загрузки товаров'
      }
    } catch (err) {
      error.value = 'Ошибка сети при загрузке товаров'
      console.error('Ошибка загрузки товаров compare:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Добавление товара в сравнение
  const addToCompare = async (productId: number): Promise<boolean> => {
    if (!isInitialized.value) {
      await initCompare()
    }

    const authStore = useAuthStore()


    if (isInCompare(productId)) {
      return true
    }

    // Ограничение на количество товаров для сравнения
    if (compareItems.value.length >= MAX_COMPARE_ITEMS) {
      error.value = `Можно сравнивать максимум ${MAX_COMPARE_ITEMS} товаров`
      return false
    }

    isLoading.value = true
    error.value = null

    try {
      if (authStore.isAuthenticated) {
        const response = await window.axios.post('/api/compare/add',
          { product_id: productId },
          {
            headers: {
              'Authorization': `Bearer ${authStore.token}`,
            },
          }
        )

        const data = response.data

        if (data.success) {
          compareItems.value.push(productId)
          await loadUserCompare()
          notifyStateChange()
          return true
        } else {
          error.value = data.message || 'Ошибка добавления в сравнение'
          return false
        }
      } else {
        compareItems.value.push(productId)
        saveGuestCompare(compareItems.value)
        await loadCompareProducts()
        notifyStateChange()
        return true
      }
    } catch (err) {
      error.value = 'Ошибка сети при добавлении в сравнение'
      console.error('Ошибка добавления в compare:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Удаление товара из сравнения
  const removeFromCompare = async (productId: number): Promise<boolean> => {
    if (!compareItems.value.includes(productId)) {
      return true
    }

    isLoading.value = true
    error.value = null

    try {
      const authStore = useAuthStore()

      if (authStore.isAuthenticated) {
        const response = await window.axios.delete('/api/compare/remove', {
          data: { product_id: productId },
          headers: {
            'Authorization': `Bearer ${authStore.token}`,
          },
        })

        const data = response.data

        if (data.success) {
          compareItems.value = compareItems.value.filter(id => id !== productId)
          compareProducts.value = compareProducts.value.filter(p => p.id !== productId)
          updateCompareData()
          notifyStateChange()
          return true
        } else {
          error.value = data.message || 'Ошибка удаления из сравнения'
          return false
        }
      } else {
        compareItems.value = compareItems.value.filter(id => id !== productId)
        compareProducts.value = compareProducts.value.filter(p => p.id !== productId)
        updateCompareData()
        saveGuestCompare(compareItems.value)
        notifyStateChange()
        return true
      }
    } catch (err) {
      error.value = 'Ошибка сети при удалении из сравнения'
      console.error('Ошибка удаления из compare:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Переключение товара в сравнении
  const toggleCompare = async (productId: number): Promise<boolean> => {
    if (isInCompare(productId)) {
      return await removeFromCompare(productId)
    } else {
      return await addToCompare(productId)
    }
  }

  // Получение детальной информации о товарах включая attributeGroups
  const fetchProductDetails = async (products: CompareProduct[]): Promise<void> => {
    try {
      const promises = products.map(async (product) => {
        try {
          const response = await window.axios.get(`/api/products/${product.id}`)
          if (response.data && response.data.attribute_groups) {
            // Обновляем товар с полученными данными
            product.attributeGroups = response.data.attribute_groups
          }
        } catch (error) {
          console.error(`Failed to fetch details for product ${product.id}:`, error)
        }
      })

      await Promise.all(promises)
    } catch (error) {
      console.error('Error fetching product details:', error)
    }
  }

  // Очистка сравнения
  const clearCompare = async (): Promise<boolean> => {
    isLoading.value = true
    error.value = null

    try {
      const authStore = useAuthStore()

      if (authStore.isAuthenticated) {
        const itemsToRemove = [...compareItems.value]

        for (const productId of itemsToRemove) {
          const success = await removeFromCompare(productId)
          if (!success) {
            console.error('Failed to remove product:', productId)
          }
        }

        compareItems.value = []
        compareProducts.value = []
        compareData.value = []
      } else {
        compareItems.value = []
        compareProducts.value = []
        compareData.value = []
        saveGuestCompare([])
      }

      notifyStateChange()
      return true
    } catch (err) {
      error.value = 'Ошибка при очистке сравнения'
      console.error('Ошибка очистки compare:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Объединение гостевого сравнения с пользовательским при авторизации
  const mergeGuestCompare = async (): Promise<void> => {
    const authStore = useAuthStore()
    if (!authStore.isAuthenticated) return

    const guestItems = loadGuestCompare()
    if (guestItems.length === 0) return

    isLoading.value = true
    error.value = null

    try {
      const response = await window.axios.post('/api/compare/merge',
        {
          product_ids: guestItems,
          session_id: getSessionId()
        },
        {
          headers: {
            'Authorization': `Bearer ${authStore.token}`,
          },
        }
      )

      const data = response.data

      if (data.success) {
        localStorage.removeItem(COMPARE_STORAGE_KEY)
        await loadUserCompare()
        notifyStateChange()
      } else {
        error.value = data.message || 'Ошибка объединения сравнения'
      }
    } catch (err) {
      error.value = 'Ошибка сети при объединении сравнения'
      console.error('Ошибка merge compare:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Проверка, находится ли товар в сравнении
  const isInCompare = (productId: number): boolean => {
    return compareItems.value.includes(productId)
  }

  // Обновление данных сравнения после удаления товара
  const updateCompareData = (): void => {
    const remainingProductIds = compareProducts.value.map(p => p.id)
    compareData.value = compareData.value.map(category => ({
      ...category,
      attributes: (category.attributes || []).map(attribute => ({
        ...attribute,
        values: attribute.values.filter(value => remainingProductIds.includes(value.product_id))
      })).filter(attribute => attribute.values.length > 0)
    })).filter(category => category.attributes && category.attributes.length > 0)
  }

  // Фильтрация атрибутов (только различающиеся)
  const filteredCompareData = computed(() => {
    if (!showOnlyDifferent.value) {
      return compareData.value
    }

    return compareData.value.map(category => ({
      ...category,
      attributes: (category.attributes || []).filter(attr => {
        const uniqueValues = new Set(attr.values.map(v => v.value))
        return uniqueValues.size > 1
      })
    })).filter(category => category.attributes && category.attributes.length > 0)
  })

  // Уведомление об изменении состояния для других компонентов
  const notifyStateChange = () => {
    if (typeof window !== 'undefined') {
      window.dispatchEvent(new CustomEvent('compare:state-updated', {
        detail: {
          compareItems: compareItems.value,
          compareProducts: compareProducts.value,
          compareData: compareData.value,
          count: compareCount.value
        }
      }))
    }
  }

  // Слушатель изменений localStorage для синхронизации между вкладками
  const handleStorageChange = (event: StorageEvent) => {
    if (event.key === STORAGE_EVENT_KEY && event.newValue) {
      try {
        const data = JSON.parse(event.newValue)
        if (data.action === 'update' && Array.isArray(data.items)) {
          compareItems.value = data.items
          loadCompareProducts()
        }
      } catch (error) {
        console.error('Ошибка обработки события storage:', error)
      }
    }
  }

  // Инициализация слушателя storage событий
  if (typeof window !== 'undefined') {
    window.addEventListener('storage', handleStorageChange)
  }

  return {
    // State
    compareItems: computed(() => compareItems.value),
    compareProducts: computed(() => compareProducts.value),
    compareData: computed(() => compareData.value),
    filteredCompareData,
    compareCount,
    hasItems,
    canCompare,
    isLoading: computed(() => isLoading.value),
    error: computed(() => error.value),
    showOnlyDifferent: computed(() => showOnlyDifferent.value),
    isInitialized: computed(() => isInitialized.value),

    // Actions
    initCompare,
    addToCompare,
    removeFromCompare,
    toggleCompare,
    clearCompare,
    isInCompare,
    mergeGuestCompare,
    loadCompareProducts,
    setShowOnlyDifferent: (value: boolean) => { showOnlyDifferent.value = value }
  }
})