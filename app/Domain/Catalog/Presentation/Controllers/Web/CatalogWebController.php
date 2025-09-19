<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers\Web;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\ProductCacheService;
use App\Domain\Products\Application\Services\ProductService;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductAttributeGroup;
use App\Models\Manufacturer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CatalogWebController extends Controller
{
    public function __construct(
        private CategoryService $categoryService,
        private ProductService $productService,
        private CategoryCacheService $categoryCacheService,
        private ProductCacheService $productCacheService
    ) {}

    /**
     * Главная страница каталога
     */
    public function index(Request $request): View
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог'],
        ];

        // Используем доменный сервис для получения корневых категорий
        $rootCategories = $this->categoryService->getRootCategories();

        // Получаем фильтры для главной страницы каталога
        $filters = $this->buildFiltersData(null, $request);

        return view('pages.catalog.catalog-page', [
            'pageTitle' => 'Каталог товаров',
            'pageDescription' => 'Каталог промышленного оборудования - выберите категорию товаров для просмотра',
            'breadcrumbs' => $breadcrumbs,
            'childCategories' => $rootCategories,
            'filters' => $filters,
        ]);
    }

    /**
     * Страница категории по slug
     */
    public function category(string $slug, Request $request): View|JsonResponse
    {
        // Используем доменный сервис для поиска категории
        $category = $this->categoryService->getCategoryBySlug($slug);

        if (! $category) {
            abort(404, 'Категория не найдена');
        }

        $breadcrumbs = $this->buildCategoryBreadcrumbs($category);

        // Получаем дочерние категории через доменный сервис
        $childCategories = $this->categoryService->getChildCategories($category->getId()->getValue());

        // Получаем товары категории (всегда показываем товары)
        $products = collect();
        // Всегда показываем товары текущей категории и всех дочерних категорий

        // Получаем ID текущей категории и всех её дочерних категорий (используем кэш)
        $categoryIds = array_merge(
            [$category->getId()->getValue()],
            $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
        );

        // Получаем выбранные фильтры из запроса
        $selectedFilters = $this->parseSelectedFilters($request);
        
        // Используем кэшированную версию запроса товаров с учетом фильтров
        $currentPage = $request->get('page', 1);
        $cachedResult = $this->productCacheService->getProductsByCategoriesWithFilters($categoryIds, $selectedFilters, (int) $currentPage, 40);
        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $cachedResult['data'],
            $cachedResult['pagination']['total'] ?? 0,
            $cachedResult['pagination']['per_page'],
            $cachedResult['pagination']['current_page'],
            ['path' => request()->url(), 'pageName' => 'page']
        );

        // Получаем фильтры для категории
        $filters = $this->buildFiltersData($category, $request);

        // Если это AJAX запрос, возвращаем полную HTML структуру с компонентами
        if ($request->ajax()) {
            $html = $this->buildProductsHtmlWithComponents($products, $filters);

            return response()->json([
                'html' => $html,
                'hasMorePages' => $products->hasMorePages(),
                'currentPage' => $products->currentPage(),
                'total' => $products->total(),
            ]);
        }

        return view('pages.catalog.catalog-page', [
            'pageTitle' => $category->getName(),
            'pageDescription' => $category->getDescription() ?? "Товары категории {$category->getName()}",
            'breadcrumbs' => $breadcrumbs,
            'category' => $category,
            'childCategories' => $childCategories,
            'products' => $products,
            'pagination' => $products->isEmpty() ? null : $products,
            'filters' => $filters,
        ]);
    }

    /**
     * Поиск по каталогу
     */
    public function search(Request $request): View|JsonResponse
    {
        $query = $request->get('q', '');
        $categoryId = $request->get('category_id');

        $breadcrumbs = [
            // ['label' => 'Главная', 'url' => route('home')],
            // ['label' => 'Каталог', 'url' => route('catalog.index')],
            ['label' => 'Поиск: '.$query],
        ];

        // Поиск категорий через доменный сервис
        $categories = Category::active()
            ->where('name', 'like', "%{$query}%")
            ->ordered()
            ->limit(10)
            ->get();

        // Используем кэшированный поиск товаров
        $currentPage = $request->get('page', 1);
        $cachedResult = $this->productCacheService->searchProducts($query, $categoryId ? (int) $categoryId : null, (int) $currentPage, 40);
        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $cachedResult['data'],
            $cachedResult['pagination']['total'] ?? 0,
            $cachedResult['pagination']['per_page'],
            $cachedResult['pagination']['current_page'],
            ['path' => request()->url(), 'pageName' => 'page']
        );

        // Получаем информацию о лимите поиска
        $hasMoreResults = $cachedResult['has_more_results'] ?? false;
        $actualTotal = $cachedResult['actual_total'] ?? ($cachedResult['pagination']['total'] ?? 0);
        $searchLimit = $cachedResult['search_limit'] ?? config('search.results.max_results_limit', 1000);

        // Если это AJAX запрос, возвращаем только HTML товаров
        if ($request->ajax()) {
            $html = '';
            foreach ($products as $product) {
                $images = $this->prepareProductImages($product);
                
                $html .= view('components.cards.product-card', [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'price' => $product->price ?? 0,
                    'unit' => 'шт.',
                    'image' => $images[0], // Основное изображение для обратной совместимости
                    'images' => $images, // Массив всех изображений для галереи
                    'stock' => $product->quantity ?? 0,
                    'showStatus' => true,
                    'delivery_info' => $product->quantity_days ? 'Поставка '.$product->quantity_days.' дн.' : '',
                    'slug' => $product->slug,
                ])->render();
            }

            return response()->json([
                'html' => $html,
                'hasMorePages' => $products->hasMorePages(),
                'currentPage' => $products->currentPage(),
                'total' => $products->total(),
            ]);
        }

        return view('pages.catalog.search', [
            'pageTitle' => 'Поиск: '.$query,
            'pageDescription' => "Результаты поиска по запросу \"{$query}\"",
            'breadcrumbs' => $breadcrumbs,
            'query' => $query,
            'categories' => $categories,
            'products' => $products,
            'pagination' => $products,
            'hasMoreResults' => $hasMoreResults,
            'actualTotal' => $actualTotal,
            'searchLimit' => $searchLimit,
        ]);
    }

    /**
     * Построение хлебных крошек для категории
     */
    private function buildCategoryBreadcrumbs($category): array
    {
        $breadcrumbs = [
            // ['label' => 'Главная', 'url' => route('home')],
            // ['label' => 'Каталог', 'url' => route('catalog.index')],
        ];

        // Получаем путь от корня до текущей категории через доменный сервис
        $path = $this->categoryService->getCategoryPath($category->getId()->getValue());

        foreach ($path as $index => $pathCategory) {
            $isLast = $index === count($path) - 1;

            $breadcrumb = ['label' => $pathCategory->getName()];

            if (! $isLast) {
                $breadcrumb['url'] = url($pathCategory->getSlug()->getValue());
            }

            $breadcrumbs[] = $breadcrumb;
        }

        return $breadcrumbs;
    }

    /**
     * Получение ID категории и всех её дочерних категорий (рекурсивно)
     * Оптимизированная версия с одним запросом
     */
    private function getAllCategoryIds(int $categoryId): array
    {
        // Используем CTE (Common Table Expression) для получения всех дочерних категорий одним запросом
        $categories = DB::select('
            WITH RECURSIVE category_tree AS (
                SELECT id, parent_id, name
                FROM categories 
                WHERE id = ? AND is_active = 1
                
                UNION ALL
                
                SELECT c.id, c.parent_id, c.name
                FROM categories c
                INNER JOIN category_tree ct ON c.parent_id = ct.id
                WHERE c.is_active = 1
            )
            SELECT id FROM category_tree
        ', [$categoryId]);

        return array_map(fn($cat) => (int) $cat->id, $categories);
    }

    /**
     * Подготовка изображений продукта для галереи
     */
    private function prepareProductImages($product): array
    {
        $images = [];
        
        // Добавляем главное изображение
        if (!empty($product->main_image)) {
            $images[] = $this->generateOptimizedImageUrl($product->main_image);
        }
        
        // Если нет изображений, используем заглушку
        if (empty($images)) {
            $images = [$this->generateOptimizedImageUrl(null)];
        }
        
        return $images;
    }

    /**
     * Оптимизированная генерация URL изображений с кэшированием базового URL
     */
    private function generateOptimizedImageUrl(?string $imagePath): string
    {
        static $baseUrl = null;
        
        if ($baseUrl === null) {
            $baseUrl = rtrim(env('IMAGES_BASE_URL', config('app.url').'/storage'), '/');
        }

        if (empty($imagePath)) {
            return $baseUrl.'/assets/images/product-placeholder.jpg';
        }

        // Если путь уже содержит полный URL, возвращаем как есть
        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }

        return $baseUrl.'/'.ltrim($imagePath, '/');
    }

    /**
     * Генерирует HTML товаров с компонентами между ними (для AJAX запросов)
     */
    private function buildProductsHtmlWithComponents($products, array $filters = []): string
    {
        if (count($products) === 0) {
            $hasFilters = count($filters) > 0;
            $emptyHtml = '<div class="catalog-page__empty">
                <div class="catalog-page__empty-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 7V17C3 18.1046 3.89543 19 5 19H19C20.1046 19 21 18.1046 21 17V7M3 7L12 2L21 7M3 7L12 13L21 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <h3 class="catalog-page__empty-title">Раздел пуст</h3>
                <p class="catalog-page__empty-description">';

            if ($hasFilters) {
                $emptyHtml .= 'Товары с такими фильтрами не найдены. Попробуйте изменить параметры поиска.';
            } else {
                $emptyHtml .= 'В данном разделе каталога пока нет товаров или подкатегорий.';
            }

            $emptyHtml .= '</p>';

            if ($hasFilters) {
                $emptyHtml .= '<button class="catalog-page__empty-link catalog-page__clear-filters" onclick="window.location.href = window.location.pathname">
                    Очистить фильтры
                </button>';
            } else {
                $emptyHtml .= '<a href="' . route('home') . '" class="catalog-page__empty-link">
                    Вернуться на главную
                </a>';
            }

            $emptyHtml .= '</div>';

            return $emptyHtml;
        }

        $html = '';
        $productCount = count($products);
        
        // Начинаем с первого контейнера сетки
        $html .= '<div class="catalog-products-grid" id="products-grid">';
        
        foreach ($products as $index => $product) {
            $images = $this->prepareProductImages($product);
            
            // Генерируем карточку товара
            $html .= view('components.cards.product-card', [
                'id' => $product->id,
                'sku' => $product->sku,
                'slug' => $product->slug,
                'name' => $product->name,
                'price' => $product->price ?? 0,
                'unit' => 'шт.',
                'image' => $images[0],
                'images' => $images,
                'stock' => $product->quantity ?? 0,
                'showStatus' => true,
                'delivery_info' => $product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : '',
            ])->render();
            
            // После 10-го товара (индекс 9) - добавляем компонент "Связаться с менеджером"
            if ($index === 9 && $productCount > 10) {
                $html .= '</div>'; // Закрываем первый контейнер
                
                // Компонент "Связаться с менеджером"
                $html .= '<div id="call-us-catalog-container">';
                $html .= view('components.ui.call-us-catalog')->render();
                $html .= '</div>';
                
                // Начинаем второй контейнер
                $html .= '<div class="catalog-products-grid" id="products-grid-continued">';
            }
            
            // После 20-го товара (индекс 19) - добавляем компонент "Наши преимущества"
            if ($index === 19 && $productCount > 20) {
                $html .= '</div>'; // Закрываем второй контейнер
                
                // Компонент "Наши преимущества"
                $html .= '<div id="our-features-catalog-container">';
                $html .= view('components.ui.our-features-catalog')->render();
                $html .= '</div>';
                
                // Начинаем третий контейнер
                $html .= '<div class="catalog-products-grid" id="products-grid-continued-2">';
            }
        }
        
        // Закрываем последний открытый контейнер
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Построение данных фильтров
     */
    private function buildFiltersData($category = null, ?Request $request = null): array
    {
        $filters = [];

        // Анализируем текущие выбранные фильтры из запроса
        $selectedFilters = $this->parseSelectedFilters($request);

        // Основные кнопки фильтров
        $filters[] = [
            'type' => 'sort',
            'name' => 'По популярности',
            'slug' => 'popularity',
            'is_active' => false,
            'options' => []
        ];

        // todo не успели реализовать к релизу
        $filters[] = [
            'type' => 'all_filters',
            'name' => 'Все фильтры',
            'slug' => 'all_filters',
            'is_active' => false,
            'options' => [],
            'disabled' => true
        ];

        // Категории-сестры (если есть текущая категория)
        if ($category && $category->hasParent()) {
            $siblingCategories = $this->getSiblingCategories($category);
            if (!empty($siblingCategories)) {
                $filters[] = [
                    'type' => 'category',
                    'name' => $category->getName(),
                    'slug' => 'categories',
                    'is_active' => false,
                    'options' => $siblingCategories
                ];
            }
        }

        // Цена (пока не реализуем)
        $filters[] = [
            'type' => 'price',
            'name' => 'Цена',
            'slug' => 'price',
            'is_active' => false,
            'options' => [],
            'disabled' => true
        ];

        // Производители
        $manufacturers = $this->getManufacturers($category);
        if (!empty($manufacturers)) {
            $selectedManufacturersCount = count($selectedFilters['manufacturers'] ?? []);
            $manufacturerName = 'Производитель';
            // if ($selectedManufacturersCount > 0) {
            //     $manufacturerName .= ' (' . $selectedManufacturersCount . ')';
            // }

            $filters[] = [
                'type' => 'manufacturer',
                'name' => $manufacturerName,
                'slug' => 'manufacturer',
                'is_active' => $selectedManufacturersCount > 0,
                'selected_count' => $selectedManufacturersCount,
                'options' => $manufacturers
            ];
        }

        // Группы атрибутов - только для листовых категорий (категорий без дочерних)
        if ($this->isLeafCategory($category)) {
            $attributeGroups = $this->getAttributeGroups($category);
            foreach ($attributeGroups as $group) {
                // Подсчитываем выбранные атрибуты для этой группы (гибридная логика для обратной совместимости)
                $selectedAttributesCount = 0;
                
                // НОВАЯ прозрачная схема: attributes[attribute_id][]=value
                foreach ($group['attributes'] as $attribute) {
                    $attributeId = $attribute['attribute_id'];
                    if (!empty($selectedFilters['attributes'][$attributeId])) {
                        $selectedAttributesCount += count($selectedFilters['attributes'][$attributeId]);
                    }
                }
                
                // СТАРАЯ схема для обратной совместимости: attributes[group_id][]=value_id
                if ($selectedAttributesCount === 0 && !empty($selectedFilters['attributes'][$group['id']])) {
                    $selectedAttributesCount = count($selectedFilters['attributes'][$group['id']]);
                }
                
                $groupName = $group['name'];
                // if ($selectedAttributesCount > 0) {
                //     $groupName .= ' (' . $selectedAttributesCount . ')';
                // }

                $filters[] = [
                    'type' => 'attribute_group',
                    'name' => $groupName,
                    'slug' => $group['slug'],
                    'is_active' => $selectedAttributesCount > 0,
                    'selected_count' => $selectedAttributesCount,
                    'attributes' => $group['attributes'],
                    'attribute_group_id' => $group['id']
                ];
            }
        }

        return $filters;
    }

    /**
     * Проверяет, является ли категория листовой (не имеет дочерних категорий)
     */
    private function isLeafCategory($category = null): bool
    {
        if (!$category) {
            return false;
        }

        // Используем существующий сервис для получения дочерних категорий
        $childCategories = $this->categoryService->getChildCategories($category->getId()->getValue());
        
        // Проверяем тип данных и возвращаем соответствующий результат
        if (is_array($childCategories)) {
            return empty($childCategories);
        }
        
        if (method_exists($childCategories, 'isEmpty')) {
            return $childCategories->isEmpty();
        }
        
        return count($childCategories) === 0;
    }

    /**
     * Парсинг выбранных фильтров из запроса
     */
    private function parseSelectedFilters(?Request $request = null): array
    {
        if (!$request) {
            return [
                'manufacturers' => [],
                'attributes' => [],
                'categories' => [],
                'sort' => null,
                'price' => null
            ];
        }

        $selectedFilters = [
            'manufacturers' => [],
            'attributes' => [],
            'categories' => [],
            'sort' => null,
            'price' => null
        ];

        // Производители
        if ($request->has('manufacturers')) {
            $manufacturers = $request->get('manufacturers', []);
            if (is_array($manufacturers)) {
                $selectedFilters['manufacturers'] = array_filter($manufacturers);
            }
        }

        // Атрибуты (прозрачная схема: attributes[attribute_id][]=value)
        if ($request->has('attributes')) {
            $attributes = $request->get('attributes', []);
            if (is_array($attributes)) {
                foreach ($attributes as $attributeId => $values) {
                    if (is_array($values)) {
                        // Фильтруем пустые значения и приводим к строкам
                        $cleanValues = array_filter(array_map('strval', $values));
                        if (!empty($cleanValues)) {
                            $selectedFilters['attributes'][$attributeId] = $cleanValues;
                        }
                    }
                }
            }
        }

        // Категории
        if ($request->has('categories')) {
            $categories = $request->get('categories', []);
            if (is_array($categories)) {
                $selectedFilters['categories'] = array_filter($categories);
            }
        }

        // Сортировка
        if ($request->has('sort')) {
            $selectedFilters['sort'] = $request->get('sort');
        }

        // Цена
        if ($request->has('price_from') || $request->has('price_to')) {
            $selectedFilters['price'] = [
                'from' => $request->get('price_from'),
                'to' => $request->get('price_to')
            ];
        }

        return $selectedFilters;
    }

    /**
     * Получение категорий-сестер
     */
    private function getSiblingCategories($currentCategory): array
    {
        $siblings = Category::where('parent_id', $currentCategory->getParentId())
            ->where('id', '!=', $currentCategory->getId()->getValue())
            ->active()
            ->ordered()
            ->get();

        return $siblings->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'url' => url($category->slug)
            ];
        })->toArray();
    }

    /**
     * Получение производителей для категории (показываем всегда, независимо от фильтров)
     * ОПТИМИЗИРОВАНО: убраны N+1 запросы
     */
    private function getManufacturers($category = null): array
    {
        if (!$category) {
            // Если нет категории, возвращаем простой список производителей
            return Manufacturer::active()->ordered()->limit(20)->get()->map(function ($manufacturer) {
                return [
                    'id' => $manufacturer->id,
                    'name' => $manufacturer->name,
                    'slug' => $manufacturer->slug ?? Str::slug($manufacturer->name),
                    'products_count' => 0
                ];
            })->toArray();
        }

        $categoryIds = array_merge(
            [$category->getId()->getValue()],
            $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
        );

        // ОПТИМИЗАЦИЯ v2 + КЭШИРОВАНИЕ: Разделяем на два быстрых запроса с кэшем
        $cacheKey = 'manufacturers_for_categories:' . md5(implode(',', $categoryIds));
        
        return Cache::remember($cacheKey, 86400, function() use ($categoryIds) { // 24 часа
            // Сначала получаем производителей с товарами в категории
            $manufacturersWithProducts = DB::table('products as p')
                ->select([
                    'p.manufacturer_id',
                    DB::raw('COUNT(*) as products_count')
                ])
                ->join('product_categories as cat', 'p.id', '=', 'cat.product_id')
                ->where('p.is_active', 1)
                ->whereNull('p.deleted_at')
                ->whereIn('cat.category_id', $categoryIds)
                ->whereNotNull('p.manufacturer_id')
                ->groupBy('p.manufacturer_id')
                ->having('products_count', '>', 0)
                ->get()
                ->keyBy('manufacturer_id');

            if ($manufacturersWithProducts->isEmpty()) {
                return [];
            }

            // Теперь получаем данные производителей одним запросом
            $manufacturers = DB::table('manufacturers as m')
                ->select([
                    'm.id',
                    'm.name',
                    'm.slug', 
                    'm.sort_order'
                ])
                ->where('m.is_active', 1)
                ->whereNull('m.deleted_at')
                ->whereIn('m.id', $manufacturersWithProducts->keys())
                ->orderBy('m.sort_order')
                ->orderBy('m.name')
                ->limit(20)
                ->get();

            // Объединяем данные производителей с количеством продуктов
            return $manufacturers->map(function ($manufacturer) use ($manufacturersWithProducts) {
                $productsCount = $manufacturersWithProducts->get($manufacturer->id)->products_count ?? 0;
                
                return [
                    'id' => $manufacturer->id,
                    'name' => $manufacturer->name,
                    'slug' => $manufacturer->slug ?? Str::slug($manufacturer->name),
                    'products_count' => (int) $productsCount
                ];
            })->toArray();
        });
    }

    /**
     * Получение групп атрибутов для фильтров (показываем всегда, независимо от фильтров)
     * ОПТИМИЗИРОВАНО: добавлено кэширование и упрощен запрос
     */
    private function getAttributeGroups($category = null): array
    {
        // Кэш-ключ для результата
        $cacheKey = 'attribute_groups_for_category:' . ($category ? $category->getId()->getValue() : 'all');
        
        return Cache::remember($cacheKey, 86400, function() use ($category) { // 24 часа
            // Получаем исключения из конфига
            $excludedNames = config('filters.excluded_attribute_groups.names', []);
            $excludedIds = config('filters.excluded_attribute_groups.ids', []);

            $query = ProductAttributeGroup::active()
                ->whereNotIn('name', $excludedNames)
                ->whereNotIn('id', $excludedIds)
                ->ordered();

            // ОПТИМИЗАЦИЯ: Если есть категория, используем упрощенный запрос с прямыми JOIN
            if ($category) {
                $categoryIds = array_merge(
                    [$category->getId()->getValue()],
                    $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
                );

                // Используем EXISTS с оптимизированными подзапросами вместо множественных whereHas
                $query->where(function ($q) use ($categoryIds) {
                    // Показываем группы, у которых есть готовые фильтры для категории
                    $q->whereExists(function ($subquery) use ($categoryIds) {
                        $subquery->select(DB::raw(1))
                            ->from('product_attribute_filters as paf')
                            ->whereColumn('paf.attribute_group_id', 'product_attribute_groups.id')
                            ->whereIn('paf.category_id', $categoryIds)
                            ->where('paf.is_active', 1)
                            ->whereNull('paf.deleted_at');
                    })
                    // ИЛИ есть атрибуты с товарами в категории - УПРОЩЕННЫЙ ЗАПРОС
                    ->orWhereExists(function ($subquery) use ($categoryIds) {
                        $subquery->select(DB::raw(1))
                            ->from('product_attributes as pa')
                            ->join('product_attribute_values as pav', 'pa.id', '=', 'pav.attribute_id')
                            ->join('product_categories as pc', 'pav.product_id', '=', 'pc.product_id')
                            ->whereColumn('pa.group_id', 'product_attribute_groups.id')
                            ->where('pa.is_active', 1)
                            ->where('pa.is_filterable', 1)
                            ->whereNull('pa.deleted_at')
                            ->whereIn('pc.category_id', $categoryIds);
                    });
                });
            }

            $groups = $query->with(['filters' => function($query) use ($category) {
                if ($category) {
                    $categoryIds = array_merge(
                        [$category->getId()->getValue()],
                        $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
                    );
                    $query->whereIn('category_id', $categoryIds);
                }
                $query->active();
            }])->get();

            return $this->mapAttributeGroupsToFilters($groups, $category);
        });
    }

    /**
     * Маппинг групп атрибутов в структуру фильтров
     * Вынесено в отдельный метод для удобства чтения и кэширования
     */
    private function mapAttributeGroupsToFilters($groups, $category = null): array
    {
        return $groups->map(function ($group) use ($category) {
            // ГИБРИДНЫЙ подход: сначала пытаемся найти готовые фильтры (обратная совместимость)
            // если их нет - строим напрямую из атрибутов (новая логика)
            
            $filtersQuery = $group->filters()->active();
            
            if ($category) {
                $categoryIds = array_merge(
                    [$category->getId()->getValue()],
                    $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
                );
                $filtersQuery->whereIn('category_id', $categoryIds);
            }

            $filters = $filtersQuery->ordered()->get();

            // Если есть готовые фильтры - используем их (СТАРАЯ логика для обратной совместимости)
            if ($filters->isNotEmpty()) {
                // Группируем фильтры по attribute_id
                $attributesMap = [];
                
                foreach ($filters as $filter) {
                    $attributeId = $filter->attribute_id;
                    $options = $filter->options;
                    
                    if (!isset($attributesMap[$attributeId])) {
                        $attributesMap[$attributeId] = [
                            'attribute_id' => $attributeId,
                            'attribute_name' => $filter->name, // Используем имя первого фильтра атрибута
                            'attribute_slug' => $filter->slug,
                            'attribute_type' => $filter->type,
                            'attribute_unit' => $filter->unit,
                            'values' => []
                        ];
                    }
                    
                    // Извлекаем значения из options JSON
                    if (is_array($options) && isset($options['values'])) {
                        foreach ($options['values'] as $value) {
                            $attributesMap[$attributeId]['values'][] = [
                                'value' => $value['name'] ?? '',
                                'label' => $value['name'] ?? '',
                                'count' => $value['count'] ?? 0
                            ];
                        }
                    }
                }

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'slug' => Str::slug($group->name),
                    'attributes' => array_values($attributesMap) // Убираем ключи массива
                ];
            }

            // Если готовых фильтров нет - строим напрямую из атрибутов (НОВАЯ прозрачная логика)
            $attributesQuery = $group->attributes()->active()->filterable();
            $attributes = $attributesQuery->ordered()->get();
            
            $groupedAttributes = [];
            
            foreach ($attributes as $attribute) {
                // Получаем реальные значения атрибута из товаров
                $categoryIds = [];
                if ($category) {
                    $categoryIds = array_merge(
                        [$category->getId()->getValue()],
                        $this->categoryCacheService->getChildCategoriesIds($category->getId()->getValue())
                    );
                }
                
                $values = $this->getAttributeValues($attribute->id, $categoryIds);
                
                // Показываем атрибут ВСЕГДА, даже если нет значений из-за фильтров
                // Это позволит пользователям видеть и сбрасывать фильтры
                $groupedAttributes[] = [
                    'attribute_id' => $attribute->id,
                    'attribute_name' => $attribute->name,
                    'attribute_slug' => $attribute->alias ?: Str::slug($attribute->name),
                    'attribute_type' => $attribute->type,
                    'attribute_unit' => $attribute->unit,
                    'values' => $values // Может быть пустым массивом - это нормально
                ];
            }

            return [
                'id' => $group->id,
                'name' => $group->name,
                'slug' => Str::slug($group->name),
                'attributes' => $groupedAttributes
            ];
        })->filter(function ($group) {
            // Показываем группы ВСЕГДА, если они прошли начальную фильтрацию по категории
            // Это означает, что у группы есть связь с категорией (через фильтры или атрибуты)
            // Даже если временно нет значений из-за применённых фильтров
            return isset($group['attributes']); // Просто проверяем, что ключ есть
        })->values()->toArray();
    }

    /**
     * Получить реальные значения атрибута из товаров (новый прозрачный подход)
     * ОПТИМИЗИРОВАНО: добавлено кэширование и упрощен запрос
     */
    private function getAttributeValues(int $attributeId, array $categoryIds = []): array
    {
        // Кэшируем результаты на уровне атрибут + категории
        $categoriesKey = empty($categoryIds) ? 'all' : md5(implode(',', $categoryIds));
        $cacheKey = "attribute_values:{$attributeId}:cats:{$categoriesKey}";
        
        return Cache::remember($cacheKey, 86400, function() use ($attributeId, $categoryIds) { // 24 часа
            // ОПТИМИЗИРОВАННЫЙ запрос: используем прямые JOIN вместо whereHas
            $query = DB::table('product_attribute_values as pav')
                ->join('products as p', 'pav.product_id', '=', 'p.id')
                ->select([
                    DB::raw('COALESCE(pav.value, pav.value_from, pav.value_to) as value'),
                    DB::raw('COUNT(DISTINCT p.id) as count')
                ])
                ->where('pav.attribute_id', $attributeId)
                ->where('p.is_active', true)
                ->whereNotNull(DB::raw('COALESCE(pav.value, pav.value_from, pav.value_to)'))
                ->where(DB::raw('COALESCE(pav.value, pav.value_from, pav.value_to)'), '!=', '')
                ->whereNull('p.deleted_at');

            // Если есть категории, добавляем JOIN с product_categories один раз
            if (!empty($categoryIds)) {
                $query->join('product_categories as pc', 'p.id', '=', 'pc.product_id')
                    ->whereIn('pc.category_id', $categoryIds);
            }

            $rawValues = $query->groupBy(DB::raw('COALESCE(pav.value, pav.value_from, pav.value_to)'))
                ->orderBy('count', 'desc')
                ->orderBy('value')
                ->limit(50) // Ограничиваем количество значений
                ->get();
                
            $values = [];
            foreach ($rawValues as $rawValue) {
                if (!empty($rawValue->value) && strlen($rawValue->value) <= 255) {
                    $values[] = [
                        'value' => $rawValue->value,
                        'label' => $rawValue->value,
                        'count' => (int) $rawValue->count
                    ];
                }
            }
            
            return $values;
        });
    }
}
