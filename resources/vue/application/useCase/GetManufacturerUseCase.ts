import { ManufacturerRepository } from "../../domain/repositories/ManufacturerRepository";
import { Manufacturer } from "../../domain/entities/Manufacturer";

export class GetManufacturerUseCase {
    constructor(private manufacturerRepository: ManufacturerRepository) {}

    async execute(search?: string): Promise<Manufacturer[]> {
        return this.manufacturerRepository.getAll(search);
    }
}