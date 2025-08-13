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

  $productUrl = $slug ? url($slug) : url('/product/'.($id ?: \Illuminate\Support\Str::slug($name)));
  $formattedPrice = $price > 0 ? number_format($price, 0, ',', ' ') : '0';
@endphp

<article class="product-card" role="listitem" itemscope itemtype="https://schema.org/Product">
  <a href="{{ $productUrl }}" class="product-card__link" aria-label="{{ $name }}">
    <figure class="product-card__image">
      <img src="{{ $image }}" alt="{{ $name }}" class="product-card__img" itemprop="image" loading="lazy">
      <div class="product-card__actions" role="group" aria-label="Действия с товаром">
        <button class="btn-compare-card" type="button" data-product-id="{{ $id }}" aria-label="Сравнить {{ $name }}"></button>
        <button class="btn-wishlist-card" type="button" data-product-id="{{ $id }}" aria-label="Добавить в избранное {{ $name }}"></button>
      </div>
    </figure>
    <div class="product-info">
      <div class="product-code" itemprop="sku">Артикул: {{ $sku }}</div>
      <h3 class="product-name" itemprop="name">{{ $name }}</h3>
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
          <p class="product-price-text">за {{ $unit }}, с НДС 20%</p>
        </div>
        @endif
        <div class="product-cart">
          <button class="btn-checkout-card" type="button" data-product-id="{{ $id }}" aria-label="Добавить в корзину {{ $name }}"></button>
        </div>
      </div>
    </div>
  </a>
  <script type="application/ld+json">
  {!! json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Product',
      'name' => $name,
      'image' => [$image],
      'sku' => $sku,
      'offers' => [
          '@type' => 'Offer',
          'priceCurrency' => 'RUB',
          'price' => (string) $price,
          'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
          'url' => $productUrl,
      ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
  </script>
</article>


