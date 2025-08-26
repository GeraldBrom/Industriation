<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /**
     * Главная страница каталога
     */
    public function index(): View
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог']
        ];

        $rootCategories = Category::active()
            ->root()
            ->ordered()
            ->get();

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
    public function category(string $slug): View
    {
        $category = Category::active()
            ->where('slug', $slug)
            ->firstOrFail();

        $breadcrumbs = $this->buildCategoryBreadcrumbs($category);

        // Получаем дочерние категории
        $childCategories = $category->children()
            ->active()
            ->ordered()
            ->get();

        // Получаем товары категории (если нет дочерних категорий или нужно показать товары)
        $products = collect();
        if ($childCategories->isEmpty() || request()->get('show_products')) {
            // Получаем ID текущей категории и всех её дочерних категорий (рекурсивно)
            $categoryIds = $this->getAllCategoryIds($category);
            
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
                ->paginate(20);
        }

        return view('pages.catalog.catalog-page', [
            'pageTitle' => $category->name,
            'pageDescription' => $category->description ?? "Товары категории {$category->name}",
            'breadcrumbs' => $breadcrumbs,
            'category' => $category,
            'childCategories' => $childCategories,
            'products' => $products,
            'pagination' => $products->isEmpty() ? null : $products,
        ]);
    }

    /**
     * Построение хлебных крошек для категории
     */
    private function buildCategoryBreadcrumbs(Category $category): array
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог', 'url' => route('catalog.index')],
        ];

        // Получаем путь от корня до текущей категории
        $path = $this->getCategoryPath($category);

        foreach ($path as $index => $pathCategory) {
            $isLast = $index === count($path) - 1;
            
            $breadcrumb = ['label' => $pathCategory->name];
            
            if (!$isLast) {
                $breadcrumb['url'] = url($pathCategory->slug);
            }
            
            $breadcrumbs[] = $breadcrumb;
        }

        return $breadcrumbs;
    }

    /**
     * Получение пути от корня до категории
     */
    private function getCategoryPath(Category $category): array
    {
        $path = [];
        $current = $category;

        // Идем вверх по иерархии до корня
        while ($current) {
            array_unshift($path, $current);
            $current = $current->parent;
        }

        return $path;
    }

    /**
     * Получение ID категории и всех её дочерних категорий (рекурсивно)
     */
    private function getAllCategoryIds(Category $category): array
    {
        $ids = [$category->id];
        
        // Получаем всех дочерних категорий рекурсивно
        $children = $category->children()->active()->get();
        
        foreach ($children as $child) {
            $ids = array_merge($ids, $this->getAllCategoryIds($child));
        }
        
        return $ids;
    }

    /**
     * Поиск по каталогу
     */
    public function search(Request $request): View
    {
        $query = $request->get('q', '');
        $categoryId = $request->get('category_id');

        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог', 'url' => route('catalog.index')],
            ['label' => 'Поиск: ' . $query]
        ];

        // Поиск категорий
        $categories = Category::active()
            ->where('name', 'like', "%{$query}%")
            ->ordered()
            ->limit(10)
            ->get();

        // Поиск товаров
        $productsQuery = \App\Models\Product::active()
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

        $products = $productsQuery->orderBy('sort_order')->orderBy('name')->paginate(20);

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
}
