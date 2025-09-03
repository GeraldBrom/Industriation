<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Domain\Products\Presentation\Requests\ProductCreateRequest;
use App\Domain\Products\Presentation\Requests\ProductUpdateRequest;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {}

    /**
     * Получить список товаров с пагинацией
     */
    public function getProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->getProducts($filters, $perPage);
    }

    /**
     * Получить товар по ID (основной метод)
     */
    public function getProduct(int $id): ?Product
    {
        return $this->productRepository->findById($id);
    }

    /**
     * Получить товар по ID со всеми связанными данными
     */
    public function getProductWithRelations(int $id): ?Product
    {
        return $this->productRepository->findByIdWithRelations($id);
    }

    /**
     * Получить товар по slug
     */
    public function getProductBySlug(string $slug): ?Product
    {
        return $this->productRepository->findBySlugWithRelations($slug);
    }

    /**
     * Создать новый товар
     */
    public function createProduct(ProductCreateRequest $request): Product
    {
        $data = $request->validated();

        // Извлекаем category_id для создания связи
        $categoryId = $data['category_id'] ?? null;
        unset($data['category_id']); // Убираем category_id из данных для fill

        $product = $this->createProductInstance();
        $product->fill($data);

        // Сохраняем через репозиторий
        $this->productRepository->save($product);

        // Создаем связь с категорией если указана
        if ($categoryId) {
            $product->categories()->attach($categoryId, [
                'is_primary' => true,
                'sort_order' => 0,
            ]);
        }

        return $product;
    }

    /**
     * Создать экземпляр товара (может быть переопределен в тестах)
     */
    protected function createProductInstance(): Product
    {
        return new Product;
    }

    /**
     * Обновить товар
     */
    public function updateProduct(int $id, ProductUpdateRequest $request): ?Product
    {
        $product = $this->productRepository->findById($id);

        if (! $product) {
            return null;
        }

        $data = $request->validated();
        $product->fill($data);

        // Сохраняем через репозиторий
        $this->productRepository->save($product);

        return $product;
    }

    /**
     * Удалить товар
     */
    public function deleteProduct(int $id): bool
    {
        $product = $this->productRepository->findById($id);

        if (! $product) {
            return false;
        }

        try {
            $this->productRepository->delete($id);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Получить рекомендуемые товары
     */
    public function getFeaturedProducts(int $limit = 10): Collection
    {
        return $this->productRepository->getFeaturedProducts($limit);
    }

    /**
     * Поиск товаров
     */
    public function searchProducts(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->searchProducts($query, $filters, $perPage);
    }

    /**
     * Получить товары по категории
     */
    public function getProductsByCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->productRepository->getProductsByCategory($categoryId, $perPage);
    }

    /**
     * Получить связанные товары
     */
    public function getRelatedProducts(int $productId, int $limit = 10): Collection
    {
        return $this->productRepository->getRelatedProducts($productId, $limit);
    }

    /**
     * Получить сопутствующие товары с пагинацией
     */
    public function getProductAccessories(int $productId, int $perPage = 9, int $page = 1, ?int $groupId = null): array
    {
        return $this->productRepository->getProductAccessories($productId, $perPage, $page, $groupId);
    }

    /**
     * Сравнить товары по их ID
     */
    public function compareProducts(array $productIds): array
    {
        // Получаем товары с их атрибутами
        $products = Product::with([
            'manufacturer',
            'categories' => function ($query) {
                $query->wherePivot('is_primary', true);
            },
            'attributeValues.attribute.attributeGroup'
        ])
        ->whereIn('id', $productIds)
        ->get();

        if ($products->isEmpty()) {
            return [
                'categories' => [],
            ];
        }

        // Группируем товары по категориям
        $categoriesData = collect();
        
        // Обрабатываем каждый товар
        foreach ($products as $product) {
            // Получаем основную категорию товара
            $primaryCategory = $product->categories->first();
            
            if (!$primaryCategory) {
                continue; // Пропускаем товары без категории
            }
            
            // Обрабатываем атрибуты товара
            $attributeGroups = collect();
            
            $productAttributes = $product->attributeValues->filter(function ($attributeValue) {
                return $attributeValue->attribute && $attributeValue->attribute->attributeGroup;
            });

            // Группируем по группам атрибутов
            $groupedAttributes = $productAttributes->groupBy(function ($attributeValue) {
                return $attributeValue->attribute->attributeGroup->id;
            });

            foreach ($groupedAttributes as $groupId => $groupAttributes) {
                $group = $groupAttributes->first()->attribute->attributeGroup;
                
                // Группируем атрибуты внутри группы
                $attributesInGroup = $groupAttributes->groupBy('attribute_id');
                
                $attributesData = collect();
                foreach ($attributesInGroup as $attributeId => $attributeValues) {
                    $attributeValue = $attributeValues->first();
                    $attribute = $attributeValue->attribute;
                    
                    $attributesData->push([
                        'id' => $attribute->id,
                        'name' => $attribute->name,
                        'display_name' => $attribute->display_name ?: $attribute->name,
                        'type' => $attribute->type,
                        'unit' => $attribute->unit,
                        'value' => $attributeValue->value ?: $attributeValue->value_from,
                        'value_from' => $attributeValue->value_from,
                        'value_to' => $attributeValue->value_to,
                        'order_index' => $attribute->order_index,
                    ]);
                }
                
                $attributeGroups->push([
                    'id' => $group->id,
                    'name' => $group->name,
                    'order_index' => $group->order_index,
                    'attributes' => $attributesData->sortBy('order_index')->values(),
                ]);
            }

            // Сортируем группы по order_index
            $attributeGroups = $attributeGroups->sortBy('order_index')->values();

            // Формируем данные товара
            $productData = [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => $product->price,
                'main_image' => $product->main_image,
                'quantity' => $product->quantity,
                'manufacturer' => $product->manufacturer ? [
                    'id' => $product->manufacturer->id,
                    'name' => $product->manufacturer->name,
                ] : null,
                'attribute_groups' => $attributeGroups,
            ];
            
            // Ищем или создаем категорию в результате
            $categoryKey = $primaryCategory->id;
            if (!$categoriesData->has($categoryKey)) {
                $categoriesData->put($categoryKey, [
                    'id' => $primaryCategory->id,
                    'name' => $primaryCategory->name,
                    'products' => collect(),
                ]);
            }
            
            // Добавляем товар в категорию
            $categoriesData->get($categoryKey)['products']->push($productData);
        }

        return [
            'categories' => $categoriesData->values()->map(function ($categoryData) {
                return [
                    'id' => $categoryData['id'],
                    'name' => $categoryData['name'],
                    'products' => $categoryData['products']->values(),
                ];
            })->values(),
        ];
    }
}
