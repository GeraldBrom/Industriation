import { Manufacturer } from "../entities/Manufacturer";

export interface ManufacturerRepository {
    getAll(search?: string): Promise<Manufacturer[]>;
}