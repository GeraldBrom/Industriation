<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новый заказ №{{ $order['order_number'] }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 700px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 25px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        .urgent-notice {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            margin: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #ffc107;
        }
        .urgent-notice strong {
            color: #856404;
            font-size: 16px;
        }
        .content {
            padding: 20px;
        }
        .order-summary {
            background-color: #e3f2fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #2196f3;
        }
        .order-summary h3 {
            margin: 0 0 15px 0;
            color: #1976d2;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .summary-item {
            background-color: white;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #bbdefb;
        }
        .summary-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #1976d2;
        }
        .customer-section {
            background-color: #f1f8e9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #4caf50;
        }
        .customer-section h3 {
            margin: 0 0 15px 0;
            color: #388e3c;
        }
        .customer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .customer-field {
            margin-bottom: 10px;
        }
        .customer-label {
            font-weight: bold;
            color: #388e3c;
            display: block;
            margin-bottom: 3px;
        }
        .customer-value {
            color: #333;
            background-color: white;
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #c8e6c9;
        }
        .items-section {
            margin-bottom: 25px;
        }
        .items-section h3 {
            margin: 0 0 20px 0;
            color: #495057;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .items-table th {
            background-color: #007bff;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }
        .items-table tr:last-child td {
            border-bottom: none;
        }
        .items-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .item-name {
            font-weight: bold;
            color: #333;
        }
        .item-article {
            font-size: 12px;
            color: #6c757d;
            margin-top: 3px;
        }
        .price-cell {
            text-align: right;
            font-weight: bold;
            color: #007bff;
        }
        .total-row {
            background-color: #e3f2fd !important;
            font-weight: bold;
            font-size: 16px;
        }
        .total-row td {
            border-top: 2px solid #007bff;
            color: #1976d2;
        }
        .delivery-section {
            background-color: #fff3e0;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #ff9800;
        }
        .delivery-section h3 {
            margin: 0 0 15px 0;
            color: #f57c00;
        }
        .actions-section {
            background-color: #ffebee;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #f44336;
        }
        .actions-section h3 {
            margin: 0 0 15px 0;
            color: #d32f2f;
        }
        .actions-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .actions-list li {
            background-color: white;
            margin-bottom: 8px;
            padding: 10px 15px;
            border-radius: 6px;
            border-left: 3px solid #f44336;
            color: #d32f2f;
            font-weight: 500;
        }
        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #dee2e6;
        }
        .footer p {
            margin: 5px 0;
            font-size: 14px;
            color: #6c757d;
        }
        .system-info {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚨 НОВЫЙ ЗАКАЗ!</h1>
            <p>Получен заказ №{{ $order['order_number'] }} на сайте</p>
        </div>

        <div class="urgent-notice">
            <strong>⚡ ТРЕБУЕТ ВНИМАНИЯ!</strong><br>
            Новый заказ ожидает обработки. Свяжитесь с клиентом в течение 1 часа.
        </div>

        <div class="content">
            <div class="order-summary">
                <h3>📊 Сводка по заказу</h3>
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-label">Номер заказа</div>
                        <div class="summary-value">{{ $order['order_number'] }}</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Общая сумма</div>
                        <div class="summary-value">
                            @if(!$order['total_amount'] || $order['total_amount'] == 0)
                                Под заказ
                            @else
                                {{ number_format($order['total_amount'], 0, ',', ' ') }} ₽
                            @endif
                        </div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Количество товаров</div>
                        <div class="summary-value">{{ count($order['items']) }} поз.</div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Дата заказа</div>
                        <div class="summary-value">
                            @php
                                $dateTime = \Carbon\Carbon::parse($order['created_at'])->setTimezone('Europe/Moscow');
                                echo $dateTime->format('d.m.Y H:i');
                            @endphp
                        </div>
                    </div>
                </div>
            </div>

            <div class="customer-section">
                <h3>👤 Данные клиента</h3>
                <div class="customer-grid">
                    <div>
                        <div class="customer-field">
                            <span class="customer-label">Имя:</span>
                            <div class="customer-value">{{ $order['customer_first_name'] }} {{ $order['customer_last_name'] }}</div>
                        </div>
                        <div class="customer-field">
                            <span class="customer-label">Телефон:</span>
                            <div class="customer-value">
                                <a href="tel:{{ $order['customer_phone'] }}" style="color: #388e3c; text-decoration: none;">
                                    {{ $order['customer_phone'] }}
                                </a>
                            </div>
                        </div>
                        <div class="customer-field">
                            <span class="customer-label">Email:</span>
                            <div class="customer-value">
                                <a href="mailto:{{ $order['customer_email'] }}" style="color: #388e3c; text-decoration: none;">
                                    {{ $order['customer_email'] }}
                                </a>
                            </div>
                        </div>
                    </div>
                    <div>
                        @if(isset($order['customer_inn']) && $order['customer_inn'])
                        <div class="customer-field">
                            <span class="customer-label">ИНН:</span>
                            <div class="customer-value">{{ $order['customer_inn'] }}</div>
                        </div>
                        @endif
                        @if(isset($order['customer_kpp']) && $order['customer_kpp'])
                        <div class="customer-field">
                            <span class="customer-label">КПП:</span>
                            <div class="customer-value">{{ $order['customer_kpp'] }}</div>
                        </div>
                        @endif
                        @if(isset($order['user_id']) && $order['user_id'])
                        <div class="customer-field">
                            <span class="customer-label">ID пользователя:</span>
                            <div class="customer-value">{{ $order['user_id'] }}</div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="delivery-section">
                <h3>🚚 Информация о доставке</h3>
                <p><strong>Способ доставки:</strong> {{ $order['delivery_type_label'] ?? $order['delivery_type'] }}</p>
                @if(isset($order['delivery_city']) && $order['delivery_city'])
                    <p><strong>Город доставки:</strong> {{ $order['delivery_city'] }}</p>
                @endif
                @if(isset($order['delivery_address']) && $order['delivery_address'])
                    <p><strong>Адрес доставки:</strong> {{ $order['delivery_address'] }}</p>
                @endif
            </div>

            @if(isset($order['notes']) && $order['notes'])
            <div class="delivery-section">
                <h3>💬 Комментарий клиента</h3>
                <p style="background-color: white; padding: 15px; border-radius: 6px; border: 1px solid #ffcc02; font-style: italic;">
                    "{{ $order['notes'] }}"
                </p>
            </div>
            @endif

            <div class="items-section">
                <h3>🛒 Состав заказа</h3>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;">Товар</th>
                            <th style="width: 15%;">Кол-во</th>
                            <th style="width: 15%;">Цена за ед.</th>
                            <th style="width: 20%;">Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order['items'] as $item)
                        <tr>
                            <td>
                                <div class="item-name">{{ $item['product_name'] }}</div>
                                @if(isset($item['product_article']) && $item['product_article'])
                                    <div class="item-article">Артикул: {{ $item['product_article'] }}</div>
                                @endif
                            </td>
                            <td>{{ $item['quantity'] }} {{ $item['unit'] ?? 'шт.' }}</td>
                            <td class="price-cell">
                                @if(!$item['price'] || $item['price'] == 0)
                                    Под заказ
                                @else
                                    {{ number_format($item['price'], 0, ',', ' ') }} ₽
                                @endif
                            </td>
                            <td class="price-cell">
                                @if(!$item['price'] || $item['price'] == 0)
                                    Под заказ
                                @else
                                    {{ number_format($item['price'] * $item['quantity'], 0, ',', ' ') }} ₽
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="3"><strong>ИТОГО:</strong></td>
                            <td class="price-cell">
                                <strong>
                                    @if(!$order['total_amount'] || $order['total_amount'] == 0)
                                        Под заказ
                                    @else
                                        {{ number_format($order['total_amount'], 0, ',', ' ') }} ₽
                                    @endif
                                </strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="actions-section">
                <h3>📋 Необходимые действия</h3>
                <ul class="actions-list">
                    <li>📞 Связаться с клиентом в течение 1 часа</li>
                    <li>📄 Подготовить коммерческое предложение</li>
                    <li>💰 Выставить счет на оплату</li>
                    <li>📦 Проверить наличие товаров на складе</li>
                    <li>⏰ Согласовать сроки поставки</li>
                    <li>✅ Обновить статус заказа в системе</li>
                </ul>
            </div>
        </div>

        <div class="footer">
            <p><strong>Система управления заказами "Промышленная автоматизация"</strong></p>
            <div class="system-info">
                <p>Заказ создан: {{ \Carbon\Carbon::parse($order['created_at'])->setTimezone('Europe/Moscow')->format('d.m.Y H:i:s') }} (МСК)</p>
                <p>IP адрес клиента: {{ request()->ip() ?? 'Не определен' }}</p>
                <p>User Agent: {{ request()->userAgent() ?? 'Не определен' }}</p>
            </div>
        </div>
    </div>
</body>
</html>
