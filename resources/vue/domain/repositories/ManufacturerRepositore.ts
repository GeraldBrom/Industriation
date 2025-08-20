import { Manufacturer } from "../entities/Manufacturer";

export interface ManufacturerRepository {
    getById(id: number): Promise<Manufacturer[]>;
}