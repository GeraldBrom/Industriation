<template>
  <button 
    class="btn-wishlist-card" 
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <img src="/assets/icons/favorite.svg" alt="wishlist">
  </button>
</template>

<script setup lang="ts">
interface Props {
  productId?: number | string
  ariaLabel?: string
}

interface Emits {
  (e: 'click', productId?: number | string): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Добавить в избранное'
})

const emit = defineEmits<Emits>()

const handleClick = (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  emit('click', props.productId)
}
</script>

<style scoped>
.btn-wishlist-card {
  width: 30px;
  height: 30px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s ease;
}

.btn-wishlist-card:hover {
  transform: scale(1.1);
}

.btn-wishlist-card img {
  width: 30px;
  height: 30px;
}
</style>
