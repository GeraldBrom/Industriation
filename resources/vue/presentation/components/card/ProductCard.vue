<script setup lang="ts">
import { computed } from 'vue'
import { getProductImageUrl } from '../../../utils/images'

interface Product {
  id: number
  name: string
  price: number
  sku: string
  quantity: number
  main_image?: string
  slug?: string
}

interface Props {
  product: Product
  showWishlistButton?: boolean
  showCompareButton?: boolean
  showCartButton?: boolean
  compareActive?: boolean
  wishlistActive?: boolean
  linkPath?: string
}

const props = withDefaults(defineProps<Props>(), {
  showWishlistButton: true,
  showCompareButton: true,
  showCartButton: true,
  compareActive: false,
  wishlistActive: false,
  linkPath: undefined
})

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(price)
}

// Функция для получения правильного URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

// Вычисляемый путь к товару
const productLink = computed(() => {
  if (props.linkPath) {
    return props.linkPath
  }
  // Используем только slug без префикса /product/
  return `/${props.product.slug || props.product.sku || props.product.id}`
})
</script>

<template>
  <article 
    class="product-card" 
    itemscope 
    itemtype="https://schema.org/Product"
    :aria-label="`Товар ${product.name} за ${formatPrice(product.price)} ₽`"
    :data-testid="`product-card-${product.id}`"
  >
    <a 
      :href="productLink" 
      class="product-card__link" 
      :aria-label="`Перейти к товару ${product.name} цена ${formatPrice(product.price)} ₽`"
      itemprop="url"
    >
      <figure class="product-card__image" :data-product-gallery="product.id">
        <!-- Основное изображение -->
        <img 
          :src="getImageUrl(product.main_image)" 
          :alt="product.name" 
          class="product-card__img" 
          itemprop="image" 
          loading="lazy"
          decoding="async"
          width="300"
          height="300"
          fetchpriority="auto"
          data-current-image="0"
        >
        
        <!-- Кнопки действий в правом верхнем углу -->
        <div class="product-action__top">
          <div 
            v-if="showWishlistButton"
            data-vue-component="BtnWishlistCard" 
            :data-product-id="product.id"
            :data-aria-label="`Добавить в избранное ${product.name}`"
            :data-initial-active="wishlistActive ? 'true' : undefined"
          ></div>
          <div 
            v-if="showCompareButton"
            data-vue-component="BtnCompareCard" 
            :data-product-id="product.id"
            :data-aria-label="`Добавить в сравнение ${product.name}`"
            :data-initial-active="compareActive ? 'true' : undefined"
          ></div>
        </div>
        
        <!-- Кнопка добавления в корзину снизу справа -->
        <div v-if="showCartButton" class="product-action__cart">
          <div
            data-add-to-cart-card
            :data-product-id="product.id"
            :data-aria-label="`Добавить в корзину ${product.name}`"
          ></div>
        </div>
      </figure>
      
      <div class="product-card__content">
        <div v-if="product.price > 0" class="product-price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
          <div class="product-price-container">
            <div class="product-price-group">
              <span class="product-price-prefix">от</span>
              <span class="product-price-value" itemprop="price" :content="product.price.toString()">
                {{ product.price === 0 ? 'Под заказ' : formatPrice(product.price) + ' ₽' }}
              </span>
            </div>
            <div class="product-code" itemprop="sku">{{ product.sku }}</div>
          </div>
          
          <div class="product-status" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
            <link itemprop="availability" :href="product.quantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'">
            <div v-if="product.quantity > 0" class="product-stock">
              <span class="product-stock-text">
                {{ product.quantity }} шт. 
                <span class="product-stock-text__in-stock">в наличии</span>
              </span>
            </div>
            <div v-else class="product-delivery">Под заказ</div>
          </div>
          
          <meta itemprop="priceCurrency" content="RUB">
          <meta itemprop="url" :content="productLink">
          <meta itemprop="priceValidUntil" :content="new Date(Date.now() + 365*24*60*60*1000).toISOString().split('T')[0]">
          <meta itemprop="itemCondition" content="https://schema.org/NewCondition">
          <link itemprop="availability" :href="product.quantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'">
          
          <!-- Скрытые данные продавца -->
          <div itemprop="seller" itemscope itemtype="https://schema.org/Organization" class="visually-hidden">
            <span itemprop="name">Промышленная Автоматизация</span>
            <meta itemprop="url" content="http://127.0.0.1:8000">
          </div>
        </div>
        
        <div v-else class="product-price">
          <!-- Если нет цены, показываем "Под заказ" и SKU -->
          <div class="product-price-container">
            <div class="product-price-group">
              <span class="product-price-value">Под заказ</span>
            </div>
            <div class="product-code" itemprop="sku">{{ product.sku }}</div>
          </div>
          
          <div class="product-status">
            <div v-if="product.quantity > 0" class="product-stock">
              <span class="product-stock-text">
                {{ product.quantity }} шт. 
                <span class="product-stock-text__in-stock">в наличии</span>
              </span>
            </div>
            <div v-else class="product-delivery">Под заказ</div>
          </div>
        </div>
        
        <div class="product-info">
          <h3 class="product-name" itemprop="name">{{ product.name }}</h3>
          
          <!-- Скрытые данные для голосового поиска и SEO -->
          <div class="visually-hidden" aria-hidden="true">
            <span itemprop="description">{{ product.name }} - промышленное оборудование по цене {{ formatPrice(product.price) }} рублей</span>
            <span itemprop="category">Промышленная автоматизация</span>
            <span itemprop="brand" itemscope itemtype="https://schema.org/Brand">
              <span itemprop="name">Промышленная автоматизация</span>
            </span>
            <meta itemprop="productID" :content="product.id.toString()">
            <meta itemprop="mpn" :content="product.sku">
            <meta itemprop="gtin" :content="product.sku">
          </div>
        </div>
      </div>
    </a>
  </article>
</template>
