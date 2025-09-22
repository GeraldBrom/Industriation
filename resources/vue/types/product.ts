export interface Product {
  id: number
  name: string
  sku: string
  slug?: string
  price: number
  main_image: string
  quantity: number
  is_featured: boolean
  created_at: string
}

export interface WishlistProduct extends Product {
  // Дополнительные поля для товаров в избранном, если нужны
}

export interface CompareProduct extends Product {
  attributes?: ProductAttribute[]
  attributeGroups?: AttributeGroup[]
  attribute_groups?: AttributeGroup[] // snake_case версия с бэкенда
}

export interface AttributeGroup {
  id?: number
  name: string
  attributes: ProductAttributeDetails[]
}

export interface ProductAttributeDetails {
  id?: number
  name: string
  values?: string[]
  value?: string
}

export interface ProductAttribute {
  id: number
  name: string
  value: string
  group_name: string
  group_id: number
}

export interface ProductCardProps {
  id: number
  sku: string
  name: string
  price: number
  image?: string
  stock?: number
  showStatus?: boolean
}
