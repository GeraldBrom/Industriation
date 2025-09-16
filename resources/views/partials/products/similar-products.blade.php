{{-- Похожие товары --}}
<div class="similar-products" data-product-id="{{ $productId }}">
    @if(isset($error))
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            {{ $error }}
        </div>
    @elseif(empty($products))
        <div class="text-muted text-center py-4">
            <i class="fas fa-search"></i>
            <p class="mb-0">Похожие товары не найдены</p>
        </div>
    @else
        <div class="similar-products-grid">
            @foreach($products as $product)
                <div class="product-card-mini" data-product-id="{{ $product['id'] ?? '' }}">
                    <div class="product-image">
                        @if(!empty($product['image']))
                            <img src="{{ $product['image'] }}" alt="{{ $product['name'] ?? 'Товар' }}" loading="lazy">
                        @else
                            <div class="product-image-placeholder">
                                <i class="fas fa-image"></i>
                            </div>
                        @endif
                    </div>

                    <div class="product-info">
                        <h5 class="product-name">
                            @if(!empty($product['slug']))
                                <a href="{{ route('dynamic.slug', ['slug' => $product['slug']]) }}">
                                    {{ $product['name'] ?? 'Без названия' }}
                                </a>
                            @else
                                {{ $product['name'] ?? 'Без названия' }}
                            @endif
                        </h5>

                        @if(!empty($product['sku']))
                            <div class="product-sku text-muted small">
                                Артикул: {{ $product['sku'] }}
                            </div>
                        @endif

                        @if(!empty($product['price']))
                            <div class="product-price">
                                <span class="price">{{ number_format($product['price'], 2, ',', ' ') }} ₽</span>
                            </div>
                        @endif

                        @if(isset($product['in_stock']) && $product['in_stock'])
                            <div class="product-stock in-stock">
                                <i class="fas fa-check-circle text-success"></i>
                                В наличии
                            </div>
                        @else
                            <div class="product-stock out-of-stock">
                                <i class="fas fa-times-circle text-danger"></i>
                                Нет в наличии
                            </div>
                        @endif
                    </div>

                    <div class="product-actions">
                        @if(!empty($product['slug']))
                            <a href="{{ route('dynamic.slug', ['slug' => $product['slug']]) }}"
                               class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-eye"></i>
                                Подробнее
                            </a>
                        @endif

                        @if(isset($product['in_stock']) && $product['in_stock'])
                            <button type="button" class="btn btn-primary btn-sm add-to-cart"
                                    data-product-id="{{ $product['id'] ?? '' }}">
                                <i class="fas fa-shopping-cart"></i>
                                В корзину
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<style>
.similar-products {
    margin: 20px 0;
}

.similar-products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.product-card-mini {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 15px;
    transition: all 0.3s ease;
    background: #fff;
}

.product-card-mini:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.product-image {
    text-align: center;
    margin-bottom: 10px;
}

.product-image img {
    max-width: 100%;
    max-height: 80px;
    object-fit: contain;
    border-radius: 4px;
}

.product-image-placeholder {
    width: 80px;
    height: 80px;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: #6c757d;
}

.product-name {
    font-size: 0.9rem;
    margin-bottom: 5px;
    line-height: 1.2;
}

.product-name a {
    color: #495057;
    text-decoration: none;
}

.product-name a:hover {
    color: #007bff;
    text-decoration: underline;
}

.product-sku {
    margin-bottom: 8px;
}

.product-price {
    margin-bottom: 8px;
}

.product-price .price {
    font-weight: 600;
    color: #28a745;
    font-size: 1.1rem;
}

.product-stock {
    font-size: 0.85rem;
    margin-bottom: 10px;
}

.product-actions {
    display: flex;
    gap: 5px;
    flex-wrap: wrap;
}

.product-actions .btn {
    flex: 1;
    min-width: 0;
}

@media (max-width: 768px) {
    .similar-products-grid {
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 10px;
    }

    .product-card-mini {
        padding: 10px;
    }

    .product-name {
        font-size: 0.8rem;
    }

    .product-actions .btn {
        font-size: 0.75rem;
        padding: 0.25rem 0.5rem;
    }
}
</style>