import { ManufacturerRepository } from "../../domain/repositories/ManufacturerRepositore";
import { Manufacturer } from "../../domain/entities/Manufacturer";

export class ApiManufacturer implements ManufacturerRepository {
    async getById(_id: number): Promise<Manufacturer[]> {
        // Mock данные для тестирования
        const mockData: Manufacturer[] = [
            {
                id: 1,
                name: "FAG",
                slug: "fag",
                parent_id: 0
            },
            {
                id: 2,
                name: "SKF",
                slug: "skf",
                parent_id: 0
            },
            {
                id: 3,
                name: "NSK",
                slug: "nsk",
                parent_id: 0
            },
            {
                id: 4,
                name: "NTN",
                slug: "ntn",
                parent_id: 0
            }
        ];

        // Имитируем задержку сети
        await new Promise(resolve => setTimeout(resolve, 300));
        
        // Возвращаем все данные или фильтруем по id если нужно
        return mockData;
    }
}