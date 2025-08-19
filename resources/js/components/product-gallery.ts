/**
 * Галерея товара - функциональность переключения изображений
 */

export class ProductGallery {
    private gallery: HTMLElement | null = null;
    private mainImage: HTMLImageElement | null = null;
    private thumbs: NodeListOf<HTMLButtonElement> | null = null;
    private currentIndex: number = 0;

    constructor() {
        this.init();
    }

    /**
     * Инициализация галереи
     */
    private init(): void {
        // Ждем загрузки DOM
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }
    }

    /**
     * Настройка элементов галереи
     */
    private setup(): void {
        this.gallery = document.getElementById('product-gallery');
        this.mainImage = document.getElementById('main-product-image') as HTMLImageElement;
        this.thumbs = document.querySelectorAll('.gallery__thumb');

        if (!this.gallery || !this.mainImage || !this.thumbs.length) {
            console.log('Gallery elements not found or gallery has only one image');
            return;
        }

        this.bindEvents();
    }

    /**
     * Привязка событий
     */
    private bindEvents(): void {
        if (!this.thumbs) return;

        this.thumbs.forEach((thumb, index) => {
            thumb.addEventListener('click', (e) => {
                e.preventDefault();
                this.switchToImage(index);
            });

            // Обработка клавиатуры для доступности
            thumb.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.switchToImage(index);
                }
            });
        });

        // Добавляем поддержку клавиш стрелок
        document.addEventListener('keydown', (e) => {
            if (!this.gallery?.contains(document.activeElement)) return;

            switch (e.key) {
                case 'ArrowLeft':
                    e.preventDefault();
                    this.previousImage();
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    this.nextImage();
                    break;
            }
        });
    }

    /**
     * Переключение на изображение по индексу
     */
    public switchToImage(index: number): void {
        if (!this.thumbs || !this.mainImage || index < 0 || index >= this.thumbs.length) {
            return;
        }

        const thumb = this.thumbs[index];
        const thumbImage = thumb.querySelector('.gallery__thumb-image') as HTMLImageElement;
        
        if (!thumbImage) return;

        // Обновляем главное изображение
        const newImageSrc = thumbImage.dataset.imageSrc || thumbImage.src;
        const newImageAlt = thumbImage.alt;

        this.mainImage.src = newImageSrc;
        this.mainImage.alt = newImageAlt;

        // Обновляем активный класс
        this.thumbs.forEach(t => t.classList.remove('gallery__thumb--active'));
        thumb.classList.add('gallery__thumb--active');

        // Обновляем текущий индекс
        this.currentIndex = index;

        // Добавляем анимацию смены картинки
        this.animateImageChange();

        console.log(`Switched to image ${index + 1}`);
    }

    /**
     * Предыдущее изображение
     */
    public previousImage(): void {
        if (!this.thumbs) return;
        const newIndex = this.currentIndex > 0 ? this.currentIndex - 1 : this.thumbs.length - 1;
        this.switchToImage(newIndex);
    }

    /**
     * Следующее изображение
     */
    public nextImage(): void {
        if (!this.thumbs) return;
        const newIndex = this.currentIndex < this.thumbs.length - 1 ? this.currentIndex + 1 : 0;
        this.switchToImage(newIndex);
    }

    /**
     * Анимация смены изображения
     */
    private animateImageChange(): void {
        if (!this.mainImage) return;

        this.mainImage.style.opacity = '0.8';
        this.mainImage.style.transform = 'scale(0.98)';
        
        // Восстанавливаем после короткой задержки
        setTimeout(() => {
            if (this.mainImage) {
                this.mainImage.style.opacity = '1';
                this.mainImage.style.transform = 'scale(1)';
            }
        }, 150);
    }

    /**
     * Получение текущего индекса
     */
    public getCurrentIndex(): number {
        return this.currentIndex;
    }

    /**
     * Получение общего количества изображений
     */
    public getTotalImages(): number {
        return this.thumbs?.length || 0;
    }
}

// Создаем экземпляр галереи
const productGallery = new ProductGallery();

// Экспортируем для использования в других модулях
export default productGallery;

// Глобальный доступ для совместимости
(window as any).productGallery = productGallery;

declare global {
    interface Window {
        productGallery: ProductGallery;
    }
}
