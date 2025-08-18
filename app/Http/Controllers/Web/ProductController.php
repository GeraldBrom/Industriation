<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Domain\Products\Application\Services\ProductService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function show(string $slug)
    {
        // В будущем поменять на ProductService
        // $product = $this->productService->getProductBySlug($slug);
        
        // Тестовые данные
        $mockProduct = $this->getMockProductData();
        
        return view('pages.user.product-page.product-page', [
            'product' => $mockProduct,
            'breadcrumbs' => $this->buildBreadcrumbs($mockProduct)
        ]);
    }

    /**
     * Строит массив хлебных крошек из иерархии категорий продукта с брендом в конце
     * Потом сделать переиспользуемым для всех страниц
     *
     * @param array $product Данные продукта
     * @return array Массив хлебных крошек
     */
    private function buildBreadcrumbs(array $product): array
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => '/'],
            ['label' => 'Каталог', 'url' => '/catalog']
        ];

        // Получаем путь категорий от корневой до конечной
        $categoryPath = $this->getCategoryPath($product['category']);
        
        // Добавляем все категории в путь
        foreach ($categoryPath as $category) {
            $breadcrumbs[] = [
                'label' => $category['name'],
                'url' => "/catalog/{$category['slug']}"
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
     *
     * @param array $category Корневая категория
     * @return array Путь категорий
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
                        ],
                        [
                            'id' => 3,
                            'name' => 'Артикул производителя',
                            'values' => ['1021104']
                        ],
                        [
                            'id' => 4,
                            'name' => 'Категория оборудования',
                            'values' => ['Пневмоцилиндр']
                        ],
                        [
                            'id' => 5,
                            'name' => 'Группа',
                            'values' => ['ISO 15552']
                        ],
                        [
                            'id' => 6,
                            'name' => 'Серия',
                            'values' => ['DSBC']
                        ]
                    ]
                ],
                [
                    'id' => 2,
                    'name' => 'Основные характеристики',
                    'attributes' => [
                        [
                            'id' => 7,
                            'name' => 'Производитель',
                            'values' => ['Naval Pneumatics']
                        ],
                        [
                            'id' => 8,
                            'name' => 'Артикул производителя',
                            'values' => ['1021104']
                        ],
                        [
                            'id' => 9,
                            'name' => 'Стандарт',
                            'values' => ['Стандартный пневмоцилиндр']
                        ],
                        [
                            'id' => 10,
                            'name' => 'Группа',
                            'values' => ['ISO 15552']
                        ],
                        [
                            'id' => 11,
                            'name' => 'Серия',
                            'values' => ['DSBC']
                        ],
                        [
                            'id' => 12,
                            'name' => 'Категория оборудования',
                            'values' => ['Пневмоцилиндр']
                        ],
                        [
                            'id' => 13,
                            'name' => 'Внутренний стандарт',
                            'values' => ['IDO28456']
                        ]
                    ]
                ],
                [
                    'id' => 3,
                    'name' => 'Технические характеристики',
                    'attributes' => [
                        [
                            'id' => 14,
                            'name' => 'Диаметр поршня',
                            'values' => ['80 мм']
                        ],
                        [
                            'id' => 15,
                            'name' => 'Ход',
                            'values' => ['20 мм']
                        ],
                        [
                            'id' => 16,
                            'name' => 'Тип штока',
                            'values' => ['Односторонний']
                        ],
                        [
                            'id' => 17,
                            'name' => 'Тип действия',
                            'values' => ['Двустороннее']
                        ],
                        [
                            'id' => 18,
                            'name' => 'Конфигурируемый ход',
                            'values' => ['20 мм']
                        ],
                        [
                            'id' => 19,
                            'name' => 'Присоединение',
                            'values' => ['3/8']
                        ],
                        [
                            'id' => 20,
                            'name' => 'Тип резьбы',
                            'values' => ['G']
                        ],
                        [
                            'id' => 21,
                            'name' => 'Тип присоединения на входе',
                            'values' => ['Внутренняя резьба']
                        ],
                        [
                            'id' => 22,
                            'name' => 'Модификация',
                            'values' => ['Специальная']
                        ],
                        [
                            'id' => 23,
                            'name' => 'Демпфирование',
                            'values' => ['Пневматическое регулируемое']
                        ],
                        [
                            'id' => 24,
                            'name' => 'Длина демпфирования',
                            'values' => ['32 мм']
                        ],
                        [
                            'id' => 25,
                            'name' => 'Расположение демпфирования',
                            'values' => ['Двустороннее']
                        ],
                        [
                            'id' => 26,
                            'name' => 'Определение позиции',
                            'values' => ['При помощи датчиков положения']
                        ]
                    ]
                ],
                [
                    'id' => 4,
                    'name' => 'Особенности материалов',
                    'attributes' => [
                        [
                            'id' => 27,
                            'name' => 'Материал колбы цилиндра',
                            'values' => ['Алюминий']
                        ],
                        [
                            'id' => 28,
                            'name' => 'Материал уплотнения',
                            'values' => ['NBR (Бутадиен-нитрильный каучук)']
                        ],
                        [
                            'id' => 29,
                            'name' => 'Материал штока',
                            'values' => ['Высоколегированная сталь']
                        ],
                        [
                            'id' => 30,
                            'name' => 'Материал крышки',
                            'values' => ['Алюминий']
                        ]
                    ]
                ],
                [
                    'id' => 5,
                    'name' => 'Условия эксплуатации',
                    'attributes' => [
                        [
                            'id' => 31,
                            'name' => 'Положение при сборке',
                            'values' => ['Любое']
                        ],
                        [
                            'id' => 32,
                            'name' => 'Рабочая температура',
                            'values' => ['10 бар']
                        ],
                        [
                            'id' => 33,
                            'name' => 'Рабочая среда',
                            'values' => ['Сжатый воздух']
                        ]
                    ]
                ],
                [
                    'id' => 6,
                    'name' => 'Массо-габаритные и монтажные характеристики',
                    'attributes' => [
                        [
                            'id' => 34,
                            'name' => 'Тип крепления',
                            'values' => ['На саморезы']
                        ],
                        [
                            'id' => 35,
                            'name' => 'Тип конструкции',
                            'values' => ['Внутренняя резьба']
                        ],
                        [
                            'id' => 36,
                            'name' => 'Резьба на штоке',
                            'values' => ['M20X1,5']
                        ],
                        [
                            'id' => 37,
                            'name' => 'Конец штока',
                            'values' => ['Наружная резьба']
                        ],
                        [
                            'id' => 38,
                            'name' => 'Высота',
                            'values' => ['93 мм']
                        ]
                    ]
                ],
                [
                    'id' => 7,
                    'name' => 'Дополнительные характеристики',
                    'attributes' => [
                        [
                            'id' => 39,
                            'name' => 'Исполнение',
                            'values' => ['Специальное']
                        ],
                        [
                            'id' => 40,
                            'name' => 'Теоретическое усилие при 6 бар, прямой ход',
                            'values' => ['1 бар']
                        ],
                        [
                            'id' => 41,
                            'name' => 'Теоретическое усилие при 6 бар, обратный ход',
                            'values' => ['10 бар']
                        ]
                    ]
                ]
            ],
            'analog_product' => [
                'id' => 502,
                'name' => 'Пневмоцилиндр SMC DSBC-80-20-PPV-A',
                'sku' => '1021104',
                'slug' => 'smc-dsbc-80-20-ppv-a',
                'price' => 13890,
                'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp',
                'manufacturer_id' => [
                    'id' => 11,
                    'name' => 'Naval Pneumatics',
                    'slug' => 'naval-pneumatics',
                    'image' => 'https://industriation.nccn.ru/images/brands/naval-pneumatics.png'
                ]
            ],
            'complementary_products' => [
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 601,
                    'sku' => '1023231',
                    'name' => 'Крепежный комплект для пневмоцилиндра',
                    'slug' => 'mounting-kit-pneumatic-cylinder',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 890,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ]
            ],
            'similar_products' => [
                [
                    'id' => 701,
                    'sku' => '1023231',
                    'name' => 'Пневмоцилиндр Naval Pneumatics DSBC-100-25-PPV-A',
                    'slug' => 'naval-pneumatics-dsbc-100-25-ppv-a',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 16800,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 701,
                    'sku' => '1023231',
                    'name' => 'Пневмоцилиндр Naval Pneumatics DSBC-100-25-PPV-A',
                    'slug' => 'naval-pneumatics-dsbc-100-25-ppv-a',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 16800,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 701,
                    'sku' => '1023231',
                    'name' => 'Пневмоцилиндр Naval Pneumatics DSBC-100-25-PPV-A',
                    'slug' => 'naval-pneumatics-dsbc-100-25-ppv-a',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 16800,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 701,
                    'sku' => '1023231',
                    'name' => 'Пневмоцилиндр Naval Pneumatics DSBC-100-25-PPV-A',
                    'slug' => 'naval-pneumatics-dsbc-100-25-ppv-a',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 16800,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 701,
                    'sku' => '1023231',
                    'name' => 'Пневмоцилиндр Naval Pneumatics DSBC-100-25-PPV-A',
                    'slug' => 'naval-pneumatics-dsbc-100-25-ppv-a',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 16800,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ]
            ],
            'other_products' => [
                [
                    'id' => 801,
                    'sku' => '1023231',
                    'name' => 'Пневматический редуктор',
                    'slug' => 'pneumatic-regulator',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 3400,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 801,
                    'sku' => '1023231',
                    'name' => 'Пневматический редуктор',
                    'slug' => 'pneumatic-regulator',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 3400,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 801,
                    'sku' => '1023231',
                    'name' => 'Пневматический редуктор',
                    'slug' => 'pneumatic-regulator',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 3400,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 801,
                    'sku' => '1023231',
                    'name' => 'Пневматический редуктор',
                    'slug' => 'pneumatic-regulator',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 3400,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ],
                [
                    'id' => 801,
                    'sku' => '1023231',
                    'name' => 'Пневматический редуктор',
                    'slug' => 'pneumatic-regulator',
                    'quantity' => 156,
                    'quantity_metric' => 'шт',
                    'price' => 3400,
                    'image' => 'https://industriation.ru/image/cache/catalog/pemaks-products/dmca-img-490x490.webp'
                ]
            ],
            'manufacturer_id' => [
                'id' => 11,
                'name' => 'Naval Pneumatics',
                'slug' => 'naval-pneumatics',
                'image' => 'https://industriation.nccn.ru/images/brands/naval-pneumatics.png'
            ],
            'series_id' => [
                'id' => 1033,
                'name' => 'DSBC',
                'slug' => 'dsbc',
                'description' => 'Стандартные пневмоцилиндры серии DSBC'
            ]
        ];
    }
}
