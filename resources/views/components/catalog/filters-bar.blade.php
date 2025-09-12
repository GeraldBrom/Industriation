{{-- 
    Компонент фильтров каталога
    
    @param array $filters - массив фильтров
    @param string $categorySlug - slug категории (опционально)
--}}

@props(['filters' => [], 'categorySlug' => null])

<div class="catalog-filters">
    <div class="catalog-filters__container">
        {{-- Первая группа фильтров - до производителя включительно --}}
        <div class="catalog-filters__buttons catalog-filters__buttons--1">
            @foreach($filters as $filter)
                {{-- Временно отключено, так как у нас нет других видов сортировки --}}
                @if(0 && $filter['type'] === 'sort')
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

                @endif
                @if($filter['type'] === 'all_filters')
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

                @elseif(0 && $filter['type'] === 'price')
                    {{-- Цена (disabled пока) --}}
                    {{-- Временно отключено --}}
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
                    <div class="catalog-filters__dropdown catalog-filters__dropdown--manufacturer">
                        <button 
                            type="button" 
                            class="catalog-filters__button catalog-filters__button--dropdown catalog-filters__button--manufacturer {{ $filter['is_active'] ? 'active' : '' }}"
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

                @elseif($filter['type'] === 'sort' || 
                        $filter['type'] === 'all_filters' || 
                        $filter['type'] === 'category' || 
                        $filter['type'] === 'price')
                    {{-- Эти фильтры обрабатываются в первом блоке --}}

                @endif
            @endforeach
        </div>

        {{-- Вторая группа фильтров - после производителя --}}
        <div class="catalog-filters__buttons catalog-filters__buttons--2">
            @foreach($filters as $filter)
                @if($filter['type'] === 'attribute_group' && !empty($filter['attributes']))
                    {{-- Группы атрибутов с двухколоночной структурой --}}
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
                        <div class="catalog-filters__dropdown-menu catalog-filters__dropdown-menu--attribute-groups">
                            <div class="catalog-filters__two-column-layout">
                                {{-- Левая колонка с атрибутами --}}
                                <div class="catalog-filters__attributes-list">
                                    @foreach($filter['attributes'] as $index => $attribute)
                                        <button 
                                            type="button"
                                            class="catalog-filters__attribute-item {{ $index === 0 ? 'active' : '' }}"
                                            data-attribute-filter-id="{{ $attribute['filter_id'] }}"
                                            data-attribute-slug="{{ $attribute['filter_slug'] }}"
                                        >
                                            <span class="catalog-filters__attribute-name">{{ $attribute['filter_name'] }}</span>
                                            <svg class="catalog-filters__attribute-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </button>
                                    @endforeach
                                </div>

                                {{-- Правая колонка со значениями выбранного атрибута --}}
                                <div class="catalog-filters__values-list">
                                    @foreach($filter['attributes'] as $index => $attribute)
                                        <div 
                                            class="catalog-filters__values-panel {{ $index === 0 ? 'active' : '' }}"
                                            data-attribute-filter-id="{{ $attribute['filter_id'] }}"
                                        >
                                            @foreach($attribute['values'] as $value)
                                                <label class="catalog-filters__value-item">
                                                    <input 
                                                        type="checkbox" 
                                                        name="attributes[{{ $attribute['filter_id'] }}][]" 
                                                        value="{{ $value['value_id'] }}"
                                                        data-filter-id="{{ $attribute['filter_id'] }}"
                                                        data-filter-slug="{{ $attribute['filter_slug'] }}"
                                                        data-filter-type="{{ $attribute['filter_type'] }}"
                                                        data-value-name="{{ $value['value_name'] }}"
                                                        {{ isset($value['selected']) && $value['selected'] ? 'checked' : '' }}
                                                    >
                                                    <span class="catalog-filters__value-text">{{ $value['label'] }}</span>
                                                    @if(isset($value['count']) && $value['count'] > 0)
                                                        <span class="catalog-filters__value-count">{{ $value['count'] }}</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            
                            {{-- Подвал с кнопками --}}
                            <div class="catalog-filters__panel-footer">
                                <button type="button" class="catalog-filters__clear-btn">Очистить всё</button>
                                <span class="catalog-filters__total-count">{{ $filter['selected_count'] ?? 0 }} товара</span>
                                <button type="button" class="catalog-filters__apply-btn">Применить все фильтры</button>
                            </div>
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

{{-- JavaScript логика теперь в Vue.js компоненте --}}
{{-- resources/vue/presentation/components/catalog-filters/CatalogFiltersBar.vue --}}