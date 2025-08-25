<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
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

        return view('pages.catalog.categories', [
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
            $products = $category->products()
                ->where('is_active', true)
                ->orderBy('name')
                ->paginate(20);
        }

        return view('pages.catalog.categories', [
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
        $productsQuery = \App\Models\Product::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%");
            });

        if ($categoryId) {
            $productsQuery->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        $products = $productsQuery->orderBy('name')->paginate(20);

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
