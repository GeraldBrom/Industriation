/**
 * Основная категория каталога
 */
export interface CatalogCategory {
    id: number;
    name: string;
    slug: string;
    description: string;
    parent_id: number | null;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
    children: ChildrenCategory[];
}

/**
 * Дочерняя категория
 */
export interface ChildrenCategory {
    id: number;
    name: string;
    slug: string;
    description: string;
    parent_id: number | null;
    is_active: boolean;
    is_featured: boolean;
    sort_order: number;
}

/**
 * Ответ API для дерева категорий
 */
export interface CatalogTreeResponse {
    success: boolean;
    data: CatalogTreeNode[];
}

/**
 * Узел дерева категорий из API
 */
export interface CatalogTreeNode {
    category: CatalogCategory;
    children: CatalogTreeNode[];
}