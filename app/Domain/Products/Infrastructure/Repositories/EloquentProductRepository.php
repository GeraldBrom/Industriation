<?php

declare(strict_types=1);

namespace App\Domain\Products\Infrastructure\Repositories;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findById(int $id): ?Product
    {
        return Product::find($id);
    }

    public function findByIdWithRelations(int $id): ?Product
    {
        return Product::where('id', $id)
            ->with([
                'categories', // Загружаем только основные категории, иерархию построим в аксессоре
                'manufacturer.country',
                'series',
                'images',
                'files',
                'description',
                'attributeValues.attribute.group',
                'analogs.manufacturer'
            ])
            ->first();
    }

    public function findBySlug(string $slug): ?Product
    {
        // 1. Сначала ищем в таблице url_aliases по keyword
        $urlAlias = \App\Models\UrlAlias::where('keyword', $slug)->first();
        
        if ($urlAlias && $urlAlias->product_id) {
            // Если нашли в url_aliases, ищем товар по product_id и получаем его slug
            $aliasProduct = Product::where('id', $urlAlias->product_id)->first();
            
            if ($aliasProduct && $aliasProduct->slug) {
                // Находим товар по его настоящему slug
                $product = Product::where('slug', $aliasProduct->slug)->first();
                
                if ($product) {
                    return $product;
                }
            }
        }
        
        // 2. Если не найдено в url_aliases, ищем по обычному slug
        return Product::where('slug', $slug)->first();
    }

    public function findBySlugWithRelations(string $slug): ?Product
    {
        // 1. Сначала ищем в таблице url_aliases по keyword
        $urlAlias = \App\Models\UrlAlias::where('keyword', $slug)->first();
        
        if ($urlAlias && $urlAlias->product_id) {
            // Если нашли в url_aliases, ищем товар по product_id и получаем его slug
            $aliasProduct = Product::where('id', $urlAlias->product_id)->first();
            
            if ($aliasProduct && $aliasProduct->slug) {
                // Находим товар по его настоящему slug со всеми связями
                $product = Product::where('slug', $aliasProduct->slug)
                    ->with([
                        'categories' => function ($query) {
                            $query->with('children.children.children');
                        },
                        'manufacturer.country',
                        'series',
                        'images',
                        'files',
                        'description',
                        'attributeValues.attribute.group',
                        'analogs.manufacturer'
                    ])
                    ->first();
                    
                if ($product) {
                    return $product;
                }
            }
        }
        
        // 2. Если не найдено в url_aliases, пробуем найти по полю slug (прямое совпадение)
        $product = Product::where('slug', $slug)
            ->with([
                'categories' => function ($query) {
                    $query->with('children.children.children');
                },
                'manufacturer.country',
                'series',
                'images',
                'files',
                'description',
                'attributeValues.attribute.group',
                'analogs.manufacturer'
            ])
            ->first();
            
        // 3. Если не найден по slug, пробуем найти по sku (для обратной совместимости)
        if (!$product) {
            $product = Product::where('sku', $slug)
                ->with([
                    'categories' => function ($query) {
                        $query->with('children.children.children');
                    },
                    'manufacturer.country',
                    'series',
                    'images',
                    'files',
                    'description',
                    'attributeValues.attribute.group',
                    'analogs.manufacturer'
                ])
                ->first();
        }
        
        return $product;
    }

    public function existsBySku(string $sku): bool
    {
        return Product::where('sku', $sku)->exists();
    }

    public function existsBySlug(string $slug): bool
    {
        return Product::where('slug', $slug)->exists();
    }

    public function getProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::query();

        // Применяем фильтры
        if (isset($filters['category_id'])) {
            $query->byCategory($filters['category_id']);
        }

        if (isset($filters['manufacturer_id'])) {
            $query->byManufacturer($filters['manufacturer_id']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['min_price']) && isset($filters['max_price'])) {
            $query->byPriceRange($filters['min_price'], $filters['max_price']);
        }

        if (isset($filters['in_stock']) && $filters['in_stock']) {
            $query->inStock();
        }

        if (isset($filters['sort'])) {
            $query->sortBy($filters['sort']);
        }

        return $query->paginate($perPage);
    }

    public function getFeaturedProducts(int $limit = 10): Collection
    {
        return Product::featured()
            ->active()
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();
    }

    public function searchProducts(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $queryBuilder = Product::query()->search($query);

        // Применяем дополнительные фильтры
        if (isset($filters['category_id'])) {
            $queryBuilder->byCategory($filters['category_id']);
        }

        if (isset($filters['min_price']) && isset($filters['max_price'])) {
            $queryBuilder->byPriceRange($filters['min_price'], $filters['max_price']);
        }

        return $queryBuilder->paginate($perPage);
    }

    public function save(Product $product): void
    {
        $product->save();
    }

    public function delete(int $id): void
    {
        Product::destroy($id);
    }

    public function getProductsByCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return Product::byCategory($categoryId)
            ->active()
            ->orderBy('sort_order')
            ->paginate($perPage);
    }

    public function getRelatedProducts(int $productId, int $limit = 10): Collection
    {
        $product = Product::find($productId);

        if (! $product) {
            return collect();
        }

        // Получаем ID категорий для данного продукта
        $categoryIds = $product->categories()->pluck('categories.id');

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return Product::whereHas('categories', function ($query) use ($categoryIds) {
            $query->whereIn('categories.id', $categoryIds);
        })
            ->where('id', '!=', $productId)
            ->active()
            ->limit($limit)
            ->get();
    }

    public function getProductAccessories(int $productId, int $perPage = 9, int $page = 1, ?int $groupId = null): array
    {
        $product = Product::find($productId);

        if (!$product || !$product->ind_product_id) {
            return [
                'groups' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => 1,
                ],
            ];
        }

        // Получаем все записи ProductAccessory для данного товара по ind_product_id
        $query = \App\Models\ProductAccessory::where('product_id', $product->ind_product_id)
            ->with('accessory');

        // Фильтрация по группе, если указана
        if ($groupId) {
            $query->where('accessory_id', $groupId);
        }

        $productAccessories = $query->get();

        if ($productAccessories->isEmpty()) {
            return [
                'groups' => [],
                'pagination' => [
                    'total' => 0,
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => 1,
                ],
            ];
        }

        $allGroups = [];
        $totalProducts = 0;

        foreach ($productAccessories as $productAccessory) {
            $accessoryId = $productAccessory->accessory_id;
            $accessoryName = $productAccessory->accessory->name ?? 'Без названия';
            
            // Получаем массив ID товаров из JSON поля products
            $productIds = $productAccessory->products ?? [];
            
            if (empty($productIds)) {
                continue;
            }

            // Находим товары по ind_product_id и получаем их с products.id
            $products = Product::whereIn('ind_product_id', $productIds)
                ->active()
                ->with('manufacturer')
                ->get();

            if ($products->isNotEmpty()) {
                if (!isset($allGroups[$accessoryId])) {
                    $allGroups[$accessoryId] = [
                        'id' => $accessoryId,
                        'name' => $accessoryName,
                        'count' => 0,
                        'products' => []
                    ];
                }

                // Добавляем товары к существующим
                $allGroups[$accessoryId]['products'] = array_merge(
                    $allGroups[$accessoryId]['products'], 
                    $products->toArray()
                );
                $allGroups[$accessoryId]['count'] = count($allGroups[$accessoryId]['products']);
                $totalProducts += $products->count();
            }
        }

        // Если фильтруем по конкретной группе, возвращаем только её товары с пагинацией
        if ($groupId && isset($allGroups[$groupId])) {
            $group = $allGroups[$groupId];
            $products = collect($group['products']);
            
            // Применяем пагинацию к товарам группы
            $offset = ($page - 1) * $perPage;
            $paginatedProducts = $products->slice($offset, $perPage)->values();
            
            return [
                'groups' => [
                    [
                        'id' => $group['id'],
                        'name' => $group['name'],
                        'count' => $group['count'],
                        'products' => $this->formatAccessoryProducts($paginatedProducts)
                    ]
                ],
                'pagination' => [
                    'total' => $group['count'],
                    'per_page' => $perPage,
                    'current_page' => $page,
                    'last_page' => (int) ceil($group['count'] / $perPage),
                ],
            ];
        }

        // Если не фильтруем по группе, возвращаем все группы с ограниченным количеством товаров
        $formattedGroups = [];
        foreach ($allGroups as $group) {
            $formattedGroups[] = [
                'id' => $group['id'],
                'name' => $group['name'],
                'count' => $group['count'],
                'products' => $this->formatAccessoryProducts(collect($group['products'])->take($perPage))
            ];
        }

        return [
            'groups' => $formattedGroups,
            'pagination' => [
                'total' => count($allGroups),
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => 1, // Для групп всегда 1 страница
            ],
        ];
    }

    /**
     * Форматирование товаров-аксессуаров для API ответа
     */
    private function formatAccessoryProducts($products): array
    {
        return $products->map(function ($product) {
            if (is_array($product)) {
                return [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'sku' => $product['sku'],
                    'slug' => $product['sku'], // Используем sku как slug
                    'price' => (float) $product['price'],
                    'main_image' => $product['main_image'],
                    'manufacturer' => $product['manufacturer'] ?? null,
                ];
            }
            
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'slug' => $product->sku,
                'price' => (float) $product->price,
                'main_image' => $product->main_image,
                'manufacturer' => $product->manufacturer ? [
                    'id' => $product->manufacturer->id,
                    'name' => $product->manufacturer->name,
                ] : null,
            ];
        })->toArray();
    }
}
