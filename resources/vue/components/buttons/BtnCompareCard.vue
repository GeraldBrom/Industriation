<template>
  <button 
    class="btn-compare-card" 
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <img src="/assets/icons/compare.svg" alt="compare">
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
  ariaLabel: 'Сравнить товар'
})

const emit = defineEmits<Emits>()

const handleClick = (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  emit('click', props.productId)
}
</script>

<style scoped>
.btn-compare-card {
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

.btn-compare-card:hover {
  transform: scale(1.1);
}

.btn-compare-card img {
  width: 30px;
  height: 30px;
}
</style>
