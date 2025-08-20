/**
 * Основная категория каталога
 */
export interface CatalogCategory {
    id: number;
    name: string;
    slug: string;
    parent_id: number;
    children: ChildrenCategory[];
}

/**
 * Дочерняя категория
 */
export interface ChildrenCategory {
    id: number;
    name: string;
    slug: string;
    parent_id: number;
}