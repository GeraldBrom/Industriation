@php
  $id = $id ?? 0;
  $sku = $sku ?? '';
  $name = $name ?? '';
  $price = isset($price) ? (float) $price : 0.0;
  $unit = $unit ?? 'шт.';
  $image = $image ?? '';
  $stock = isset($stock) ? (int) $stock : 0;
  $showStatus = isset($showStatus) ? (bool) $showStatus : true;
  $delivery_info = $delivery_info ?? '';
  $slug = $slug ?? null;

  $productUrl = $slug ? url($slug) : url(\Illuminate\Support\Str::slug($name));
  $formattedPrice = $price > 0 ? number_format($price, 0, ',', ' ') : '0';
@endphp

<article class="product-card" 
         role="listitem" 
         itemscope 
         itemtype="https://schema.org/Product"
         aria-label="Товар {{ $name }} за {{ $formattedPrice }} ₽"
         data-testid="product-card-{{ $id }}">
  <a href="{{ $productUrl }}" 
     class="product-card__link" 
     aria-label="Перейти к товару {{ $name }} цена {{ $formattedPrice }} ₽"
     itemprop="url">
    <figure class="product-card__image">
      <img src="{{ $image }}" 
           alt="{{ $name }}" 
           class="product-card__img" 
           itemprop="image" 
           loading="lazy"
           decoding="async"
           width="300"
           height="300"
           fetchpriority="auto">
      <div class="product-card__actions" role="group" aria-label="Действия с товаром">
        <button class="btn-compare-card" 
                type="button" 
                data-product-id="{{ $id }}" 
                aria-label="Сравнить {{ $name }}"
                data-action="compare"></button>
        <button class="btn-wishlist-card" 
                type="button" 
                data-product-id="{{ $id }}" 
                aria-label="Добавить в избранное {{ $name }}"
                data-action="wishlist"></button>
      </div>
    </figure>
    <div class="product-info">
      <div class="product-code" itemprop="sku">Артикул: {{ $sku }}</div>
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
      @if($showStatus)
      <div class="product-status" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
        <link itemprop="availability" href="{{ $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}" />
        @if($stock > 0)
          <img src="{{ asset('assets/icons/small_exist.svg') }}" alt="Товар в наличии" class="product-stock-icon">
          <span class="product-stock-text">На складе {{ $stock }} шт.</span>
        @else
          <div class="product-delivery">{{ $delivery_info ?: 'Нет в наличии' }}</div>
        @endif
      </div>
      @endif
      <div class="product-actions">
        @if($price > 0)
        <div class="product-price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
          <span class="product-price-value" itemprop="price" content="{{ $price }}">{{ $formattedPrice }} ₽</span>
          <meta itemprop="priceCurrency" content="RUB">
          <meta itemprop="url" content="{{ $productUrl }}">
          <meta itemprop="priceValidUntil" content="{{ date('Y-m-d', strtotime('+1 year')) }}">
          <meta itemprop="itemCondition" content="https://schema.org/NewCondition">
          <link itemprop="availability" href="{{ $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}">
          <p class="product-price-text">за {{ $unit }}, с НДС 20%</p>
          
          {{-- Скрытые данные продавца --}}
          <div itemprop="seller" itemscope itemtype="https://schema.org/Organization" class="visually-hidden">
            <span itemprop="name">{{ config('organization.name', 'Промышленная Автоматизация') }}</span>
            <meta itemprop="url" content="{{ config('app.url') }}">
          </div>
        </div>
        @endif
        <div class="product-cart">
          <button class="btn-checkout-card" 
                type="button" 
                data-product-id="{{ $id }}" 
                aria-label="Добавить в корзину {{ $name }}"
                data-action="add-to-cart"
                role="button"
                tabindex="0">
          <span class="visually-hidden">Добавить товар {{ $name }} в корзину за {{ $formattedPrice }} ₽</span>
        </button>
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


