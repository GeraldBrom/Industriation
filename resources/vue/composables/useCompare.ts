import { ref, computed, watch } from 'vue'
import { useAuthStore } from '../stores/authStore'
import type { Product } from '../types/product'

interface CompareProduct extends Product {
  // Дополнительные поля для товаров в сравнении
  attributes?: ProductAttribute[]
}

interface ProductAttribute {
  id: number
  name: string
  value: string
  group_name: string
  group_id: number
}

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

export function useCompare() {
  const authStore = useAuthStore()
  const compareItems = ref<number[]>([])
  const compareProducts = ref<CompareProduct[]>([])
  const compareData = ref<CompareCategory[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  const isInitialized = ref(false)
  const showOnlyDifferent = ref(false)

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
      console.log('useCompare: loadGuestCompare вызвана')
      const stored = localStorage.getItem(COMPARE_STORAGE_KEY)
      console.log('useCompare: загрузка из localStorage, ключ:', COMPARE_STORAGE_KEY, 'значение:', stored)
      const result = stored ? JSON.parse(stored) : []
      console.log('useCompare: распарсенные данные:', result)
      return result
    } catch (error) {
      console.error('useCompare: ошибка парсинга localStorage:', error)
      return []
    }
  }

  // Сохранение сравнения в localStorage для гостей
  const saveGuestCompare = (items: number[]): void => {
    try {
      console.log('useCompare: сохранение в localStorage:', items)
      localStorage.setItem(COMPARE_STORAGE_KEY, JSON.stringify(items))
      // Проверяем, что данные действительно сохранились
      const saved = localStorage.getItem(COMPARE_STORAGE_KEY)
      console.log('useCompare: сохранено в localStorage:', saved)
    } catch (error) {
      console.error('Ошибка сохранения в localStorage:', error)
    }
  }

  // Инициализация сравнения
  const initCompare = async (force = false): Promise<void> => {
    console.log('useCompare: инициализация, force:', force, 'isInitialized:', isInitialized.value)
    
    if (isInitialized.value && !force) return

    try {
      isLoading.value = true
      error.value = null

      if (authStore.isAuthenticated) {
        console.log('useCompare: загрузка для авторизованного пользователя')
        // Для авторизованных пользователей загружаем с сервера
        const response = await fetch('/api/compare', {
          headers: {
            'Authorization': `Bearer ${authStore.token}`,
            'Accept': 'application/json',
          }
        })

        if (response.ok) {
          const data: CompareResponse = await response.json()
          if (data.success && data.data) {
            compareItems.value = data.data.products.map(p => p.id)
            compareProducts.value = data.data.products
            console.log('useCompare: загружены товары с сервера:', compareItems.value)
          }
        }
      } else {
        console.log('useCompare: загрузка для гостя из localStorage')
        console.log('useCompare: текущий массив перед загрузкой:', compareItems.value)
        // Для гостей загружаем из localStorage
        const loadedItems = loadGuestCompare()
        console.log('useCompare: загружено из localStorage:', loadedItems)
        
        // Объединяем существующие элементы с загруженными (на случай если что-то уже было добавлено)
        const existingItems = [...compareItems.value]
        const mergedItems = [...new Set([...existingItems, ...loadedItems])]
        
        compareItems.value = mergedItems
        console.log('useCompare: объединенный массив:', compareItems.value)
      }

      isInitialized.value = true
    } catch (err) {
      console.error('Ошибка инициализации сравнения:', err)
      error.value = 'Ошибка загрузки сравнения'
    } finally {
      isLoading.value = false
    }
  }

  // Добавление товара в сравнение
  const addToCompare = async (productId: number): Promise<boolean> => {
    try {
      console.log('useCompare: добавление товара', productId, 'текущий список:', compareItems.value)
      
      // Убеждаемся что compare инициализирован
      if (!isInitialized.value) {
        await initCompare()
      }

      // Для гостей: всегда перезагружаем из localStorage перед добавлением
      if (!authStore.isAuthenticated) {
        const currentStoredItems = loadGuestCompare()
        console.log('useCompare: перезагрузка из localStorage перед добавлением:', currentStoredItems)
        // Объединяем текущие элементы с загруженными
        const existingItems = [...compareItems.value]
        const mergedItems = [...new Set([...existingItems, ...currentStoredItems])]
        compareItems.value = mergedItems
        console.log('useCompare: объединенный массив после перезагрузки:', compareItems.value)
      }
      
      if (compareItems.value.includes(productId)) {
        console.log('useCompare: товар уже в сравнении')
        return true
      }

      // Ограничение на количество товаров для сравнения (максимум 10)
      if (compareItems.value.length >= 10) {
        error.value = 'Можно сравнивать максимум 10 товаров'
        return false
      }

      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей отправляем на сервер
        const response = await fetch('/api/compare/add', {
          method: 'POST',
          headers: {
            'Authorization': `Bearer ${authStore.token}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: JSON.stringify({ product_id: productId })
        })

        if (response.ok) {
          const data: CompareResponse = await response.json()
          if (data.success) {
            compareItems.value.push(productId)
            
            // Генерируем событие для обновления кнопок
            if (typeof window !== 'undefined') {
              window.dispatchEvent(new CustomEvent('compare:toggle', {
                detail: { productId, isActive: true }
              }))
            }
            
            return true
          }
        }
      } else {
        // Для гостей сохраняем в localStorage
        console.log('useCompare: добавление для гостя, текущий массив:', compareItems.value)
        compareItems.value = [...compareItems.value, productId]
        console.log('useCompare: массив после добавления:', compareItems.value)
        saveGuestCompare(compareItems.value)
        console.log('useCompare: товар добавлен для гостя, финальный список:', compareItems.value)
        
        // Генерируем событие для обновления кнопок
        if (typeof window !== 'undefined') {
          window.dispatchEvent(new CustomEvent('compare:toggle', {
            detail: { productId, isActive: true }
          }))
        }
        
        return true
      }
    } catch (err) {
      console.error('Ошибка добавления в сравнение:', err)
      error.value = 'Ошибка добавления товара'
    }
    
    return false
  }

  // Удаление товара из сравнения
  const removeFromCompare = async (productId: number): Promise<boolean> => {
    try {
      // Для гостей: перезагружаем из localStorage перед удалением
      if (!authStore.isAuthenticated) {
        const currentStoredItems = loadGuestCompare()
        console.log('useCompare: перезагрузка из localStorage перед удалением:', currentStoredItems)
        // Объединяем текущие элементы с загруженными
        const existingItems = [...compareItems.value]
        const mergedItems = [...new Set([...existingItems, ...currentStoredItems])]
        compareItems.value = mergedItems
        console.log('useCompare: объединенный массив после перезагрузки для удаления:', compareItems.value)
      }
      
      if (!compareItems.value.includes(productId)) {
        return true
      }

      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей отправляем на сервер
        const response = await fetch('/api/compare/remove', {
          method: 'DELETE',
          headers: {
            'Authorization': `Bearer ${authStore.token}`,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
          },
          body: JSON.stringify({ product_id: productId })
        })

        if (response.ok) {
          const data: CompareResponse = await response.json()
          if (data.success) {
            compareItems.value = compareItems.value.filter(id => id !== productId)
            compareProducts.value = compareProducts.value.filter(p => p.id !== productId)
            
            // Генерируем событие для обновления кнопок
            if (typeof window !== 'undefined') {
              window.dispatchEvent(new CustomEvent('compare:toggle', {
                detail: { productId, isActive: false }
              }))
            }
            
            return true
          }
        }
      } else {
        // Для гостей удаляем из localStorage
        compareItems.value = compareItems.value.filter(id => id !== productId)
        saveGuestCompare(compareItems.value)
        compareProducts.value = compareProducts.value.filter(p => p.id !== productId)
        
        // Генерируем событие для обновления кнопок
        if (typeof window !== 'undefined') {
          window.dispatchEvent(new CustomEvent('compare:toggle', {
            detail: { productId, isActive: false }
          }))
        }
        
        return true
      }
    } catch (err) {
      console.error('Ошибка удаления из сравнения:', err)
      error.value = 'Ошибка удаления товара'
    }
    
    return false
  }

  // Переключение товара в сравнении
  const toggleCompare = async (productId: number): Promise<boolean> => {
    if (compareItems.value.includes(productId)) {
      return await removeFromCompare(productId)
    } else {
      return await addToCompare(productId)
    }
  }

  // Очистка сравнения
  const clearCompare = async (): Promise<boolean> => {
    try {
      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей очищаем на сервере
        const promises = compareItems.value.map(productId => 
          removeFromCompare(productId)
        )
        await Promise.all(promises)
      } else {
        // Для гостей очищаем localStorage
        compareItems.value = []
        compareProducts.value = []
        saveGuestCompare([])
      }
      
      // Генерируем событие для обновления UI
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('compare:cleared'))
      }
      
      return true
    } catch (err) {
      console.error('Ошибка очистки сравнения:', err)
      error.value = 'Ошибка очистки сравнения'
      return false
    }
  }

  // Загрузка товаров для сравнения
  const loadCompareProducts = async (): Promise<void> => {
    if (compareItems.value.length === 0) {
      compareProducts.value = []
      return
    }

    try {
      isLoading.value = true
      error.value = null
      console.log('useCompare: загрузка товаров по ID:', compareItems.value)

      // Используем публичный API для получения товаров по ID
      const response = await fetch('/api/compare/products', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ product_ids: compareItems.value })
      })

      if (response.ok) {
        const data = await response.json()
        console.log('useCompare: ответ API:', data)
        
        if (data.success && data.products) {
          compareProducts.value = data.products
          console.log('useCompare: загружены товары:', compareProducts.value)
          
          // Преобразуем атрибуты продуктов в данные для сравнения
          if (compareProducts.value.length >= 2) {
            buildCompareDataFromProducts()
          }
        } else {
          console.error('useCompare: неожиданная структура ответа:', data)
          error.value = data.message || 'Ошибка загрузки товаров'
        }
      } else {
        console.error('useCompare: ошибка HTTP:', response.status, response.statusText)
        error.value = 'Ошибка загрузки товаров'
      }
    } catch (err) {
      console.error('Ошибка загрузки товаров для сравнения:', err)
      error.value = 'Ошибка загрузки товаров'
    } finally {
      isLoading.value = false
    }
  }

  // Загрузка данных для сравнения характеристик
  const loadCompareData = async (): Promise<void> => {
    try {
      // Используем публичный API для получения данных сравнения
      const response = await fetch('/api/compare/products', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ product_ids: compareItems.value })
      })

      if (response.ok) {
        const data = await response.json()
        if (data.success && data.data) {
          compareData.value = data.data.categories || []
          console.log('useCompare: загружены данные сравнения:', compareData.value)
        }
      }
    } catch (err) {
      console.error('Ошибка загрузки данных сравнения:', err)
    }
  }

  // Слияние гостевого сравнения с пользовательским при авторизации
  const mergeGuestCompare = async (): Promise<void> => {
    if (!authStore.isAuthenticated) return

    const guestItems = loadGuestCompare()
    if (guestItems.length === 0) return

    try {
      // Отправляем запрос на слияние
      const response = await fetch('/api/compare/merge', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ 
          product_ids: guestItems,
          session_id: getSessionId()
        })
      })

      if (response.ok) {
        // Очищаем localStorage после успешного слияния
        localStorage.removeItem(COMPARE_STORAGE_KEY)
        // Перезагружаем сравнение
        await initCompare(true)
      }
    } catch (err) {
      console.error('Ошибка слияния сравнения:', err)
    }
  }

  // Проверка, находится ли товар в сравнении
  const isInCompare = (productId: number): boolean => {
    return compareItems.value.includes(productId)
  }

  // Фильтрация атрибутов (только различающиеся)
  const filteredCompareData = computed(() => {
    if (!showOnlyDifferent.value) {
      return compareData.value
    }

    return compareData.value.map(category => ({
      ...category,
      attributes: category.attributes.filter(attr => {
        // Показываем только атрибуты с разными значениями
        const uniqueValues = new Set(attr.values.map(v => v.value))
        return uniqueValues.size > 1
      })
    })).filter(category => category.attributes.length > 0)
  })

  // Computed свойства
  const compareCount = computed(() => compareItems.value.length)
  const hasItems = computed(() => compareCount.value > 0)
  const canCompare = computed(() => compareCount.value >= 2)

  // Отслеживание изменений авторизации для автоматического merge
  watch(() => authStore.isAuthenticated, async (isAuth, wasAuth) => {
    if (isAuth && !wasAuth) {
      // Пользователь авторизовался
      await mergeGuestCompare()
    } else if (!isAuth && wasAuth) {
      // Пользователь вышел из системы
      await initCompare()
    }
  })

  // Функция для преобразования атрибутов продуктов в данные для сравнения
  const buildCompareDataFromProducts = (): void => {
    console.log('useCompare: строим данные сравнения из атрибутов продуктов')
    
    const categories: CompareCategory[] = []
    const attributeGroups = new Map<number, CompareCategory>()
    
    // Проходим по всем продуктам и собираем атрибуты
    compareProducts.value.forEach(product => {
      const productAttributes = (product as any).attributes || []
      
      productAttributes.forEach((group: any) => {
        const groupId = group.id
        const groupName = group.name
        
        // Создаем группу, если её еще нет
        if (!attributeGroups.has(groupId)) {
          attributeGroups.set(groupId, {
            id: groupId,
            name: groupName,
            attributes: []
          })
        }
        
        const category = attributeGroups.get(groupId)!
        
        // Добавляем атрибуты из этой группы
        group.attributes.forEach((attr: any) => {
          // Ищем, есть ли уже такой атрибут в категории
          let existingAttribute = category.attributes.find(a => a.id === attr.id)
          
          if (!existingAttribute) {
            // Создаем новый атрибут
            existingAttribute = {
              id: attr.id,
              name: attr.name,
              values: [],
              is_different: false
            }
            category.attributes.push(existingAttribute)
          }
          
          // Добавляем значение для этого продукта
          existingAttribute.values.push({
            product_id: attr.product_id,
            value: attr.value
          })
        })
      })
    })
    
    // Преобразуем Map в массив и определяем различающиеся атрибуты
    attributeGroups.forEach(category => {
      category.attributes.forEach(attribute => {
        // Проверяем, различаются ли значения атрибута между продуктами
        const uniqueValues = new Set(attribute.values.map(v => v.value))
        attribute.is_different = uniqueValues.size > 1
      })
      
      categories.push(category)
    })
    
    compareData.value = categories
    console.log('useCompare: данные сравнения построены:', compareData.value)
  }

  // Автоматически инициализируем при создании composable
  console.log('useCompare: запускаем автоматическую инициализацию')
  initCompare().catch(error => {
    console.error('useCompare: ошибка автоматической инициализации:', error)
  })

  return {
    // Состояние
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

    // Методы
    initCompare: (force?: boolean) => initCompare(force),
    addToCompare,
    removeFromCompare,
    toggleCompare,
    clearCompare,
    isInCompare,
    mergeGuestCompare,
    loadCompareProducts,
    loadCompareData,
    setShowOnlyDifferent: (value: boolean) => { showOnlyDifferent.value = value }
  }
}
