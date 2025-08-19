import { CatalogCategory } from "../entities/CatalogCategorys";

export interface CatalogCategorysRepository {
    getById(id: number): Promise<CatalogCategory[]>;
}
