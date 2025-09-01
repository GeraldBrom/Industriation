@php
  $id = $id ?? 0;
  $sku = $sku ?? '';
  $name = $name ?? '';
  $price = isset($price) ? (float) $price : 0.0;
  $unit = $unit ?? 'шт.';
  $image = $image ?? '';
  $images = $images ?? [$image]; // Массив изображений, по умолчанию одно изображение
  $stock = isset($stock) ? (int) $stock : 0;
  $showStatus = isset($showStatus) ? (bool) $showStatus : true;
  $delivery_info = $delivery_info ?? '';
  $slug = $slug ?? null;
  $isListItem = isset($isListItem) ? (bool) $isListItem : false;

  $productUrl = route('product.show', ['id' => $id]);
  $formattedPrice = $price > 0 ? number_format($price, 0, ',', ' ') : '0';
  
  // Подготавливаем изображения для галереи
  $galleryImages = [];
  if (is_array($images) && !empty($images)) {
    foreach ($images as $img) {
      if (is_string($img)) {
        $galleryImages[] = $img;
      } elseif (is_array($img) && isset($img['url'])) {
        $galleryImages[] = $img['url'];
      }
    }
  }
  
  // Если нет изображений в массиве, используем основное изображение
  if (empty($galleryImages) && !empty($image)) {
    $galleryImages = [$image];
  }
  
  // Если всё ещё нет изображений, используем заглушку
  if (empty($galleryImages)) {
    $galleryImages = ['/assets/images/no-image.jpg'];
  }
@endphp

