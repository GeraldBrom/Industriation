import { AuthRepository } from "../../domain/repositories/AuthRepositore";
import { Auth } from "../../domain/entities/Auth";
import axios from "axios";

export class ApiAuth implements AuthRepository {
    private generateSessionId(): string {
        return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
    }

    private getAuthToken(): string | null {
        return localStorage.getItem('auth_token');
    }

    private removeAuthToken(): void {
        localStorage.removeItem('auth_token');
        
        // Удаляем cookie (правильно)
        document.cookie = 'auth_token=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT; SameSite=Lax';
        
        delete axios.defaults.headers.common['Authorization'];
    }

    hasToken(): boolean {
        return !!this.getAuthToken();
    }

    clearToken(): void {
        this.removeAuthToken();
    }

    constructor() {
        // Устанавливаем токен при инициализации, если он есть
        const token = this.getAuthToken();
        if (token) {
            axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        }
    }

    async sendCode(phone: string): Promise<void> {
        const sessionId = this.generateSessionId();
        // Сохраняем session_id для последующего использования
        localStorage.setItem('sms_session_id', sessionId);
        

        const response = await axios.post('/api/sms-auth/send-code', { 
            phone, 
            session_id: sessionId 
        });
        return response.data;
    }

    async verifyCode(phone: string, code: string): Promise<any> {
        const sessionId = localStorage.getItem('sms_session_id');
        if (!sessionId) {
            throw new Error('Сессия истекла. Запросите код повторно.');
        }
        
        const response = await axios.post('/api/sms-auth/verify-code', { 
            phone, 
            code, 
            session_id: sessionId 
        });
        
        // Сохраняем токен для API запросов (cookie устанавливается сервером)
        const token = response.data.token || response.data.data?.token;
        if (token) {
            localStorage.setItem('auth_token', token);
            axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
        }
        
        return response.data;
    }

    async verifyPhoneForRegistration(phone: string, code: string): Promise<any> {
        const sessionId = localStorage.getItem('sms_session_id');
        if (!sessionId) {
            throw new Error('Сессия истекла. Запросите код повторно.');
        }
        
        const response = await axios.post('/api/sms-auth/verify-phone', { 
            phone, 
            code, 
            session_id: sessionId 
        });
        
        // НЕ сохраняем токен - только подтверждаем номер
        return response.data;
    }

    async getAuth(): Promise<Auth> {
        const response = await axios.get('/api/sms-auth/me');
        return response.data;
    }

    async logout(): Promise<void> {
        const response = await axios.post('/api/sms-auth/logout');
        this.removeAuthToken();
        return response.data;
    }

    isAuthenticated(): boolean {
        return !!this.getAuthToken();
    }
}