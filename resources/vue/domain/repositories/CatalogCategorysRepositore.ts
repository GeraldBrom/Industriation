import { CatalogCategory } from "../entities/CatalogCategorys";

export interface CatalogCategorysRepository {
    getTree(): Promise<CatalogCategory[]>;
}
