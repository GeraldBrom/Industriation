<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Controllers\Web;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Products\Application\Services\ProductService;
use App\Http\Controllers\Controller;
use App\Models\Compare;
use App\Models\Wishlist;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ProductWebController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly CategoryService $categoryService
    ) {}

    /**
     * Отображение страницы продукта по ID (оставляем для обратной совместимости)
     */
    public function show(int $id): View
    {
        // Получаем продукт через ProductService по ID со всеми связями
        $product = $this->productService->getProductWithRelations($id);

        return $this->renderProductView($product);
    }

    /**
     * Отображение страницы продукта по slug
     */
    public function showBySlug(string $slug): View
    {
        // Получаем продукт через ProductService по slug со всеми связями
        $product = $this->productService->getProductBySlug($slug);

        return $this->renderProductView($product);
    }

    /**
     * Общий метод для отображения страницы продукта
     */
    private function renderProductView(?object $product): View
    {
        if ($product) {
            // Формируем массив изображений: сначала main_image, потом дополнительные
            $images = [];
            
            // Добавляем главное изображение, если оно есть
            if (!empty($product->main_image)) {
                $images[] = [
                    'id' => 0, // ID для главного изображения
                    'url' => $product->main_image,
                    'alt' => $product->name ?? '',
                    'is_primary' => true
                ];
            }
            
            // Добавляем дополнительные изображения из product_images
            $additionalImages = $product->product_images ?? [];
            foreach ($additionalImages as $image) {
                $images[] = [
                    'id' => $image['id'] ?? 0,
                    'url' => $image['url'] ?? '',
                    'alt' => $image['alt'] ?? ($product->name ?? ''),
                    'is_primary' => false
                ];
            }
            
            // Проверяем состояние кнопок для авторизованных пользователей
            $isInWishlist = false;
            $isInCompare = false;

            if (Auth::check()) {
                $userId = Auth::id();
                $productId = $product->id ?? 0;

                $isInWishlist = Wishlist::where('user_id', $userId)
                    ->where('product_id', $productId)
                    ->exists();

                $isInCompare = Compare::where('user_id', $userId)
                    ->where('product_id', $productId)
                    ->exists();
            }

            $formattedProduct = [
                'id' => $product->id ?? 0,
                'name' => $product->name ?? '',
                'name_split' => $product->name_split ?? null,
                'description' => html_entity_decode($product->product_description ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'sku' => $product->sku ?? '',
                'upc' => $product->upc ?? '',
                'price' => $product->price !== null ? (int) $product->price : null,
                'quantity' => $product->quantity ?? 0,
                'quantity_metric' => $product->quantity_metric ?? 'шт.',
                'is_active' => $product->is_active ?? false,
                'documents' => $product->documents ?? '',
                'category' => $product->category ?? [],
                'images' => $images,
                'attributeGroups' => $product->attribute_groups ?? [],
                'analog_product' => $product->analog_product ?? null,
                'complementary_products' => [], // Нужно реализовать
                'similar_products' => [], // Нужно реализовать
                'other_products' => [], // Нужно реализовать
                'manufacturer_id' => $product->manufacturer_data ?? [],
                'series_id' => $product->series_data ?? null,
                // Добавляем состояние кнопок
                'is_in_wishlist' => $isInWishlist,
                'is_in_compare' => $isInCompare,
            ];

            return view('pages.user.product-page.product-page', [
                'product' => $formattedProduct,
                'breadcrumbs' => $this->buildBreadcrumbs($formattedProduct),
            ]);
        }

        abort(404);
    }

    /**
     * Строит массив хлебных крошек из иерархии категорий продукта с брендом в конце
     */
    private function buildBreadcrumbs(array $product): array
    {
        $breadcrumbs = [
            // ['label' => 'Главная', 'url' => route('home')],
            // ['label' => 'Каталог', 'url' => route('catalog.index')],
        ];

        // Получаем путь категорий от корневой до конечной, если категория существует
        if (!empty($product['category']) && is_array($product['category'])) {
            $categoryPath = $this->getCategoryPath($product['category']);

            // Добавляем все категории в путь
            foreach ($categoryPath as $category) {
                $breadcrumbs[] = [
                    'label' => $category['name'],
                    'url' => route('catalog.category', ['slug' => $category['slug']]),
                ];
            }
        }



        return $breadcrumbs;
    }

    /**
     * Рекурсивно строит путь от корневой категории до конечной подкатегории
     */
    private function getCategoryPath(array $category): array
    {
        $path = [];

        // Проверяем, что у категории есть необходимые поля
        if (empty($category['id']) || empty($category['name']) || empty($category['slug'])) {
            return $path;
        }

        // Добавляем текущую категорию
        $path[] = [
            'id' => $category['id'],
            'name' => $category['name'],
            'slug' => $category['slug'],
        ];

        // Ищем самую глубокую подкатегорию
        $currentCategory = $category;
        while (isset($currentCategory['children']) && ! empty($currentCategory['children'])) {
            // Берем первую активную подкатегорию
            foreach ($currentCategory['children'] as $child) {
                if (isset($child['is_active']) && $child['is_active'] && 
                    !empty($child['id']) && !empty($child['name']) && !empty($child['slug'])) {
                    $path[] = [
                        'id' => $child['id'],
                        'name' => $child['name'],
                        'slug' => $child['slug'],
                    ];
                    $currentCategory = $child;
                    break;
                }
            }

            // Если нет активных подкатегорий, выходим из цикла
            if (! isset($currentCategory['children']) || empty($currentCategory['children'])) {
                break;
            }
        }

        return $path;
    }

}
