import { Auth } from "../entities/Auth";

export interface AuthRepository {
    sendCode(phone: string): Promise<void>;
    verifyCode(phone: string, code: string): Promise<any>;
    verifyPhoneForRegistration(phone: string, code: string): Promise<any>;
    getAuth(): Promise<Auth>;
    logout(): Promise<void>;
    isAuthenticated(): boolean;
    hasToken(): boolean;
    clearToken(): void;
}