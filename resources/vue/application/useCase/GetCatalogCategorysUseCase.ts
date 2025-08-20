import { CatalogCategorysRepository } from "../../domain/repositories/CatalogCategorysRepositore";
import { CatalogCategory } from "../../domain/entities/CatalogCategorys";

export class GetCatalogCategorysUseCase {
    constructor(private catalogCategorysRepository: CatalogCategorysRepository) {}

    async execute(id: number): Promise<CatalogCategory[]> {
        return this.catalogCategorysRepository.getById(id);
    }
}