/**
 * Утилиты для работы с ценами
 */

/**
 * Проверяет, является ли цена нулевой или пустой
 * Обрабатывает различные типы данных: number, string, null, undefined
 */
export function isZeroPrice(price: any): boolean {
  // Проверяем на null, undefined, пустую строку
  if (!price && price !== 0) {
    return true
  }
  
  // Если это число
  if (typeof price === 'number') {
    return price === 0
  }
  
  // Если это строка
  if (typeof price === 'string') {
    const numPrice = parseFloat(price.trim())
    return isNaN(numPrice) || numPrice === 0
  }
  
  return false
}

/**
 * Форматирует цену с разделителями тысяч
 */
export function formatPrice(price: number | string | null | undefined): string {
  if (isZeroPrice(price)) {
    return '0 ₽'
  }
  
  const numPrice = typeof price === 'string' ? parseFloat(price) : price
  if (typeof numPrice !== 'number' || isNaN(numPrice)) {
    return '0 ₽'
  }
  
  // Округляем до целого числа и форматируем
  return Math.round(numPrice).toLocaleString('ru-RU') + ' ₽'
}
