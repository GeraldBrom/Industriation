/**
 * Сущность фильтра каталога
 */
export interface CatalogFilter {
  id?: string | number
  type: FilterType
  name: string
  slug: string
  is_active: boolean
  disabled?: boolean
  options?: FilterOption[]
  active_count?: number
  selected_count?: number
  attributes?: AttributeFilter[]
  attribute_group_id?: number
}

/**
 * Типы фильтров
 */
export type FilterType = 'sort' | 'all_filters' | 'category' | 'price' | 'manufacturer' | 'attribute_group'

/**
 * Опция фильтра (для категорий, производителей)
 */
export interface FilterOption {
  id: string | number
  name: string
  slug: string
  url?: string
  selected?: boolean
  products_count?: number
}

/**
 * Атрибут фильтра для групп атрибутов
 */
export interface AttributeFilter {
  filter_id: string | number
  filter_name: string
  filter_slug: string
  filter_type: string
  values: AttributeValue[]
}

/**
 * Значение атрибута
 */
export interface AttributeValue {
  value_id: string | number
  value_name: string
  label: string
  selected?: boolean
  count?: number
}

/**
 * Состояние активных фильтров
 */
export interface ActiveFilters {
  sort?: string
  manufacturers?: Array<string | number>
  categories?: Array<string | number>
  price?: {
    min?: number
    max?: number
  }
  attributes?: Record<string | number, Array<string | number>>
  [key: string]: any
}

/**
 * Параметры запроса фильтров
 */
export interface FilterQueryParams {
  category_slug?: string
  manufacturer_ids?: Array<string | number>
  attribute_filters?: Record<string | number, Array<string | number>>
  price_min?: number
  price_max?: number
  sort?: string
  page?: number
  limit?: number
}
