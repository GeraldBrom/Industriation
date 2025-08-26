<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Products\Application\Services\ProductService;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class CatalogWebController extends Controller
{
    public function __construct(
        private CategoryService $categoryService,
        private ProductService $productService
    ) {}

    /**
     * Главная страница каталога
     */
    public function index(): View
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог']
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
        
        if (!$category) {
            abort(404, 'Категория не найдена');
        }

        $breadcrumbs = $this->buildCategoryBreadcrumbs($category);

        // Получаем дочерние категории через доменный сервис
        $childCategories = $this->categoryService->getChildCategories($category->getId()->getValue());

        // Получаем товары категории (если нет дочерних категорий или нужно показать товары)
        $products = collect();
        if (empty($childCategories) || request()->get('show_products')) {
            // Получаем ID текущей категории и всех её дочерних категорий (рекурсивно)
            $categoryIds = $this->getAllCategoryIds($category->getId()->getValue());
            
            $products = Product::active()
                ->select([
                    'products.id',
                    'products.name', 
                    'products.sku',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured'
                ])
                ->whereHas('productCategories', function ($q) use ($categoryIds) {
                    $q->whereIn('category_id', $categoryIds);
                })
                ->orderBy('products.sort_order')
                ->orderBy('products.name')
                ->paginate(40);
        }

        // Если это AJAX запрос, возвращаем только HTML товаров
        if ($request->ajax()) {
            $html = '';
            foreach ($products as $product) {
                $html .= view('components.cards.product-card', [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'price' => $product->price ?? 0,
                    'unit' => 'шт.',
                    'image' => \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product->main_image),
                    'stock' => $product->quantity ?? 0,
                    'showStatus' => true,
                    'delivery_info' => $product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : '',
                    'slug' => $product->sku,
                ])->render();
            }
            
            return response()->json([
                'html' => $html,
                'hasMorePages' => $products->hasMorePages(),
                'currentPage' => $products->currentPage(),
                'total' => $products->total()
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
            ['label' => 'Поиск: ' . $query]
        ];

        // Поиск категорий через доменный сервис
        $categories = Category::active()
            ->where('name', 'like', "%{$query}%")
            ->ordered()
            ->limit(10)
            ->get();

        // Поиск товаров
        $productsQuery = Product::active()
            ->select([
                'id',
                'name', 
                'sku',
                'price',
                'main_image',
                'quantity',
                'quantity_remote',
                'quantity_days',
                'is_featured'
            ])
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%");
            });

        if ($categoryId) {
            $productsQuery->whereHas('productCategories', function ($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        $products = $productsQuery->orderBy('sort_order')->orderBy('name')->paginate(40);

        // Если это AJAX запрос, возвращаем только HTML товаров
        if ($request->ajax()) {
            $html = '';
            foreach ($products as $product) {
                $html .= view('components.cards.product-card', [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'price' => $product->price ?? 0,
                    'unit' => 'шт.',
                    'image' => \App\Domain\Products\Domain\Entities\ProductImage::generateImageUrl($product->main_image),
                    'stock' => $product->quantity ?? 0,
                    'showStatus' => true,
                    'delivery_info' => $product->quantity_days ? 'Поставка ' . $product->quantity_days . ' дн.' : '',
                    'slug' => $product->sku,
                ])->render();
            }
            
            return response()->json([
                'html' => $html,
                'hasMorePages' => $products->hasMorePages(),
                'currentPage' => $products->currentPage(),
                'total' => $products->total()
            ]);
        }

        return view('pages.catalog.search', [
            'pageTitle' => 'Поиск: ' . $query,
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
            
            if (!$isLast) {
                $breadcrumb['url'] = url($pathCategory->getSlug()->getValue());
            }
            
            $breadcrumbs[] = $breadcrumb;
        }

        return $breadcrumbs;
    }

    /**
     * Получение ID категории и всех её дочерних категорий (рекурсивно)
     * TODO: Вынести в доменный сервис
     */
    private function getAllCategoryIds(int $categoryId): array
    {
        $ids = [$categoryId];
        
        // Получаем всех дочерних категорий рекурсивно
        $children = $this->categoryService->getChildCategories($categoryId);
        
        foreach ($children as $child) {
            $ids = array_merge($ids, $this->getAllCategoryIds($child->getId()->getValue()));
        }
        
        return $ids;
    }
}
