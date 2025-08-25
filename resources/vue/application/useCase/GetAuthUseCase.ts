import { AuthRepository } from "../../domain/repositories/AuthRepositore";
import { Auth } from "../../domain/entities/Auth";

export class GetAuthUseCase {
    constructor(private readonly authRepository: AuthRepository) {}

    async execute(): Promise<Auth> {
        return this.authRepository.getAuth();
    }
}

