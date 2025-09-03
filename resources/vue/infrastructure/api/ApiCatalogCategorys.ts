import { CatalogCategorysRepository } from "../../domain/repositories/CatalogCategorysRepositore";
import { CatalogCategory, CatalogTreeResponse, CatalogTreeNode, ChildrenCategory } from "../../domain/entities/CatalogCategorys";

export class ApiCatalogCategorys implements CatalogCategorysRepository {
    private readonly baseUrl = '/api/catalog/categories';

    async getTree(): Promise<CatalogCategory[]> {
        try {
            const response = await fetch(`${this.baseUrl}/tree`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data: CatalogTreeResponse = await response.json();
            
            if (!data.success) {
                throw new Error('API returned unsuccessful response');
            }

            console.log(data.data);

            // Преобразуем структуру API в нужный формат для компонента
            return this.transformTreeData(data.data);
        } catch (error) {
            console.error('Ошибка загрузки дерева категорий:', error);
            throw error;
        }
    }

    /**
     * Преобразует данные из API в формат для компонента
     */
    private transformTreeData(nodes: CatalogTreeNode[]): CatalogCategory[] {
        return nodes.map(node => {
            const children: ChildrenCategory[] = node.children.map(childNode => ({
                id: childNode.category.id,
                name: childNode.category.name,
                slug: childNode.category.slug,
                description: childNode.category.description,
                parent_id: childNode.category.parent_id,
                is_active: childNode.category.is_active,
                is_featured: childNode.category.is_featured,
                sort_order: childNode.category.sort_order,
            }));

            return {
                id: node.category.id,
                name: node.category.name,
                slug: node.category.slug,
                description: node.category.description,
                parent_id: node.category.parent_id,
                is_active: node.category.is_active,
                is_featured: node.category.is_featured,
                sort_order: node.category.sort_order,
                children: children,
            };
        });
    }
}
