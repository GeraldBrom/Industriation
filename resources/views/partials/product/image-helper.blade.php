{{-- 
  Универсальная функция для подготовки изображений товара
  Можно использовать в любом месте где нужна логика обработки изображений товара
  
  Параметры:
  - $product - объект товара (может быть массивом или объектом)
  - $isArray - является ли product массивом (по умолчанию false)
  
  Возвращает: массив подготовленных URL изображений
--}}
@php
  $productData = $isArray ? $product : (is_array($product) ? $product : $product->toArray());
  $productMainImage = $productData['main_image'] ?? (is_object($product) ? $product->main_image : null);
  
  // Подготавливаем изображения для галереи
  $preparedImages = [];
  
  if (!empty($productMainImage)) {
    $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($productMainImage);
  }
  
  // Добавляем дополнительные изображения, если они есть
  if (is_object($product) && isset($product->product_images) && is_array($product->product_images)) {
    foreach ($product->product_images as $img) {
      if (!empty($img['url']) && $img['url'] !== $productMainImage) {
        $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($img['url']);
      }
    }
  } elseif (isset($productData['product_images']) && is_array($productData['product_images'])) {
    foreach ($productData['product_images'] as $img) {
      if (!empty($img['url']) && $img['url'] !== $productMainImage) {
        $preparedImages[] = \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($img['url']);
      }
    }
  }
  
  // Если нет изображений, используем заглушку через правильный метод
  if (empty($preparedImages)) {
    $preparedImages = [\App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl(null)];
  }
@endphp
