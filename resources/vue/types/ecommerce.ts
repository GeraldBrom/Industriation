// Типы для продуктов
export interface Product {
  id: number
  name: string
  slug: string
  description?: string
  short_description?: string
  sku: string
  price: number
  sale_price?: number
  currency: string
  images: ProductImage[]
  attributes: ProductAttribute[]
  category_id: number
  category?: Category
  stock_quantity: number
  in_stock: boolean
  featured: boolean
  created_at: string
  updated_at: string
}

export interface ProductImage {
  id: number
  product_id: number
  path: string
  alt?: string
  sort_order: number
}

export interface ProductAttribute {
  id: number
  name: string
  value: string
  attribute_group?: AttributeGroup
}

export interface AttributeGroup {
  id: number
  name: string
  sort_order: number
}

// Типы для категорий
export interface Category {
  id: number
  name: string
  slug: string
  description?: string
  parent_id?: number
  sort_order: number
  is_active: boolean
  children?: Category[]
  products_count?: number
}

// Типы для корзины
export interface CartItem {
  id: string
  product: Product
  quantity: number
  price: number
  total: number
}

export interface Cart {
  items: CartItem[]
  total: number
  items_count: number
  currency: string
}

// Типы для пользователей
export interface User {
  id: number
  email: string
  name: string
  role: UserRole
  created_at: string
}

export enum UserRole {
  CUSTOMER = 'customer',
  ADMIN = 'admin',
  STAFF = 'staff'
}

// Типы для фильтров
export interface ProductFilter {
  categories?: number[]
  price_min?: number
  price_max?: number
  in_stock?: boolean
  search?: string
  sort_by?: 'name' | 'price' | 'created_at'
  sort_direction?: 'asc' | 'desc'
  page?: number
  per_page?: number
}

// Типы для API ответов
export interface ApiResponse<T> {
  data: T
  message?: string
  errors?: Record<string, string[]>
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: {
    current_page: number
    per_page: number
    total: number
    last_page: number
  }
  links: {
    first: string
    last: string
    prev?: string
    next?: string
  }
}
