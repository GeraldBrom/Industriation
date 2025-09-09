{{-- 
    Компонент фильтров каталога
    
    @param array $filters - массив фильтров
    @param string $categorySlug - slug категории (опционально)
--}}

@props(['filters' => [], 'categorySlug' => null])

<div class="catalog-filters">
    <div class="catalog-filters__container">
        <div class="catalog-filters__buttons">
            @foreach($filters as $filter)
                @if($filter['type'] === 'sort')
                    {{-- Кнопка "По популярности" --}}
                    <button 
                        type="button" 
                        class="catalog-filters__button catalog-filters__button--sort {{ $filter['is_active'] ? 'active' : '' }}"
                        data-filter-type="{{ $filter['type'] }}"
                        data-filter-slug="{{ $filter['slug'] }}"
                    >
                        <img src="/assets/icons/catalog/filters/up-down-arrows.svg" class="catalog-filters__button-icon" alt="Сортировка" width="12" height="10">
                        <span class="catalog-filters__button-text">{{ $filter['name'] }}</span>
                        <img src="/assets/icons/catalog/filters/arrow-v-down.svg" class="catalog-filters__down-icon" alt="Раскрыть" width="16" height="16">
                    </button>

                @elseif($filter['type'] === 'all_filters')
                    {{-- Кнопка "Все фильтры" --}}
                    <button 
                        type="button" 
                        class="catalog-filters__button catalog-filters__button--all-filters {{ $filter['is_active'] ? 'active' : '' }}"
                        data-filter-type="{{ $filter['type'] }}"
                        data-filter-slug="{{ $filter['slug'] }}"
                    >
                        <img src="/assets/icons/catalog/filters/gear.svg" alt="Все фильтры" class="catalog-filters__button-icon" width="12.67" height="13.33">
                        <span class="catalog-filters__button-text">{{ $filter['name'] }}</span>
                    </button>

                @elseif($filter['type'] === 'category' && !empty($filter['options']))
                    {{-- Категории-сестры --}}
                    <div class="catalog-filters__dropdown">
                        <button 
                            type="button" 
                            class="catalog-filters__button catalog-filters__button--dropdown {{ $filter['is_active'] ? 'active' : '' }}"
                            data-filter-type="{{ $filter['type'] }}"
                            data-filter-slug="{{ $filter['slug'] }}"
                        >
                            <img src="/assets/icons/catalog/filters/catalog.svg" class="catalog-filters__button-icon" alt="Категории" width="13.3" height="13.3">
                            <span class="catalog-filters__button-text">
                                {{ $filter['name'] }}
                                @if(isset($filter['active_count']) && $filter['active_count'] > 0)
                                    <span class="catalog-filters__count">({{ $filter['active_count'] }})</span>
                                @endif
                            </span>
                            <img src="/assets/icons/catalog/filters/arrow-v-down.svg" class="catalog-filters__down-icon" alt="Раскрыть" width="16" height="16">
                        </button>
                        <div class="catalog-filters__dropdown-menu">
                            @foreach($filter['options'] as $option)
                                <a 
                                    href="{{ $option['url'] }}" 
                                    class="catalog-filters__dropdown-item"
                                    data-category-id="{{ $option['id'] }}"
                                >
                                    {{ $option['name'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                @elseif($filter['type'] === 'price')
                    {{-- Цена (disabled пока) --}}
                    <button 
                        type="button" 
                        class="catalog-filters__button catalog-filters__button--price {{ $filter['disabled'] ?? false ? 'disabled' : '' }}"
                        data-filter-type="{{ $filter['type'] }}"
                        data-filter-slug="{{ $filter['slug'] }}"
                        {{ ($filter['disabled'] ?? false) ? 'disabled' : '' }}
                    >
                        <span class="catalog-filters__button-text">{{ $filter['name'] }}, ₽</span>
                        @if($filter['disabled'] ?? false)
                            <small class="catalog-filters__button-soon">(скоро)</small>
                        @endif
                    </button>

                @elseif($filter['type'] === 'manufacturer' && !empty($filter['options']))
                    {{-- Производители --}}
                    <div class="catalog-filters__dropdown">
                        <button 
                            type="button" 
                            class="catalog-filters__button catalog-filters__button--dropdown {{ $filter['is_active'] ? 'active' : '' }}"
                            data-filter-type="{{ $filter['type'] }}"
                            data-filter-slug="{{ $filter['slug'] }}"
                        >
                            <span class="catalog-filters__button-text">
                                {{ $filter['name'] }}
                                @if(isset($filter['active_count']) && $filter['active_count'] > 0)
                                    <span class="catalog-filters__count">({{ $filter['active_count'] }})</span>
                                @endif
                            </span>
                            <svg class="catalog-filters__button-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M7 10L12 15L17 10H7Z" fill="currentColor"/>
                            </svg>
                        </button>
                        <div class="catalog-filters__dropdown-menu">
                            @foreach($filter['options'] as $option)
                                <label class="catalog-filters__dropdown-item catalog-filters__dropdown-item--checkbox">
                                    <input 
                                        type="checkbox" 
                                        name="manufacturers[]" 
                                        value="{{ $option['id'] }}"
                                        data-manufacturer-slug="{{ $option['slug'] }}"
                                        {{ isset($option['selected']) && $option['selected'] ? 'checked' : '' }}
                                    >
                                    <span class="catalog-filters__checkbox-text">
                                        {{ $option['name'] }}
                                        @if(isset($option['products_count']) && $option['products_count'] > 0)
                                            <span class="catalog-filters__count">({{ $option['products_count'] }})</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                @elseif($filter['type'] === 'attribute_group' && !empty($filter['options']))
                    {{-- Группы атрибутов --}}
                    <div class="catalog-filters__dropdown">
                        <button 
                            type="button" 
                            class="catalog-filters__button catalog-filters__button--dropdown {{ $filter['is_active'] ? 'active' : '' }}"
                            data-filter-type="{{ $filter['type'] }}"
                            data-filter-slug="{{ $filter['slug'] }}"
                            data-attribute-group-id="{{ $filter['attribute_group_id'] ?? $filter['id'] }}"
                        >
                            <span class="catalog-filters__button-text">
                                {{ $filter['name'] }}
                                @if(isset($filter['selected_count']) && $filter['selected_count'] > 0)
                                    <span class="catalog-filters__count">({{ $filter['selected_count'] }})</span>
                                @endif
                            </span>
                            <svg class="catalog-filters__button-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M7 10L12 15L17 10H7Z" fill="currentColor"/>
                            </svg>
                        </button>
                        <div class="catalog-filters__dropdown-menu catalog-filters__dropdown-menu--attribute-values">
                            @foreach($filter['options'] as $option)
                                <label class="catalog-filters__dropdown-item catalog-filters__dropdown-item--checkbox catalog-filters__attribute-value">
                                    <input 
                                        type="checkbox" 
                                        name="attributes[{{ $option['filter_id'] }}][]" 
                                        value="{{ $option['value_id'] }}"
                                        data-filter-id="{{ $option['filter_id'] }}"
                                        data-filter-slug="{{ $option['filter_slug'] }}"
                                        data-filter-type="{{ $option['filter_type'] }}"
                                        data-value-name="{{ $option['value_name'] }}"
                                        {{ isset($option['selected']) && $option['selected'] ? 'checked' : '' }}
                                    >
                                    <span class="catalog-filters__checkbox-text">
                                        {{ $option['label'] }}
                                        @if(isset($option['count']) && $option['count'] > 0)
                                            <span class="catalog-filters__count">({{ $option['count'] }})</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</div>

{{-- Скрытая форма для отправки фильтров --}}
<form id="catalog-filters-form" method="GET" style="display: none;">
    <input type="hidden" name="filters" id="catalog-filters-input">
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const filtersBar = document.querySelector('.catalog-filters');
    const form = document.getElementById('catalog-filters-form');
    const filtersInput = document.getElementById('catalog-filters-input');
    let activeFilters = {};

    if (!filtersBar) return;

    // Обработчики для всех кнопок и элементов фильтров
    filtersBar.addEventListener('click', function(e) {
        e.preventDefault();
        
        const button = e.target.closest('.catalog-filters__button');
        const dropdownItem = e.target.closest('.catalog-filters__dropdown-item');
        
        if (button && !button.disabled) {
            handleFilterButton(button);
        }
        
        if (dropdownItem && !dropdownItem.matches('label')) {
            handleDropdownItem(dropdownItem);
        }
    });

    // Обработчики для чекбоксов
    filtersBar.addEventListener('change', function(e) {
        if (e.target.type === 'checkbox') {
            handleCheckboxChange(e.target);
        }
    });

    function handleFilterButton(button) {
        const filterType = button.dataset.filterType;
        const dropdown = button.closest('.catalog-filters__dropdown');
        
        if (dropdown) {
            // Переключаем видимость dropdown
            dropdown.classList.toggle('active');
            // Закрываем другие dropdown
            document.querySelectorAll('.catalog-filters__dropdown.active').forEach(function(activeDropdown) {
                if (activeDropdown !== dropdown) {
                    activeDropdown.classList.remove('active');
                }
            });
        } else {
            // Простая кнопка без dropdown
            if (filterType === 'sort') {
                handleSortFilter(button);
            } else if (filterType === 'all_filters') {
                handleAllFiltersToggle(button);
            }
        }
    }

    function handleSortFilter(button) {
        // Убираем активность с других кнопок сортировки
        document.querySelectorAll('.catalog-filters__button--sort.active').forEach(function(activeButton) {
            activeButton.classList.remove('active');
        });
        
        // Активируем текущую кнопку
        button.classList.add('active');
        
        // Добавляем в активные фильтры
        activeFilters.sort = button.dataset.filterSlug;
        
        // Применяем фильтры
        applyFilters();
    }

    function handleAllFiltersToggle(button) {
        button.classList.toggle('active');
        // Здесь можно добавить логику для показа/скрытия всех фильтров
    }

    function handleDropdownItem(item) {
        const categoryId = item.dataset.categoryId;
        if (categoryId) {
            // Переход к категории
            window.location.href = item.href;
        }
    }

    function handleCheckboxChange(checkbox) {
        const filterName = checkbox.name;
        const filterValue = checkbox.value;
        
        if (!activeFilters[filterName]) {
            activeFilters[filterName] = [];
        }
        
        if (checkbox.checked) {
            if (!activeFilters[filterName].includes(filterValue)) {
                activeFilters[filterName].push(filterValue);
            }
        } else {
            activeFilters[filterName] = activeFilters[filterName].filter(function(value) {
                return value !== filterValue;
            });
            
            if (activeFilters[filterName].length === 0) {
                delete activeFilters[filterName];
            }
        }
        
        // Применяем фильтры с задержкой
        clearTimeout(window.filtersTimeout);
        window.filtersTimeout = setTimeout(applyFilters, 500);
    }

    function applyFilters() {
        filtersInput.value = JSON.stringify(activeFilters);
        
        // Можно либо отправить форму, либо сделать AJAX запрос
        // form.submit();
        
        // Или AJAX запрос для обновления товаров
        console.log('Применение фильтров:', activeFilters);
        
        // TODO: Реализовать AJAX обновление списка товаров
    }

    // Закрытие dropdown при клике вне
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.catalog-filters__dropdown')) {
            document.querySelectorAll('.catalog-filters__dropdown.active').forEach(function(dropdown) {
                dropdown.classList.remove('active');
            });
        }
    });
});
</script>
@endpush