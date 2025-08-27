/**
 * Утилиты для работы с изображениями
 */

declare global {
  interface Window {
    appConfig?: {
      imagesBaseUrl?: string;
      csrfToken?: string;
      locale?: string;
    };
  }
}

/**
 * Получает базовый URL для изображений из конфигурации
 */
export function getImagesBaseUrl(): string {
  return window.appConfig?.imagesBaseUrl || '/images';
}

/**
 * Формирует полный URL изображения товара
 * @param imagePath - путь к изображению (например, "catalog/thumbs-products/ASTA R14.jpg")
 * @param fallbackImage - изображение по умолчанию
 */
export function getProductImageUrl(imagePath?: string, fallbackImage: string = '/images/default-product.jpg'): string {
  if (!imagePath) {
    return fallbackImage;
  }

  const baseUrl = getImagesBaseUrl();
  
  // Если imagePath уже содержит полный URL, возвращаем как есть
  if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) {
    return imagePath;
  }

  // Если imagePath начинается со слеша, убираем его чтобы избежать двойных слешей
  const cleanPath = imagePath.startsWith('/') ? imagePath.slice(1) : imagePath;
  
  // Формируем полный URL
  return `${baseUrl}/${cleanPath}`;
}

/**
 * Получает URL изображения категории
 * @param imagePath - путь к изображению категории
 * @param fallbackImage - изображение по умолчанию
 */
export function getCategoryImageUrl(imagePath?: string, fallbackImage: string = '/images/default-category.jpg'): string {
  return getProductImageUrl(imagePath, fallbackImage);
}

/**
 * Получает URL изображения производителя
 * @param imagePath - путь к изображению производителя
 * @param fallbackImage - изображение по умолчанию
 */
export function getManufacturerImageUrl(imagePath?: string, fallbackImage: string = '/images/default-manufacturer.jpg'): string {
  return getProductImageUrl(imagePath, fallbackImage);
}
