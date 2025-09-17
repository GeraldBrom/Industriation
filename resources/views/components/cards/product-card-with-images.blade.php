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
  // Быстрая обработка данных товара без лишних проверок
  $isArrayFlag = $isArray ?? false;
  $showStatusFlag = $showStatus ?? true;
  
  // Прямое извлечение данных без избыточных проверок
  if ($isArrayFlag || is_array($product)) {
    $productData = is_array($product) ? $product : $product->toArray();
  } else {
    $productData = $product;
  }
  
  // Извлекаем основные данные одним блоком
  $productId = $productData['id'] ?? $productData->id ?? null;
  $productSku = $productData['sku'] ?? $productData->sku ?? null;
  $productSlug = $productData['slug'] ?? $productData->slug ?? null;
  $productName = $productData['name'] ?? $productData->name ?? null;
  $productPrice = $productData['price'] ?? $productData->price ?? 0;
  $productQuantity = $productData['quantity'] ?? $productData->quantity ?? 0;
  $productQuantityDays = $productData['quantity_days'] ?? $productData->quantity_days ?? null;
  
  // Обработка изображения через существующий метод
  $productMainImage = $productData['main_image'] ?? $productData->main_image ?? null;
  if (is_array($productMainImage)) {
    $productMainImage = $productMainImage['path'] ?? $productMainImage['url'] ?? null;
  }
  
  // Используем существующий метод для правильного формирования URL
  $preparedImages = [\App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($productMainImage)];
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
