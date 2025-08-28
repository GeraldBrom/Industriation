import { AuthRepository } from "../../domain/repositories/AuthRepositore";
import { Auth } from "../../domain/entities/Auth";
import axios from "axios";

// Настраиваем axios для отправки токенов
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Добавляем interceptor для автоматической установки токена
axios.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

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
        
        // Токен будет автоматически удален из заголовков interceptor'ом при следующем запросе
    }

    hasToken(): boolean {
        return !!this.getAuthToken();
    }

    clearToken(): void {
        this.removeAuthToken();
    }

    constructor() {
        // Токен будет автоматически установлен interceptor'ом при каждом запросе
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
            // Токен будет автоматически установлен interceptor'ом при следующем запросе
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
        try {
            const response = await axios.post('/api/sms-auth/logout');
            this.removeAuthToken();
            return response.data;
        } catch (error) {
            // Все равно удаляем токен локально, даже если сервер недоступен
            this.removeAuthToken();
            throw error;
        }
    }

    isAuthenticated(): boolean {
        return !!this.getAuthToken();
    }
}