@props([
    'attributeGroups' => [],
    'productDescription' => '',
    'productDocuments' => null,
    'documentationFile' => '',
    'relatedProducts' => [],
    'upSellProducts' => [],
    'crossSellProducts' => []
])

<div class="product-tabs" id="product-tabs">
    <div class="product-tabs__header">
        <button class="product-tabs__header-btn product-tabs__header-btn--active" data-tab="description">
            <span class="product-tabs__header-btn-text">Описание</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="characteristics">
            <span class="product-tabs__header-btn-text">Характеристики</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="documentation">
            <span class="product-tabs__header-btn-text">Документация</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="delivery">
            <span class="product-tabs__header-btn-text">Оплата и доставка</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="accessories">
            <span class="product-tabs__header-btn-text">Сопутствующие товары</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="related">
            <span class="product-tabs__header-btn-text">Похожие товары</span>
        </button>
    </div>

    <div class="product-tabs__content">
        <!-- Описание -->
        <div class="product-tabs__content-item product-tabs__content-item--active" data-tab-content="description">
            <h2 class="product-tabs__content-item-title">Описание товара</h2>
            <div class="product-description-columns" id="product-description-columns">
                <div class="product-description-column">
                    <div class="product-description-column__content" id="product-description-left">
                        <!-- Левая колонка будет заполнена JavaScript -->
                    </div>
                </div>
                <div class="product-description-column">
                    <div class="product-description-column__content" id="product-description-right">
                        <!-- Правая колонка будет заполнена JavaScript -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Характеристики -->
        <div class="product-tabs__content-item" data-tab-content="characteristics">
            <h2 class="product-tabs__content-item-title">Технические характеристики</h2>
            
            @if(!empty($attributeGroups ?? []))
                <div class="attribute-groups">
                    @foreach($attributeGroups as $group)
                        @if(isset($group['name']) && $group['name'] !== 'Шапка')
                            <div class="attribute-group">
                                <h3 class="attribute-group__title">{{ $group['name'] ?? '' }}</h3>
                                <dl class="product-attributes">
                                    @if(isset($group['attributes']) && is_array($group['attributes']))
                                        @foreach($group['attributes'] as $attribute)
                                            <div class="product-attributes__item">
                                                <dt class="product-attributes__term">
                                                    {{ $attribute['name'] ?? '' }}
                                                </dt>
                                                <dd class="product-attributes__definition">
                                                    {{ implode(', ', $attribute['values'] ?? []) }}
                                                </dd>
                                            </div>
                                        @endforeach
                                    @endif
                                </dl>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="product-attributes" id="product-tabs-characteristics">
                    <!-- Характеристики будут загружены динамически -->
                </div>
            @endif
        </div>

        <!-- Документация -->
        <div class="product-tabs__content-item" data-tab-content="documentation">
            <h2 class="product-tabs__content-item-title">Документация</h2>
            
            @if(!empty($productDocuments) && is_array($productDocuments))
                <div class="documentation-section">
                    @foreach($productDocuments as $document)
                        <div class="documentation-item">
                            <div class="documentation-item__info">
                                <p class="documentation-item__description">
                                    {{ $document['name'] ?? 'Техническая документация для товара' }}
                                </p>
                            </div>
                            <div class="documentation-item__actions">
                                <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($document['url'] ?? $document['file'] ?? '') ?: '#' }}" target="_blank" class="documentation-item__download-btn" download>
                                    <i class="icon2-download" aria-hidden="true"></i>
                                    <span>Скачать PDF</span>
                                </a>
                                <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($document['url'] ?? $document['file'] ?? '') ?: '#' }}" target="_blank" class="documentation-item__view-btn">
                                    <i class="icon2-eye" aria-hidden="true"></i>
                                    <span>Просмотреть</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif(!empty($productDocuments) && is_string($productDocuments))
                <div class="documentation-section">
                    <div class="documentation-item">
                        <div class="documentation-item__info">
                            <p class="documentation-item__description">
                                Техническая документация для товара
                            </p>
                        </div>
                        <div class="documentation-item__actions">
                            <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($productDocuments) ?: '#' }}" target="_blank" class="documentation-item__download-btn" download>
                                <i class="icon2-download" aria-hidden="true"></i>
                                <span>Скачать PDF</span>
                            </a>
                            <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($productDocuments) ?: '#' }}" target="_blank" class="documentation-item__view-btn">
                                <i class="icon2-eye" aria-hidden="true"></i>
                                <span>Просмотреть</span>
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <div class="documentation-empty">
                    <p>Документация для данного товара не найдена.</p>
                </div>
            @endif
        </div>

        <!-- Оплата и доставка -->
        <div class="product-tabs__content-item" data-tab-content="delivery">
            <h2 class="product-tabs__content-item-title">Оплата и доставка</h2>
            
            <div class="delivery-payment-grid">
                <!-- Секция доставки -->
                <article class="delivery-payment-card delivery-card">
                    <header class="delivery-payment-card__header">
                        <h3 class="delivery-payment-card__title">
                            <i class="icon2-truck" aria-hidden="true"></i>
                            Способы доставки
                        </h3>
                    </header>

                    <div class="delivery-payment-card__content">
                        <p class="delivery-payment-card__highlight">
                            <strong>Доставка осуществляется по всей России.</strong>
                        </p>

                        <p class="delivery-payment-card__text">
                            Доступны два варианта доставки:
                        </p>

                        <ul class="delivery-payment-card__list">
                            <li class="delivery-payment-card__list-item">
                                До терминала транспортных компаний
                            </li>
                            <li class="delivery-payment-card__list-item">
                                До адреса (на склад, в офис или домой)
                            </li>
                        </ul>

                        <p class="delivery-payment-card__text">
                            Работаем с транспортными компаниями Деловые Линии, СДЭК.
                        </p>

                        <div class="delivery-payment-card__pickup">
                            <p class="delivery-payment-card__text">
                                <strong>Доступен самовывоз со склада</strong> – г. Ростов-на-Дону, ул Менжинского, д. 2М.
                            </p>
                            <p class="delivery-payment-card__text delivery-payment-card__text--small">
                                Время работы склада: с понедельника по пятницу, с 9:00 до 18:00.
                            </p>
                        </div>

                        <footer class="delivery-payment-card__footer">
                            <a href="/delivery" class="delivery-payment-card__link" title="Подробная информация о способах доставки">
                                Подробная информация о способах доставки
                            </a>
                        </footer>
                    </div>
                </article>

                <!-- Секция оплаты -->
                <article class="delivery-payment-card payment-card">
                    <header class="delivery-payment-card__header">
                        <h3 class="delivery-payment-card__title">
                            <i class="icon2-credit-card" aria-hidden="true"></i>
                            Способы оплаты
                        </h3>
                    </header>

                    <div class="delivery-payment-card__content">
                        <div class="payment-methods">
                            <div class="payment-methods__section">
                                <h4 class="payment-methods__subtitle">Для физических лиц</h4>
                                <p class="delivery-payment-card__text">
                                    Заказ можно оплатить:
                                </p>
                                <ul class="delivery-payment-card__list">
                                    <li class="delivery-payment-card__list-item">
                                        Наличными или банковской картой при самовывозе
                                    </li>
                                </ul>
                            </div>

                            <div class="payment-methods__section">
                                <h4 class="payment-methods__subtitle">Для юридических лиц</h4>
                                <p class="delivery-payment-card__text">
                                    Компании и ИП могут оплачивать заказы:
                                </p>
                                <ul class="delivery-payment-card__list">
                                    <li class="delivery-payment-card__list-item">
                                        По безналичному расчету
                                    </li>
                                    <li class="delivery-payment-card__list-item">
                                        Наличными
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <footer class="delivery-payment-card__footer">
                            <a href="/payment" class="delivery-payment-card__link" title="Подробная информация о способах оплаты">
                                Подробная информация о способах оплаты
                            </a>
                        </footer>
                    </div>
                </article>
            </div>
        </div>

        <!-- Сопутствующие товары -->
        <div class="product-tabs__content-item" data-tab-content="accessories">
            <h2 class="product-tabs__content-item-title">Сопутствующие товары</h2>
            
            @if(!empty($upSellProducts ?? []))
                <div class="products-grid" role="list">
                    @foreach($upSellProducts as $product)
                        @include('components.cards.product-card', [
                            'id' => $product['id'] ?? 0,
                            'sku' => $product['sku'] ?? '',
                            'name' => $product['name'] ?? '',
                            'price' => $product['price'] ?? 0,
                            'unit' => $product['quantity_metric'] ?? 'шт.',
                            'image' => $product['image'] ?? '',
                            'stock' => $product['quantity'] ?? 0,
                            'slug' => $product['slug'] ?? null,
                            'delivery_info' => '',
                            'showStatus' => true,
                            'isListItem' => true
                        ])
                    @endforeach
                </div>
            @elseif(!empty($crossSellProducts ?? []))
                <div class="products-grid" role="list">
                    @foreach($crossSellProducts as $product)
                        @include('components.cards.product-card', [
                            'id' => $product['id'] ?? 0,
                            'sku' => $product['sku'] ?? '',
                            'name' => $product['name'] ?? '',
                            'price' => $product['price'] ?? 0,
                            'unit' => $product['quantity_metric'] ?? 'шт.',
                            'image' => $product['image'] ?? '',
                            'stock' => $product['quantity'] ?? 0,
                            'slug' => $product['slug'] ?? null,
                            'delivery_info' => '',
                            'showStatus' => true,
                            'isListItem' => true
                        ])
                    @endforeach
                </div>
            @else
                <div class="products-empty">
                    <p class="product-tabs__content-item-text">
                        Сопутствующие товары для данного продукта находятся в разработке.
                    </p>
                </div>
            @endif
        </div>

        <!-- Похожие товары -->
        <div class="product-tabs__content-item" data-tab-content="related">
            <h2 class="product-tabs__content-item-title">Похожие товары</h2>
            
            @if(!empty($relatedProducts ?? []))
                <div class="products-grid" role="list">
                    @foreach($relatedProducts as $product)
                        @include('components.cards.product-card', [
                            'id' => $product['id'] ?? 0,
                            'sku' => $product['sku'] ?? '',
                            'name' => $product['name'] ?? '',
                            'price' => $product['price'] ?? 0,
                            'unit' => $product['quantity_metric'] ?? 'шт.',
                            'image' => $product['image'] ?? '',
                            'stock' => $product['quantity'] ?? 0,
                            'slug' => $product['slug'] ?? null,
                            'delivery_info' => '',
                            'showStatus' => true,
                            'isListItem' => true
                        ])
                    @endforeach
                </div>
            @else
                <div class="products-empty">
                    <p class="product-tabs__content-item-text">
                        Похожие товары для данного продукта находятся в разработке.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
