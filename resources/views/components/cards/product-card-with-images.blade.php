{{-- 
  Универсальный компонент карточки товара с автоматической подготовкой изображений
  
  Параметры:
  - product - объект товара (обязательный)
  - isArray - является ли product массивом (необязательный, по умолчанию false)
  - showStatus - показывать статус товара (необязательный, по умолчанию true)
  
  Примеры использования:
  - <x-cards.product-card-with-images :product="$product" />
  - <x-cards.product-card-with-images :product="$productArray" :isArray="true" />
  - <x-cards.product-card-with-images :product="$product" :showStatus="false" />
--}}

@php
  $isArrayFlag = isset($isArray) ? $isArray : false;
  $showStatusFlag = isset($showStatus) ? $showStatus : true;
  
  $productData = $isArrayFlag ? $product : (is_array($product) ? $product : $product->toArray());
  $productId = $productData['id'] ?? (is_object($product) ? $product->id : null);
  $productSku = $productData['sku'] ?? (is_object($product) ? $product->sku : null);
  $productSlug = $productData['slug'] ?? (is_object($product) ? $product->slug : null);
  $productName = $productData['name'] ?? (is_object($product) ? $product->name : null);
  $productPrice = $productData['price'] ?? (is_object($product) ? ($product->price ?? 0) : 0);
  $productMainImage = $productData['main_image'] ?? (is_object($product) ? $product->main_image : null);
  $productQuantity = $productData['quantity'] ?? (is_object($product) ? ($product->quantity ?? 0) : 0);
  $productQuantityDays = $productData['quantity_days'] ?? (is_object($product) ? $product->quantity_days : null);
  
  // Подготавливаем изображения для галереи - всегда показываем основное изображение
  $preparedImages = [];
  
  // Логирование для отладки
  \Log::info('Product card images debug', [
    'product_id' => $productId,
    'main_image' => $productMainImage,
    'has_product_images_object' => is_object($product) && isset($product->product_images),
    'has_product_images_array' => isset($productData['product_images']),
    'product_images_count' => isset($productData['product_images']) ? count($productData['product_images']) : 0
  ]);
  
  // Обрабатываем основное изображение - убеждаемся что это строка
  if (is_array($productMainImage)) {
    $productMainImage = $productMainImage['path'] ?? $productMainImage['url'] ?? null;
  }
  
  // Если основное изображение пустое, но есть дополнительные изображения - используем первое из них
  if (empty($productMainImage)) {
    if (isset($productData['product_images']) && is_array($productData['product_images']) && !empty($productData['product_images'])) {
      $firstImage = $productData['product_images'][0];
      $productMainImage = is_array($firstImage) ? ($firstImage['url'] ?? $firstImage['path'] ?? null) : $firstImage;
    }
  }
  
  // Всегда добавляем основное изображение или заглушку
  $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($productMainImage);
  
  // Добавляем дополнительные изображения, если они есть
  if (is_object($product) && isset($product->product_images) && is_array($product->product_images)) {
    foreach ($product->product_images as $img) {
      $imgUrl = is_array($img) ? ($img['url'] ?? $img['path'] ?? null) : $img;
      if (!empty($imgUrl) && $imgUrl !== $productMainImage) {
        $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($imgUrl);
      }
    }
  } elseif (isset($productData['product_images']) && is_array($productData['product_images'])) {
    foreach ($productData['product_images'] as $img) {
      $imgUrl = is_array($img) ? ($img['url'] ?? $img['path'] ?? null) : $img;
      if (!empty($imgUrl) && $imgUrl !== $productMainImage) {
        $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($imgUrl);
      }
    }
  }
@endphp

<x-cards.product-card 
  :id="$productId"
  :sku="$productSku"
  :slug="$productSlug"
  :name="$productName"
  :price="$productPrice"
  :unit="'шт.'"
  :image="$preparedImages[0]"
  :images="$preparedImages"
  :stock="$productQuantity"
  :showStatus="$showStatusFlag"
  :delivery_info="$productQuantityDays ? 'Поставка ' . $productQuantityDays . ' дн.' : ''"
/>
