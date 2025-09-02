<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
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
  wishlistCount,
  initWishlist
} = useWishlist()

// Слушатель для обновления состояния избранного
const handleWishlistStateUpdate = async (event: CustomEvent) => {
  // Принудительно обновляем состояние кнопки
  // Это нужно для синхронизации с глобальным состоянием wishlist
  console.log('BtnClearWishlist: received wishlist:state-updated event', event.detail)
  
  // Принудительно переинициализируем wishlist для получения актуального состояния
  await initWishlist(true) // force = true
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('wishlist:state-updated', handleWishlistStateUpdate as EventListener)
}

// Инициализируем wishlist при монтировании
onMounted(async () => {
  console.log('BtnClearWishlist: mounting, initializing wishlist')
  await initWishlist()
  console.log('BtnClearWishlist: after init - hasItems:', hasItems.value, 'count:', wishlistCount.value)
})

const handleClear = async () => {
  if (!hasItems.value || isLoading.value) {
    return
  }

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

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistStateUpdate as EventListener)
  }
})
</script>

<template>
  <button 
    class="btn-clear-wishlist"
    type="button"
    @click="handleClear"
    :disabled="isLoading || !hasItems"
    :aria-label="ariaLabel"
  >
    <div v-if="isLoading" class="loading-text">
      <div class="loading-spinner-small"></div>
      Очищаем...
    </div>
    <div v-else class="btn-content">
      <img src="/assets/icons/trash-wishlist.svg" alt="Очистить избранное" class="btn-clear-wishlist-icon">
      Очистить избранное
    </div>
  </button>
</template>

<style scoped>
.btn-clear-wishlist {
  background: transparent;
  border: none;
  color: #595959;
  font-family: 'Inter', sans-serif;
  font-weight: 500;
  font-size: 12px;
  line-height: 1;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 0;
  transition: opacity 0.2s ease;
}

.btn-clear-wishlist:hover {
  opacity: 0.7;
}

.btn-clear-wishlist:disabled {
  cursor: not-allowed;
  opacity: 0.4;
}

.btn-content {
  display: flex;
  align-items: center;
  gap: 4px;
}

.btn-clear-wishlist-icon {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.loading-text {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #595959;
}

.loading-spinner-small {
  width: 16px;
  height: 16px;
  border: 2px solid transparent;
  border-top: 2px solid #595959;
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
