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
        <button class="product-tabs__header-btn product-tabs__header-btn--active" data-tab="characteristics">
            <span class="product-tabs__header-btn-text">Характеристики и документация</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="related">
            <span class="product-tabs__header-btn-text">Аналогичные товары</span>
        </button>
        <button class="product-tabs__header-btn" data-tab="accessories">
            <span class="product-tabs__header-btn-text">Сопутствующие товары</span>
        </button>
    </div>

    <div class="product-tabs__content">
        <!-- Характеристики и документация -->
        <div class="product-tabs__content-item product-tabs__content-item--active" data-tab-content="characteristics">
            <div class="characteristics-layout">
                <!-- Левая колонка - Документация и карточка доставки -->
                <div class="characteristics-layout__sidebar">
                    <!-- Техническая документация -->
                    @if(!empty($productDocuments))
                        <div class="technical-documentation">
                            <h3 class="technical-documentation__title">Техническая документация</h3>
                            <div class="technical-documentation__list">
                                @if(is_array($productDocuments))
                                    @foreach($productDocuments as $document)
                                        <div class="technical-documentation__item">
                                            <div class="technical-documentation__row">
                                                <div class="technical-documentation__icon">
                                                    <img src="/assets/icons/ui/pdf-file.svg" alt="Документация" class="technical-documentation__img">
                                                </div>
                                                <div class="technical-documentation__content">
                                                    <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($document['url'] ?? $document['file'] ?? '') ?: '#' }}" 
                                                       target="_blank" 
                                                       class="technical-documentation__link">
                                                        {{ $document['name'] ?? 'Техническая документация для товара' }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="technical-documentation__item">
                                        <div class="technical-documentation__row">
                                            <div class="technical-documentation__icon">
                                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <g clip-path="url(#clip0_1022_9952_2)">
                                                        <mask id="mask0_1022_9952_2" style="mask-type:luminance" maskUnits="userSpaceOnUse" x="0" y="0" width="16" height="16">
                                                            <path d="M0 0H16V16H0V0Z" fill="white"/>
                                                        </mask>
                                                        <g mask="url(#mask0_1022_9952_2)">
                                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M5.33333 3.33333H10.53C11.2733 3.33333 11.5427 3.41067 11.814 3.556C12.0853 3.70133 12.2987 3.91467 12.444 4.186C12.5893 4.45733 12.6667 4.72667 12.6667 5.47V10.6667C12.6667 10.8435 12.7369 11.013 12.8619 11.1381C12.987 11.2631 13.1565 11.3333 13.3333 11.3333C13.5101 11.3333 13.6797 11.2631 13.8047 11.1381C13.9298 11.013 14 10.8435 14 10.6667V5.41867C14 4.23 13.876 3.79867 13.644 3.364C13.4167 2.93454 13.0655 2.58334 12.636 2.356C12.2013 2.124 11.77 2 10.5813 2H5.33333C5.15652 2 4.98695 2.07024 4.86193 2.19526C4.7369 2.32029 4.66667 2.48986 4.66667 2.66667C4.66667 2.84348 4.7369 3.01305 4.86193 3.13807C4.98695 3.2631 5.15652 3.33333 5.33333 3.33333ZM10.4807 4.88933C10.2093 4.744 9.94 4.66667 9.19667 4.66667H4.13667C3.39333 4.66667 3.124 4.744 2.85267 4.88933C2.58426 5.03142 2.36476 5.25092 2.22267 5.51933C2.07733 5.79067 2 6.06 2 6.80333V11.8633C2 12.606 2.07733 12.876 2.22267 13.1473C2.368 13.4187 2.58133 13.632 2.85267 13.7773C3.124 13.9227 3.39333 14 4.13667 14H9.19667C9.93933 14 10.2093 13.9227 10.4807 13.7773C10.752 13.632 10.9653 13.4187 11.1107 13.1473C11.256 12.876 11.3333 12.6067 11.3333 11.8633V6.80333C11.3333 6.06 11.256 5.79067 11.1107 5.51933C10.9686 5.25092 10.7491 5.03142 10.4807 4.88933Z" fill="#222222"/>
                                                        </g>
                                                    </g>
                                                    <defs>
                                                        <clipPath id="clip0_1022_9952_2">
                                                            <rect width="16" height="16" fill="white"/>
                                                        </clipPath>
                                                    </defs>
                                                </svg>
                                            </div>
                                            <div class="technical-documentation__content">
                                                <a href="{{ \App\Domain\Products\Domain\Entities\ProductImage::generateFileUrl($productDocuments) ?: '#' }}" 
                                                   target="_blank" 
                                                   class="technical-documentation__link">
                                                    Техническая документация для товара
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Vue компонент карточки доставки -->
                    <div data-vue-component="DeliveryCard"></div>
                </div>

                <!-- Правая колонка - Описание и характеристики -->
                <div class="characteristics-layout__main">
                    <!-- Описание -->
                    <div class="product-description">
                        <h2 class="product-description__title">Описание</h2>
                        <div class="product-description__content" id="product-description-content">
                            {!! $productDescription ?? '' !!}
            </div>
        </div>

        <!-- Характеристики -->
                    <div class="product-characteristics">
                        <h2 class="product-characteristics__title">Характеристики</h2>
            
            @if(!empty($attributeGroups ?? []))
                    @foreach($attributeGroups as $group)
                        @if(isset($group['name']) && $group['name'] !== 'Шапка')
                                    <div class="characteristics-group">
                                        <h3 class="characteristics-group__title">{{ $group['name'] ?? '' }}</h3>
                                        <div class="characteristics-grid">
                                    @if(isset($group['attributes']) && is_array($group['attributes']))
                                                @foreach(array_chunk($group['attributes'], 3) as $attributeRow)
                                                    <div class="characteristics-row">
                                                        @foreach($attributeRow as $attribute)
                                                            <div class="characteristics-item">
                                                                <dt class="characteristics-item__term">{{ $attribute['name'] ?? '' }}</dt>
                                                                <dd class="characteristics-item__definition
                                                                    @if(in_array(mb_strtolower($attribute['name'] ?? ''), ['производитель', 'серия товара', 'серия']))
                                                                        characteristics-item__definition--link
                                                                    @endif">
                                                    {{ implode(', ', $attribute['values'] ?? []) }}
                                                </dd>
                                                            </div>
                                                        @endforeach
                                            </div>
                                        @endforeach
                                    @endif
                                        </div>
                            </div>
                        @endif
                    @endforeach
                        @endif
                    </div>


                </div>
                </div>
        </div>

        <!-- Аналогичные товары -->
        <div class="product-tabs__content-item" data-tab-content="related">
            <h2 class="product-tabs__content-item-title">Аналогичные товары</h2>
            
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
                        Аналогичные товары для данного продукта находятся в разработке.
                    </p>
                </div>
            @endif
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
