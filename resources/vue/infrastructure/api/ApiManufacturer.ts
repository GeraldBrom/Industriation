import { ManufacturerRepository } from "../../domain/repositories/ManufacturerRepository";
import { Manufacturer } from "../../domain/entities/Manufacturer";
// axios уже настроен в cache-init.js

export class ApiManufacturer implements ManufacturerRepository {
    async getAll(search?: string): Promise<Manufacturer[]> {
        let url = `/api/manufacturers?per_page=1000&is_active=1`;
        
        if (search && search.trim()) {
            url += `&search=${encodeURIComponent(search.trim())}`;
        }
        
        const response = await window.axios.get(url);
        const manufacturers = response.data.data.manufacturers;
        
        // Дополнительная сортировка по sort_order (от большего к меньшему)
        return manufacturers.sort((a: Manufacturer, b: Manufacturer) => b.sort_order - a.sort_order);
    }
}