// Передаем описание продукта из PHP в JavaScript
const productDescription = <?php echo json_encode($productDescription, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Инициализация табов
    initProductTabs();
    // Инициализация парсинга описания
    initProductDescription();
});

function initProductTabs() {
    const tabButtons = document.querySelectorAll('.product-tabs__header-btn');
    const tabContents = document.querySelectorAll('.product-tabs__content-item');

    // Обработчик клика по вкладке
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Убираем активный класс у всех кнопок и контента
            tabButtons.forEach(btn => btn.classList.remove('product-tabs__header-btn--active'));
            tabContents.forEach(content => content.classList.remove('product-tabs__content-item--active'));
            
            // Добавляем активный класс к выбранной кнопке и контенту
            this.classList.add('product-tabs__header-btn--active');
            const activeContent = document.querySelector(`[data-tab-content="${tabId}"]`);
            if (activeContent) {
                activeContent.classList.add('product-tabs__content-item--active');
            }
        });
    });
}

// Функция для парсинга описания и разделения на две колонки
function parseDescription(htmlContent) {
    if (!htmlContent) return { leftColumn: "", rightColumn: "" };

    // Создаем временный DOM элемент для парсинга HTML
    const tempDiv = document.createElement("div");
    tempDiv.innerHTML = htmlContent;

    // Находим все заголовки h3
    const h3Elements = tempDiv.querySelectorAll("h3");

    if (h3Elements.length === 0) {
        // Если нет заголовков h3, возвращаем весь контент в левую колонку
        return { leftColumn: htmlContent, rightColumn: "" };
    }

    // Разделяем контент на две части
    let leftColumn = "";
    let rightColumn = "";

    if (h3Elements.length >= 2) {
        // Если есть минимум 2 заголовка h3, разделяем по второму
        const secondH3 = h3Elements[1];
        const beforeSecondH3 = htmlContent.substring(
            0,
            htmlContent.indexOf(secondH3.outerHTML)
        );
        leftColumn = beforeSecondH3.trim();

        // Все остальное (начиная со второго h3) идет в правую колонку
        rightColumn = htmlContent.substring(
            htmlContent.indexOf(secondH3.outerHTML)
        );
    } else {
        // Если только один заголовок h3, разделяем по нему
        const firstH3 = h3Elements[0];
        const beforeFirstH3 = htmlContent.substring(
            0,
            htmlContent.indexOf(firstH3.outerHTML)
        );
        leftColumn = beforeFirstH3.trim();

        // Все остальное (начиная с первого h3) идет в правую колонку
        rightColumn = htmlContent.substring(
            htmlContent.indexOf(firstH3.outerHTML)
        );
    }

    return { leftColumn, rightColumn };
}

// Инициализация парсинга описания продукта
function initProductDescription() {
    const descriptionContainer = document.getElementById('product-description-columns');
    if (!descriptionContainer) {
        return;
    }
    
    if (!productDescription) {
        return;
    }

    // Получаем разделенное описание
    const descriptionParts = parseDescription(productDescription);
    
    // Заполняем колонки
    const leftColumn = document.getElementById('product-description-left');
    const rightColumn = document.getElementById('product-description-right');
    
    if (leftColumn) {
        leftColumn.innerHTML = descriptionParts.leftColumn;
    }
    
    if (rightColumn) {
        rightColumn.innerHTML = descriptionParts.rightColumn;
    }
}

// Функция для переключения вкладки извне
function switchProductTab(tabName) {
    console.log('Switching to tab:', tabName);
    
    const tabButton = document.querySelector(`[data-tab="${tabName}"]`);
    if (tabButton) {
        tabButton.click();
        
        // Прокручиваем к табам
        const tabsElement = document.querySelector('.product-tabs');
        if (tabsElement) {
            tabsElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}
</script>
@endpush