<article class="product-card" 

         itemscope 
         itemtype="https://schema.org/Product"
         aria-label="Товар {{ $name }} за {{ $formattedPrice }} ₽"
         data-testid="product-card-{{ $id }}">
  <a href="{{ $productUrl }}" 
     class="product-card__link" 
     aria-label="Перейти к товару {{ $name }} цена {{ $formattedPrice }} ₽"
     itemprop="url">
          <figure class="product-card__image" data-product-gallery="{{ $id }}">
            {{-- Основное изображение --}}
            <img src="{{ $galleryImages[0] }}" 
                  alt="{{ $name }}" 
                  class="product-card__img" 
                  itemprop="image" 
                  loading="lazy"
                  decoding="async"
                  width="300"
                  height="300"
                  fetchpriority="auto"
                  data-current-image="0">
            
            {{-- Зоны наведения для переключения изображений --}}
            @if(count($galleryImages) > 1)
              <div class="product-gallery__hover-zones" data-zones-count="{{ count($galleryImages) }}">
                @foreach($galleryImages as $index => $imgUrl)
                  <div class="product-gallery__zone" 
                       data-image-index="{{ $index }}"
                       data-image-url="{{ $imgUrl }}"></div>
                @endforeach
              </div>
            @endif
            
            {{-- Кнопки действий в правом верхнем углу --}}
            <div class="product-action__top">
              <div data-vue-component="BtnWishlistCard" 
                    data-product-id="{{ $id }}"
                    data-aria-label="Добавить в избранное {{ $name }}">
              </div>
              <div data-vue-component="BtnCompareCard" 
                    data-product-id="{{ $id }}"
                    data-aria-label="Добавить в сравнение {{ $name }}">
              </div>
            </div>
            
            {{-- Кнопка добавления в корзину снизу справа --}}
            <div class="product-action__cart">
              <div data-vue-component="BtnCheckoutCard" 
                    data-product-id="{{ $id }}"
                    data-aria-label="Добавить в корзину {{ $name }}">
              </div>
            </div>
          </figure>
          
          {{-- Индикаторы изображений (точки) --}}
          @if(count($galleryImages) > 1)
          <div class="product-gallery__indicators">
            <div class="product-gallery__dots">
              @foreach($galleryImages as $index => $imgUrl)
                <span class="product-gallery__dot {{ $index === 0 ? 'product-gallery__dot--active' : '' }}" 
                      data-image-index="{{ $index }}"></span>
              @endforeach
            </div>
          </div>
          @endif
          <div class="product-card__content">
          @if($price > 0)
          <div class="product-price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
            <div class="product-price-container">
              <div class="product-price-group">
                <span class="product-price-prefix">от</span>
                <span class="product-price-value" itemprop="price" content="{{ $price }}">{{ $formattedPrice }} ₽</span>
              </div>
              <div class="product-code" itemprop="sku">{{ $sku }}</div>
            </div>
            @if($showStatus)
            <div class="product-status" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
              <link itemprop="availability" href="{{ $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}">
              @if($stock > 0)
                <div class="product-stock">
                  <span class="product-stock-text">{{ $stock }} шт. <span class="product-stock-text__in-stock">в наличии</span></span>
                </div>
              @else
                <div class="product-delivery">{{ $delivery_info ?: 'Под заказ' }}</div>
              @endif
            </div>
            @endif
            <meta itemprop="priceCurrency" content="RUB">
            <meta itemprop="url" content="{{ $productUrl }}">
            <meta itemprop="priceValidUntil" content="{{ date('Y-m-d', strtotime('+1 year')) }}">
            <meta itemprop="itemCondition" content="https://schema.org/NewCondition">
            <link itemprop="availability" href="{{ $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}">
            {{-- Скрытые данные продавца --}}
            <div itemprop="seller" itemscope itemtype="https://schema.org/Organization" class="visually-hidden">
              <span itemprop="name">{{ config('organization.name', 'Промышленная Автоматизация') }}</span>
              <meta itemprop="url" content="{{ config('app.url') }}">
            </div>
          </div>
          @else
          {{-- Если нет цены, показываем "Под заказ" и SKU --}}
          <div class="product-price">
            <div class="product-price-container">
              <div class="product-price-group">
                <span class="product-price-value">Под заказ</span>
              </div>
              <div class="product-code" itemprop="sku">{{ $sku }}</div>
            </div>
            @if($showStatus)
            <div class="product-status">
              @if($stock > 0)
                <div class="product-stock">
                  <span class="product-stock-text">{{ $stock }} шт. <span class="product-stock-text__in-stock">в наличии</span></span>
                </div>
              @else
                <div class="product-delivery">{{ $delivery_info ?: 'Под заказ' }}</div>
              @endif
            </div>
            @endif
          </div>
          @endif
          <div class="product-info">
            <h3 class="product-name" itemprop="name">{{ $name }}</h3>
            
            {{-- Скрытые данные для голосового поиска и SEO --}}
            <div class="visually-hidden" aria-hidden="true">
              <span itemprop="description">{{ $name }} - промышленное оборудование по цене {{ $formattedPrice }} рублей</span>
              <span itemprop="category">Промышленная автоматизация</span>
              <span itemprop="brand" itemscope itemtype="https://schema.org/Brand">
                <span itemprop="name">Промышленная автоматизация</span>
              </span>
              <meta itemprop="productID" content="{{ $id }}">
              <meta itemprop="mpn" content="{{ $sku }}">
              <meta itemprop="gtin" content="{{ $sku }}">
            </div>
          </div>
          </div>    
  </a>
  <script type="application/ld+json">
  {!! json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Product',
      '@id' => $productUrl . '#product',
      'name' => $name,
      'description' => 'Купить ' . $name . ' по выгодной цене. ' . ($stock > 0 ? 'Товар в наличии.' : 'Уточните сроки поставки.'),
      'image' => [$image],
      'sku' => $sku,
      'mpn' => $sku,
      'gtin' => $sku,
      'category' => 'Промышленная автоматизация',
      'offers' => [
          '@type' => 'Offer',
          '@id' => $productUrl . '#offer',
          'priceCurrency' => 'RUB',
          'price' => (string) $price,
          'priceValidUntil' => date('Y-m-d', strtotime('+1 year')),
          'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
          'itemCondition' => 'https://schema.org/NewCondition',
          'url' => $productUrl,
          'seller' => [
              '@type' => 'Organization',
              'name' => config('organization.name', 'Промышленная Автоматизация'),
              'url' => config('app.url')
          ],
          'hasMerchantReturnPolicy' => [
              '@type' => 'MerchantReturnPolicy',
              'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
              'merchantReturnDays' => 14
          ],
          'shippingDetails' => [
              '@type' => 'OfferShippingDetails',
              'shippingRate' => [
                  '@type' => 'MonetaryAmount',
                  'currency' => 'RUB',
                  'value' => '0'
              ]
          ]
      ],
      'brand' => [
          '@type' => 'Brand',
          'name' => 'Промышленная автоматизация'
      ],
      'aggregateRating' => [
          '@type' => 'AggregateRating',
          'ratingValue' => '4.5',
          'reviewCount' => '1',
          'bestRating' => '5',
          'worstRating' => '1'
      ],
      'potentialAction' => [
          '@type' => 'BuyAction',
          'target' => [
              '@type' => 'EntryPoint',
              'urlTemplate' => $productUrl,
              'actionPlatform' => ['http://schema.org/DesktopWebPlatform', 'http://schema.org/MobileWebPlatform']
          ],
          'priceSpecification' => [
              '@type' => 'PriceSpecification',
              'price' => (string) $price,
              'priceCurrency' => 'RUB'
          ]
      ]
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
  </script>
</article>

@if(count($galleryImages) > 1)
<script>
document.addEventListener('DOMContentLoaded', function() {
  const gallery = document.querySelector('[data-product-gallery="{{ $id }}"]');
  if (!gallery) return;
  
  const img = gallery.querySelector('.product-card__img');
  const zones = gallery.querySelectorAll('.product-gallery__zone');
  const dots = gallery.parentElement.querySelectorAll('.product-gallery__dot');
  
  let currentImageIndex = 0;
  
  // Функция смены изображения
  function changeImage(index) {
    if (index === currentImageIndex) return;
    
    const zone = zones[index];
    if (!zone) return;
    
    const newImageUrl = zone.dataset.imageUrl;
    
    // Обновляем изображение
    img.src = newImageUrl;
    img.dataset.currentImage = index;
    
    // Обновляем активную точку
    dots.forEach((dot, i) => {
      dot.classList.toggle('product-gallery__dot--active', i === index);
    });
    
    currentImageIndex = index;
  }
  
  // Обработчики наведения на зоны
  zones.forEach((zone, index) => {
    zone.addEventListener('mouseenter', () => {
      changeImage(index);
    });
  });
  
  // Обработчики клика на точки
  dots.forEach((dot, index) => {
    dot.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      changeImage(index);
    });
  });
  
  // Возврат к первому изображению при уходе мыши с карточки
  gallery.closest('.product-card').addEventListener('mouseleave', () => {
    changeImage(0);
  });
});
</script>
@endif


