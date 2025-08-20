import { ManufacturerRepository } from "../../domain/repositories/ManufacturerRepositore";
import { Manufacturer } from "../../domain/entities/Manufacturer";

export class GetManufacturerUseCase {
    constructor(private manufacturerRepository: ManufacturerRepository) {}

    async execute(id: number): Promise<Manufacturer[]> {
        return this.manufacturerRepository.getById(id);
    }
}