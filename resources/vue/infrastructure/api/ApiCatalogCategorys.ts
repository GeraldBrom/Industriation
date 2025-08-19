import { CatalogCategorysRepository } from "../../domain/repositories/CatalogCategorysRepositore";
import { CatalogCategory } from "../../domain/entities/CatalogCategorys";

export class ApiCatalogCategorys implements CatalogCategorysRepository {
    async getById(_id: number): Promise<CatalogCategory[]> {
        // Mock данные для тестирования
        const mockData: CatalogCategory[] = [
            {
                id: 1,
                name: "Пневматическое оборудование",
                slug: "pneumatic-equipment",
                parent_id: 0,
                children: [
                    {
                        id: 11,
                        name: "Пневмоцилиндры",
                        slug: "pneumatic-cylinders",
                        parent_id: 1
                    },
                    {
                        id: 12,
                        name: "Пневматические фитинги и штуцеры",
                        slug: "pneumatic-fittings-and-connectors",
                        parent_id: 1
                    }
                ]
            },
            {
                id: 2,
                name: "Датчики и контрольно-измерительные приборы",
                slug: "datchiki-i-kontrolno-izmeritelnye-pribory",
                parent_id: 0,
                children: [
                    {
                        id: 21,
                        name: "Датчики",
                        slug: "datchiki",
                        parent_id: 2
                    },
                    {
                        id: 22,
                        name: "Устройства контроля",
                        slug: "ustroystva-kontrolya",
                        parent_id: 2
                    }
                ]
            },
            {
                id: 3,
                name: "Подшипники",
                slug: "podshipniki",
                parent_id: 0,
                children: [
                    {
                        id: 31,
                        name: "Шариковые подшипники",
                        slug: "sharikovye-podshipniki",
                        parent_id: 3
                    },
                    {
                        id: 32,
                        name: "Роликовые подшипники",
                        slug: "rolikovye-podshipniki",
                        parent_id: 3
                    }
                ]
            }
        ];

        // Имитируем задержку сети
        await new Promise(resolve => setTimeout(resolve, 300));
        
        // Возвращаем все данные или фильтруем по id если нужно
        return mockData;
    }
}
