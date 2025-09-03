<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'

// Отладочный лог
onMounted(() => {
  console.log('DeliveryCard компонент смонтирован')
})

interface DeliveryStep {
  title: string
  description: string
}

interface DeliveryTab {
  type: string
  label: string
}

// Типы доставки
const deliveryTabs: DeliveryTab[] = [
  { type: 'address', label: 'До адреса' },
  { type: 'terminal', label: 'До терминала' },
  { type: 'warehouse', label: 'Со склада' }
]

// Активный таб
const activeTab = ref<string>('address')

// Данные для разных типов доставки
const deliveryData = {
  address: [
    { title: 'Оформление заказа', description: 'Выберите город и адрес доставки в корзине' },
    { title: 'Подтверждение', description: 'Менеджер перезвонит для уточнения деталей' },
    { title: 'Отправка', description: 'Передача груза в ТК, отправка трек-номера' },
    { title: 'В пути', description: 'Отслеживание по трек-номеру (Деловые Линии, СДЭК, Почта России)' },
    { title: 'Доставлено', description: 'Курьер привезёт до офиса, склада или производства' }
  ],
  terminal: [
    { title: 'Оформление заказа', description: 'Выберите город и адрес доставки в корзине' },
    { title: 'Подтверждение', description: 'Менеджер перезвонит для уточнения деталей' },
    { title: 'Отправка', description: 'Передача груза в ТК, отправка трек-номера' },
    { title: 'В пути', description: 'Отслеживание по трек-номеру (Деловые Линии, СДЭК, Почта России)' },
    { title: 'Прибыл на терминал', description: 'Подготовьте документы и заберите с терминала' }
  ],
  warehouse: [
    { title: 'Оформление заказа', description: 'Выберите самовывоз при оформлении' },
    { title: 'Подготовка', description: 'Товар готов к выдаче на складе' },
    { title: 'Получение', description: 'Ростов‑на-Дону, ул. Менжинского, 2М.\n\nРежим работы: Пн–Пт, 9:00–18:00\nОплата: наличными, картой или предоплата.' }
  ]
}

// Вычисляемые свойства
const currentSteps = computed(() => {
  return deliveryData[activeTab.value as keyof typeof deliveryData] || deliveryData.address
})

// Методы
const setActiveTab = (tabType: string) => {
  activeTab.value = tabType
}

const getStepClass = (index: number) => {
  // Для 3 шагов: первый активный, средний обычный, последний завершенный
  // Для 5 шагов: первый активный, средние обычные, последний завершенный
  if (index === 0) return 'delivery-step--active'
  if (index === currentSteps.value.length - 1) return 'delivery-step--completed'
  return ''
}

const getStepIcon = (index: number) => {
  // Для 3 шагов: синяя → серая → зеленая
  // Для 5 шагов: синяя → серые → зеленая
  if (index === 0) return '/assets/icons/cart/cart-product-delivery-blue.svg'
  if (index === currentSteps.value.length - 1) return '/assets/icons/cart/cart-product-delivery-green.svg'
  return '/assets/icons/cart/cart-product-page-delivery.svg'
}

const getStepIconClass = (index: number) => {
  if (index === 0) return 'delivery-step__icon--active'
  if (index === currentSteps.value.length - 1) return 'delivery-step__icon--completed'
  return ''
}


</script>

<template>
  <div class="delivery-card">
    <div class="delivery-card__image">
      <img src="/assets/images/productPage/product-page.png" alt="Доставка" class="delivery-card__img">
    </div>
    <div class="delivery-card__content">
      <div class="delivery-card__header">
        <h3 class="delivery-card__title">Варианты доставки</h3>
        <div class="delivery-card__tabs">
          <button 
            v-for="tab in deliveryTabs" 
            :key="tab.type"
            :class="['delivery-card__tab', { 'delivery-card__tab--active': activeTab === tab.type }]"
            @click="setActiveTab(tab.type)"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>
      
             <div class="delivery-steps">
         <div 
           v-for="(step, index) in currentSteps" 
           :key="index"
           :class="['delivery-step', getStepClass(index), { 'delivery-step--warehouse': activeTab === 'warehouse' }]"
         >
          <img 
            :src="getStepIcon(index)" 
            :alt="step.title" 
            :class="['delivery-step__icon', getStepIconClass(index)]"
          >
          <div class="delivery-step__content">
            <h4 class="delivery-step__title">{{ step.title }}</h4>
            <p class="delivery-step__description" v-html="step.description.replace(/\n/g, '<br>')"></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.delivery-card {
  max-width: 400px;
  min-width: 400px;
  background: #f6f6f6;
  border-radius: 16px;
  overflow: hidden;
}

.delivery-card__image {
  height: 200px;
  overflow: hidden;
}

.delivery-card__img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.delivery-card__content {
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 32px;
}

.delivery-card__header {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.delivery-card__title {
  color: #000;
  font-size: 18px;
  font-family: 'Roboto', sans-serif;
  font-weight: 500;
  margin: 0;
}

.delivery-card__tabs {
  background: white;
  border-radius: 32px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0;
}

.delivery-card__tab {
  padding: 16px;
  border-radius: 16px;
  border: none;
  background: transparent;
  color: #595959;
  font-size: 12px;
  font-family: 'Inter', sans-serif;
  font-weight: 400;
  cursor: pointer;
  transition: all 0.3s ease;
  flex: 1;
  text-align: center;
}

.delivery-card__tab--active {
  background: #E0F3FF;
  color: #009AFE;
}

.delivery-steps {
  display: flex;
  flex-direction: column;
  width: 100%;
  max-width: 400px;
}

.delivery-step {
  position: relative;
  display: flex;
  gap: 16px;
  align-items: flex-start;
}

.delivery-step--warehouse {
  padding-bottom: 21px;
}

.delivery-step--warehouse:last-child {
  padding-bottom: 0;
}

.delivery-step__icon {
  width: 44px;
  height: 44px;
  flex-shrink: 0;
  object-fit: contain;
}

.delivery-step__content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.delivery-step__title {
  color: #000;
  font-size: 16px;
  font-weight: 500;
  font-family: 'Inter', sans-serif;
  margin: 0;
  transition: all 0.3s ease;
}

.delivery-step__description {
  color: #71717a;
  font-size: 14px;
  font-weight: 500;
  font-family: 'Inter', sans-serif;
  margin: 0;
  line-height: 1.4;
  transition: all 0.3s ease;
}



.delivery-step:not(:last-child)::after {
  content: '';
  position: absolute;
  left: 20px;
  top: 53px;
  width: 1px;
  height: 12px;
  background: #a1a1aa;
  z-index: 1;
}
</style>

