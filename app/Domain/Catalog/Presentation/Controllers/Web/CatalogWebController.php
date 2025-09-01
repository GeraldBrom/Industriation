<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers\Web;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\ProductCacheService;
use App\Domain\Products\Application\Services\ProductService;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
    public function index(): View
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог'],
        ];

        // Используем доменный сервис для получения корневых категорий
        $rootCategories = $this->categoryService->getRootCategories();

        return view('pages.catalog.catalog-page', [
            'pageTitle' => 'Каталог товаров',
            'pageDescription' => 'Каталог промышленного оборудования - выберите категорию товаров для просмотра',
            'breadcrumbs' => $breadcrumbs,
            'childCategories' => $rootCategories,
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

        // Используем кэшированную версию запроса товаров
        $currentPage = $request->get('page', 1);
        $cachedResult = $this->productCacheService->getProductsByCategories($categoryIds, (int) $currentPage, 40);
        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $cachedResult['data'],
            $cachedResult['pagination']['total'],
            $cachedResult['pagination']['per_page'],
            $cachedResult['pagination']['current_page'],
            ['path' => request()->url(), 'pageName' => 'page']
        );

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
                    'slug' => $product->sku,
                ])->render();
            }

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
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог', 'url' => route('catalog.index')],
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
            $cachedResult['pagination']['total'],
            $cachedResult['pagination']['per_page'],
            $cachedResult['pagination']['current_page'],
            ['path' => request()->url(), 'pageName' => 'page']
        );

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
                    'slug' => $product->sku,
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
        ]);
    }

    /**
     * Построение хлебных крошек для категории
     */
    private function buildCategoryBreadcrumbs($category): array
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог', 'url' => route('catalog.index')],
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
        
        // Добавляем дополнительные изображения
        $productImages = $product->product_images ?? [];
        foreach ($productImages as $img) {
            if (!empty($img['url']) && $img['url'] !== $product->main_image) {
                $images[] = $this->generateOptimizedImageUrl($img['url']);
            }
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
}
