<template>
  <div class="cart-sync-info">
    <div class="sync-status">
      <span class="mode-indicator" :class="currentMode">
        {{ currentMode === 'http' ? '🌐 Серверная корзина' : '💾 Локальная корзина' }}
      </span>
      
      <button 
        v-if="needsSync()" 
        @click="handleSync"
        class="sync-button"
        :disabled="isLoading"
      >
        {{ isLoading ? 'Синхронизация...' : 'Синхронизировать' }}
      </button>
    </div>

    <div v-if="error" class="error-message">
      {{ error }}
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCartSync } from '../../../composables/useCartSync.ts'
import { useCartStore } from '../../../stores/cartStore.ts'
import { useAuthStore } from '../../../stores/authStore.ts'

const cartSync = useCartSync()
const cartStore = useCartStore()
const authStore = useAuthStore()

const isLoading = ref(false)
const error = ref<string | null>(null)

const currentMode = computed(() => cartSync.getCurrentMode())
const needsSync = () => cartSync.needsSync()

const handleSync = async () => {
  isLoading.value = true
  error.value = null

  try {
    if (authStore.isAuthenticated) {
      await cartSync.syncOnLogin()
    } else {
      await cartSync.syncOnLogout()
    }
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Ошибка синхронизации'
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  // Инициализируем автоматическую синхронизацию
  cartSync.initAutoSync()
})
</script>

<style scoped>
.cart-sync-info {
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  margin: 10px 0;
}

.sync-status {
  display: flex;
  align-items: center;
  gap: 10px;
}

.mode-indicator {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: bold;
}

.mode-indicator.http {
  background-color: #e3f2fd;
  color: #1976d2;
}

.mode-indicator.localStorage {
  background-color: #f3e5f5;
  color: #7b1fa2;
}

.sync-button {
  padding: 4px 12px;
  background-color: #4caf50;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}

.sync-button:disabled {
  background-color: #ccc;
  cursor: not-allowed;
}

.error-message {
  color: #f44336;
  font-size: 12px;
  margin-top: 5px;
}</style>
