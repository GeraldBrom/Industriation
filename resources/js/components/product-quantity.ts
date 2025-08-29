/**
 * Компонент для управления количеством товара на странице продукта
 */

interface QuantityElements {
    container: HTMLElement;
    minusBtn: HTMLButtonElement;
    plusBtn: HTMLButtonElement;
    input: HTMLInputElement;
    priceDisplay?: HTMLElement;
    unitPrice: number;
    priceFormat: string;
}

class ProductQuantity {
    private elements: QuantityElements | null = null;

    constructor() {
        this.init();
    }

    private init(): void {
        // Ищем контейнер с количеством товара
        const container = document.querySelector('.purchase__quantity') as HTMLElement;
        if (!container) {
            // Проверяем, что мы точно на странице товара
            const isProductPage = document.querySelector('article.product[data-product-id]') ||
                                 document.querySelector('.product__content');
            
            if (isProductPage) {
                console.warn('ProductQuantity: контейнер .purchase__quantity не найден на странице товара');
            }
            return;
        }

        // Получаем все необходимые элементы
        const minusBtn = container.querySelector('.quantity__btn--minus') as HTMLButtonElement;
        const plusBtn = container.querySelector('.quantity__btn--plus') as HTMLButtonElement;
        const input = container.querySelector('.quantity__input') as HTMLInputElement;
        const priceDisplay = document.querySelector('.price__value') as HTMLElement;

        if (!minusBtn || !plusBtn || !input) {
            console.warn('ProductQuantity: не найдены кнопки или поле ввода количества');
            return;
        }

        // Получаем цену за единицу товара
        const unitPrice = parseFloat(container.dataset.unitPrice || '0');
        const priceFormat = container.dataset.price || '';

        this.elements = {
            container,
            minusBtn,
            plusBtn,
            input,
            priceDisplay,
            unitPrice,
            priceFormat
        };

        this.bindEvents();
    }

    private bindEvents(): void {
        if (!this.elements) return;

        const { minusBtn, plusBtn, input } = this.elements;

        // Обработчик кнопки уменьшения
        minusBtn.addEventListener('click', (e) => {
            e.preventDefault();
            this.decrementQuantity();
        });

        // Обработчик кнопки увеличения
        plusBtn.addEventListener('click', (e) => {
            e.preventDefault();
            this.incrementQuantity();
        });

        // Обработчик изменения значения в поле ввода
        input.addEventListener('input', (e) => {
            this.handleInputChange(e);
        });

        // Обработчик потери фокуса для валидации
        input.addEventListener('blur', (e) => {
            this.validateInput();
        });

        // Обработчик нажатия Enter
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.validateInput();
                input.blur();
            }
        });
    }

    private decrementQuantity(): void {
        if (!this.elements) return;

        const currentValue = parseInt(this.elements.input.value) || 1;
        const newValue = Math.max(1, currentValue - 1);
        
        this.updateQuantity(newValue);
    }

    private incrementQuantity(): void {
        if (!this.elements) return;

        const currentValue = parseInt(this.elements.input.value) || 1;
        const newValue = currentValue + 1;
        
        this.updateQuantity(newValue);
    }

    private handleInputChange(event: Event): void {
        const target = event.target as HTMLInputElement;
        const value = target.value;

        // Разрешаем только цифры
        if (!/^\d*$/.test(value)) {
            target.value = value.replace(/\D/g, '');
        }
    }

    private validateInput(): void {
        if (!this.elements) return;

        const { input } = this.elements;
        const value = parseInt(input.value) || 1;
        const validValue = Math.max(1, value);

        if (value !== validValue) {
            this.updateQuantity(validValue);
        }
    }

    private updateQuantity(quantity: number): void {
        if (!this.elements) return;

        const { input, minusBtn } = this.elements;

        // Обновляем значение в поле ввода
        input.value = quantity.toString();
        input.dataset.quantity = quantity.toString();

        // Обновляем состояние кнопки минус
        minusBtn.disabled = quantity <= 1;

        // Обновляем отображение цены
        this.updatePriceDisplay(quantity);

        // Обновляем информацию о количестве
        this.updateQuantityInfo(quantity);
    }

    private updatePriceDisplay(quantity: number): void {
        if (!this.elements || !this.elements.priceDisplay || this.elements.unitPrice <= 0) return;

        const { unitPrice, priceDisplay } = this.elements;
        const totalPrice = unitPrice * quantity;
        
        // Форматируем цену с разделителями тысяч
        const formattedPrice = totalPrice.toLocaleString('ru-RU', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });

        priceDisplay.textContent = `${formattedPrice} ₽`;
    }

    private updateQuantityInfo(quantity: number): void {
        if (!this.elements) return;

        const quantityInfo = this.elements.container.querySelector('.quantity__info');
        if (!quantityInfo || this.elements.unitPrice <= 0) return;

        const unitElement = quantityInfo.querySelector('span');
        const unit = unitElement ? unitElement.textContent : 'шт.';
        
        const formattedUnitPrice = this.elements.unitPrice.toLocaleString('ru-RU', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });

        quantityInfo.innerHTML = `<span>${unit}</span> × ${formattedUnitPrice} ₽`;
    }

    /**
     * Получить текущее количество
     */
    public getCurrentQuantity(): number {
        if (!this.elements) return 1;
        return parseInt(this.elements.input.value) || 1;
    }

    /**
     * Установить количество программно
     */
    public setQuantity(quantity: number): void {
        const validQuantity = Math.max(1, Math.floor(quantity));
        this.updateQuantity(validQuantity);
    }
}

// Инициализация при загрузке DOM
document.addEventListener('DOMContentLoaded', () => {
    // Проверяем, что мы на странице товара
    const isProductPage = document.querySelector('article.product[data-product-id]') ||
                          document.querySelector('.purchase__quantity') ||
                          document.querySelector('.product__content');
    
    if (isProductPage) {
        new ProductQuantity();
    }
});

// Экспорт для использования в других модулях
export { ProductQuantity };
