<template>
  <button 
    class="btn-clear-wishlist"
    type="button"
    @click="handleClear"
    :disabled="isLoading || !hasItems"
    :aria-label="ariaLabel"
  >
    <span v-if="isLoading" class="loading-text">
      <div class="loading-spinner-small"></div>
      Очищаем...
    </span>
    <span v-else>
      Очистить избранное
    </span>
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useWishlist } from '@composables/useWishlist'

interface Props {
  ariaLabel?: string
}

const props = withDefaults(defineProps<Props>(), {
  ariaLabel: 'Очистить избранное'
})

const {
  clearWishlist,
  hasItems,
  isLoading,
  wishlistCount
} = useWishlist()

const handleClear = async () => {
  if (!hasItems.value || isLoading.value) {
    return
  }

  const confirmed = confirm(`Вы уверены, что хотите удалить все товары из избранного? (${wishlistCount.value} товаров)`)
  
  if (confirmed) {
    const success = await clearWishlist()
    
    if (success) {
      // Генерируем событие очистки избранного
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('wishlist:cleared'))
      }
      
      // Плавно удаляем все товары
      const wishlistItems = document.querySelectorAll('.wishlist-item')
      wishlistItems.forEach((item, index) => {
        setTimeout(() => {
          (item as HTMLElement).style.opacity = '0'
          ;(item as HTMLElement).style.transform = 'translateY(-20px)'
          setTimeout(() => {
            item.remove()
          }, 300)
        }, index * 100) // Задержка для каскадного эффекта
      })
      
      // Показываем пустое состояние через некоторое время
      setTimeout(() => {
        window.location.reload()
      }, wishlistItems.length * 100 + 500)
    }
  }
}
</script>

<style scoped>
.btn-clear-wishlist {
  padding: 8px 16px;
  background-color: #dc3545;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 0.9rem;
  cursor: pointer;
  transition: background-color 0.2s ease;
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 140px;
  justify-content: center;
}

.btn-clear-wishlist:hover:not(:disabled) {
  background-color: #c82333;
}

.btn-clear-wishlist:disabled {
  background-color: #6c757d;
  cursor: not-allowed;
  opacity: 0.6;
}

.loading-text {
  display: flex;
  align-items: center;
  gap: 8px;
}

.loading-spinner-small {
  width: 14px;
  height: 14px;
  border: 2px solid transparent;
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { 
    transform: rotate(0deg); 
  }
  100% { 
    transform: rotate(360deg); 
  }
}
</style>
