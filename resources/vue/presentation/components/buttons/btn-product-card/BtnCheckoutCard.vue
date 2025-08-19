<template>
  <button 
    class="btn-checkout-card" 
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <span>Купить</span>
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
  ariaLabel: 'Добавить в корзину'
})

const emit = defineEmits<Emits>()

const handleClick = (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  emit('click', props.productId)
}
</script>

<style scoped>
.btn-checkout-card {
  width: 100%;
  background: #007bff;
  color: white;
  border: none;
  padding: 10px 10px;
  border-radius: 6px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-checkout-card:hover {
  background: #0056b3;
  transform: translateY(-1px);
}

.btn-checkout-card:active {
  transform: translateY(0);
}

.btn-checkout-card span {
  display: inline-block;
}
</style>
