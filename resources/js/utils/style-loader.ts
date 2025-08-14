/**
 * Утилита для управления загрузкой стилей и предотвращения FOUC
 */

export class StyleLoader {
    private static instance: StyleLoader;
    private stylesLoaded = false;
    private callbacks: (() => void)[] = [];

    private constructor() {}

    public static getInstance(): StyleLoader {
        if (!StyleLoader.instance) {
            StyleLoader.instance = new StyleLoader();
        }
        return StyleLoader.instance;
    }

    /**
     * Проверяет, загружены ли основные стили
     */
    public checkStylesLoaded(): boolean {
        if (this.stylesLoaded) return true;

        try {
            const testElement = document.createElement('div');
            testElement.style.position = 'absolute';
            testElement.style.visibility = 'hidden';
            testElement.style.height = '0';
            testElement.style.overflow = 'hidden';
            document.body.appendChild(testElement);
            
            const computedStyle = window.getComputedStyle(testElement);
            const testValue = computedStyle.getPropertyValue('--color-light');
            
            document.body.removeChild(testElement);
            
            const isLoaded = testValue !== '';
            if (isLoaded) {
                this.stylesLoaded = true;
                this.executeCallbacks();
            }
            
            return isLoaded;
        } catch (error) {
            console.warn('Error checking styles:', error);
            return false;
        }
    }

    /**
     * Ждет загрузки стилей и выполняет callback
     */
    public waitForStyles(callback: () => void, maxWaitTime = 5000): void {
        if (this.stylesLoaded) {
            callback();
            return;
        }

        this.callbacks.push(callback);

        const startTime = Date.now();
        const checkInterval = setInterval(() => {
            if (this.checkStylesLoaded() || Date.now() - startTime > maxWaitTime) {
                clearInterval(checkInterval);
                if (!this.stylesLoaded) {
                    console.warn('Styles not loaded within timeout, executing callbacks anyway');
                    this.executeCallbacks();
                }
            }
        }, 50);
    }

    /**
     * Выполняет все накопленные callbacks
     */
    private executeCallbacks(): void {
        this.callbacks.forEach(callback => {
            try {
                callback();
            } catch (error) {
                console.error('Error executing style loader callback:', error);
            }
        });
        this.callbacks = [];
    }

    /**
     * Принудительно помечает стили как загруженные
     */
    public forceStylesLoaded(): void {
        this.stylesLoaded = true;
        this.executeCallbacks();
    }

    /**
     * Сбрасывает состояние загрузки
     */
    public reset(): void {
        this.stylesLoaded = false;
        this.callbacks = [];
    }
}

// Экспортируем singleton instance
export const styleLoader = StyleLoader.getInstance();

// Глобальная функция для совместимости
(window as any).styleLoader = styleLoader;

// Добавляем типы в глобальный объект
declare global {
    interface Window {
        styleLoader: StyleLoader;
    }
}
