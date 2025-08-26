<?php

declare(strict_types=1);

namespace App\Domain\Products\Presentation\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Products\Application\Services\ProductService;
use App\Domain\Catalog\Application\Services\CategoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductWebController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly CategoryService $categoryService
    ) {}

    /**
     * Отображение страницы продукта
     */
    public function show(string $slug): View
    {
        // В будущем получать продукт через ProductService
        // $product = $this->productService->getProductBySlug($slug);
        
        // Тестовые данные пока ProductService не готов
        $mockProduct = $this->getMockProductData();
        
        return view('pages.user.product-page.product-page', [
            'product' => $mockProduct,
            'breadcrumbs' => $this->buildBreadcrumbs($mockProduct)
        ]);
    }

    /**
     * Строит массив хлебных крошек из иерархии категорий продукта с брендом в конце
     */
    private function buildBreadcrumbs(array $product): array
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => route('home')],
            ['label' => 'Каталог', 'url' => route('catalog.index')]
        ];

        // Получаем путь категорий от корневой до конечной
        $categoryPath = $this->getCategoryPath($product['category']);
        
        // Добавляем все категории в путь
        foreach ($categoryPath as $category) {
            $breadcrumbs[] = [
                'label' => $category['name'],
                'url' => route('catalog.category', ['slug' => $category['slug']])
            ];
        }

        // Добавляем бренд в конце
        if (isset($product['manufacturer_id']['name'])) {
            $breadcrumbs[] = [
                'label' => $product['manufacturer_id']['name'],
                'url' => null
            ];
        }

        return $breadcrumbs;
    }

    /**
     * Рекурсивно строит путь от корневой категории до конечной подкатегории
     */
    private function getCategoryPath(array $category): array
    {
        $path = [];
        
        // Добавляем текущую категорию
        $path[] = [
            'name' => $category['name'],
            'slug' => $category['slug']
        ];

        // Ищем самую глубокую подкатегорию
        $currentCategory = $category;
        while (isset($currentCategory['children']) && !empty($currentCategory['children'])) {
            // Берем первую активную подкатегорию
            foreach ($currentCategory['children'] as $child) {
                if ($child['is_active']) {
                    $path[] = [
                        'name' => $child['name'],
                        'slug' => $child['slug']
                    ];
                    $currentCategory = $child;
                    break;
                }
            }
            
            // Если нет активных подкатегорий, выходим из цикла
            if (!isset($currentCategory['children']) || empty($currentCategory['children'])) {
                break;
            }
        }

        return $path;
    }

    /**
     * Временные тестовые данные
     * TODO: Удалить когда ProductService будет готов
     */
    private function getMockProductData(): array
    {
        return [
            'id' => 1,
            'name' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3',
            'slug' => 'naval-pneumatics-dsbc-80-20-ppv-a-n3',
            'description' => '<p>Комбинация фильтров тонкой очистки Festo LFMBA-1/8-D-MINI-DA-A &mdash; высокоэффективное технологическое решение для автоматизации производства, обеспечивающее очистку сжатого воздуха до степени 0,01 мкм с эффективностью 99,9999 %. Используется в системах промышленного оборудования и производственных линиях для повышения качества воздуха и надежности техпроцесса. Надежная конструкция из цинкового корпуса и поликарбонатного стакана гарантирует долговечность и устойчивость к рабочим условиям, а автоматический отвод конденсата обеспечивает минимальное обслуживание. Компактные размеры и монтажный шаг 40 мм позволяют легко интегрировать фильтр в существующие системы автоматизации.</p>
            <h3>Ключевые преимущества</h3>
            <ul>
            <li>Повышение эффективности очистки воздуха до 0,01 мкм</li>
            <li>Обеспечение высокого уровня надежности и качества фильтрации</li>
            <li>Оптимизация техпроцесса за счет стабильной работы фильтра</li>
            </ul>
            <h3>Ключевые особенности</h3>
            <ul>
            <li>Вес: 651 г</li>
            <li>Длина: 104 мм</li>
            <li>Высота: 192 мм</li>
            <li>Ширина: 40 мм</li>
            <li>Тип резьбы: G</li>
            <li>Рабочая среда: Сжатый воздух в соответствии с ISO8573-1:2010 [6:8:4] Инертные газы</li>
            <li>Степень фильтрации: 0,01 мкм</li>
            <li>Материал корпуса: Цинк</li>
            <li>Материал стакана: PC (Поликарбонат)</li>
            <li>Тип конструкции: Волоконный фильтр</li>
            </ul>
            <h3>Область применения</h3>
            <ul>
            <li>Автоматизация производства и технологические линии</li>
            <li>Промышленное оборудование, требующее высокой чистоты воздуха</li>
            <li>Модернизация систем фильтрации для повышения эффективности техпроцесса</li>
            <li>Обеспечение надежности и качества сжатого воздуха в промышленных условиях</li>
            </ul>',
            'sku' => '1021104',
            'upc' => 'DSBC-80-20-PPV-A-N',
            'price' => 14392,
            'quantity' => 156,
            'quantity_metric' => 'шт',
            'is_active' => true,
            'documents' => 'https://example.com/products/iphone15-1.pdf',
            'category' => [
                'id' => 1,
                'name' => 'Пневматическое оборудование',
                'slug' => 'pnevmaticheskoye-oborudovaniye',
                'parent_id' => null,
                'is_active' => true,
                'children' => [
                    [
                        'id' => 2,
                        'name' => 'Пневмоцилиндры',
                        'slug' => 'pnevmocilindry',
                        'is_active' => true,
                        'children' => [
                            [
                                'id' => 3,
                                'name' => 'Штоковые пневмоцилиндры',
                                'slug' => 'shtokovye-pnevmocilindry',
                                'is_active' => true,
                                'children' => [
                                    [
                                        'id' => 1137,
                                        'name' => 'Стандартные пневмоцилиндры',
                                        'slug' => 'standartnyye-pnevmocilindry',
                                        'is_active' => true
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            'images' => [
                [
                    'id' => 1,
                    'url' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/dnt-32-40-s-490x490.webp',
                    'alt' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3',
                    'is_primary' => true
                ],
                [
                    'id' => 2,
                    'url' => 'https://industriation.ru/image/cache/catalog/naval-compressors-products/odnostoronnij-r-490x490.webp',
                    'alt' => 'Стандартный пневмоцилиндр Naval Pneumatics DSBC-80-20-PPV-A-N3',
                    'is_primary' => false
                ]
            ],
            'attributeGroups' => [
                [
                    'id' => 1,
                    'name' => 'Шапка',
                    'attributes' => [
                        [
                            'id' => 1,
                            'name' => 'Родина бренда',
                            'values' => ['Россия']
                        ],
                        [
                            'id' => 2,
                            'name' => 'Производитель',
                            'values' => ['Naval Pneumatics']
                        ]
                    ]
                ]
            ],
            'manufacturer_id' => [
                'id' => 11,
                'name' => 'Naval Pneumatics',
                'slug' => 'naval-pneumatics',
                'image' => 'https://industriation.nccn.ru/images/brands/naval-pneumatics.png'
            ]
        ];
    }
}
