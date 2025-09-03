/**
 * Обновляет header после авторизации через API
 */
export class HeaderAuthUpdater {
    private checkInterval: number | null = null;

    /**
     * Запускает проверку авторизации и обновление header
     */
    public startAuthCheck(): void {
        // Проверяем сразу при загрузке
        this.checkAndUpdateHeader();
        
        // Устанавливаем интервал проверки каждые 2 секунды
        this.checkInterval = window.setInterval(() => {
            this.checkAndUpdateHeader();
        }, 2000);
    }

    /**
     * Останавливает проверку авторизации
     */
    public stopAuthCheck(): void {
        if (this.checkInterval) {
            clearInterval(this.checkInterval);
            this.checkInterval = null;
        }
    }

    /**
     * Проверяет авторизацию и обновляет header при необходимости
     */
    private async checkAndUpdateHeader(): Promise<void> {
        try {
            const authToken = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
            const loginElement = document.getElementById('login-item');
            const profileElement = document.getElementById('profile-item');

            // Если есть токен, но header показывает "Войти"
            if (authToken && loginElement && !profileElement) {
                await this.updateHeaderToAuthenticated();
            }
            // Если нет токена, но header показывает "Профиль"
            else if (!authToken && !loginElement && profileElement) {
                await this.updateHeaderToGuest();
            }
        } catch (error) {
            console.error('Ошибка при проверке авторизации header:', error);
        }
    }

    /**
     * Обновляет header для авторизованного пользователя
     */
    private async updateHeaderToAuthenticated(): Promise<void> {
        try {
            // Получаем данные пользователя через API
            const userData = await this.fetchUserData();
            if (!userData) return;

            const userActionDiv = document.querySelector('.header__action:last-child');
            if (!userActionDiv) return;

            // Создаем HTML для авторизованного пользователя
            const authenticatedHTML = `
                <a href="#" id="profile-item" class="header__action-link" itemprop="url">
                    <img src="/assets/icons/user/profile.svg" alt="Профиль" class="header__action-icon">
                    <div class="header__action-text">Профиль</div>
                </a>
                <div id="user-dropdown" class="header__action-dropdown user-dropdown">
                    <div class="user-dropdown__content">
                        <div class="user-dropdown__user-info">
                            <div class="user-dropdown__avatar">
                                <img src="/assets/icons/user/profile.svg" alt="Профиль">
                            </div>
                            <div class="user-dropdown__details">
                                <div class="user-dropdown__phone">${userData.phone || '+7 (xxx) xxx-xx-xx'}</div>
                            </div>
                        </div>
                        <div class="user-dropdown__actions">
                            <a href="#" class="user-dropdown__action">
                                <img src="/assets/icons/user/profile.svg" alt="Профиль">
                                Мой профиль
                            </a>
                            <a href="#" class="user-dropdown__action">
                                <img src="/assets/icons/cart/cart.svg" alt="Заказы">
                                Мои заказы
                            </a>
                            <a href="/logout" class="user-dropdown__action user-dropdown__logout">
                                <img src="/assets/icons/user/login.svg" alt="Выйти">
                                Выйти
                            </a>
                        </div>
                    </div>
                </div>
            `;

            userActionDiv.innerHTML = authenticatedHTML;
        } catch (error) {
            console.error('Ошибка при обновлении header для авторизованного пользователя:', error);
        }
    }

    /**
     * Обновляет header для неавторизованного пользователя
     */
    private async updateHeaderToGuest(): Promise<void> {
        try {
            const userActionDiv = document.querySelector('.header__action:last-child');
            if (!userActionDiv) return;

            // Создаем HTML для неавторизованного пользователя
            const guestHTML = `
                <a href="#" id="login-item" class="header__action-link" itemprop="url">
                    <img src="/assets/icons/user/login.svg" alt="Войти" class="header__action-icon">
                    <div class="header__action-text">Войти</div>
                </a>
            `;

            userActionDiv.innerHTML = guestHTML;
        } catch (error) {
            console.error('Ошибка при обновлении header для неавторизованного пользователя:', error);
        }
    }

    /**
     * Получает данные пользователя через API
     */
    private async fetchUserData(): Promise<any> {
        try {
            const authToken = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
            if (!authToken) return null;

            const response = await fetch('/api/sms-auth/me', {
                method: 'GET',
                headers: {
                    'Authorization': `Bearer ${authToken}`,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                }
            });

            if (!response.ok) return null;

            const data = await response.json();
            return data.data || data;
        } catch (error) {
            console.error('Ошибка при получении данных пользователя:', error);
            return null;
        }
    }
}

// Автоматически запускаем проверку при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    const headerUpdater = new HeaderAuthUpdater();
    headerUpdater.startAuthCheck();
    
    // Останавливаем проверку при выгрузке страницы
    window.addEventListener('beforeunload', () => {
        headerUpdater.stopAuthCheck();
    });
});
