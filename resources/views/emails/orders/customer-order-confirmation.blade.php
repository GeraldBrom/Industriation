<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение заказа №{{ $order['order_number'] }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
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
            background-color: #007bff;
            color: white;
            padding: 30px 20px;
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
        .content {
            padding: 30px 20px;
        }
        .order-info {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .order-info h3 {
            margin: 0 0 15px 0;
            color: #495057;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .info-row:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 16px;
            color: #007bff;
        }
        .info-label {
            font-weight: bold;
            color: #495057;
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
        .item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .item:last-child {
            border-bottom: none;
        }
        .item-info {
            flex: 1;
        }
        .item-name {
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        .item-details {
            font-size: 14px;
            color: #6c757d;
        }
        .item-price {
            text-align: right;
            font-weight: bold;
            color: #007bff;
        }
        .delivery-section {
            background-color: #e3f2fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #2196f3;
        }
        .delivery-section h3 {
            margin: 0 0 15px 0;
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
        .next-steps {
            background-color: #fff3cd;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin-bottom: 25px;
        }
        .next-steps h3 {
            margin: 0 0 15px 0;
            color: #856404;
        }
        .next-steps ul {
            margin: 0;
            padding-left: 20px;
        }
        .next-steps li {
            margin-bottom: 8px;
            color: #856404;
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
        .contact-info {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #dee2e6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>✅ Заказ успешно оформлен!</h1>
            <p>Спасибо за ваш заказ в магазине "Промышленная автоматизация"</p>
        </div>

        <div class="content">
            <div class="order-info">
                <h3>📋 Информация о заказе</h3>
                <div class="info-row">
                    <span class="info-label">Номер заказа:</span>
                    <span>{{ $order['order_number'] }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Дата заказа:</span>
                    <span>
                        @php
                            $dateTime = \Carbon\Carbon::parse($order['created_at'])->setTimezone('Europe/Moscow');
                            echo $dateTime->format('d.m.Y H:i') . ' (МСК)';
                        @endphp
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Статус:</span>
                    <span>{{ $order['status_label'] ?? 'Новый' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Общая сумма:</span>
                    <span>
                        @if(!$order['total_amount'] || $order['total_amount'] == 0)
                            Под заказ
                        @else
                            {{ number_format($order['total_amount'], 0, ',', ' ') }} ₽
                        @endif
                    </span>
                </div>
            </div>

            <div class="items-section">
                <h3>🛒 Товары в заказе</h3>
                @foreach($order['items'] as $item)
                <div class="item">
                    <div class="item-info">
                        <div class="item-name">{{ $item['product_name'] }}</div>
                        <div class="item-details">
                            Количество: {{ $item['quantity'] }} {{ $item['unit'] ?? 'шт.' }}
                            @if(isset($item['product_article']) && $item['product_article'])
                                • Артикул: {{ $item['product_article'] }}
                            @endif
                        </div>
                    </div>
                    <div class="item-price">
                        @if(!$item['price'] || $item['price'] == 0)
                            Под заказ
                        @else
                            {{ number_format($item['price'] * $item['quantity'], 0, ',', ' ') }} ₽
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            <div class="delivery-section">
                <h3>🚚 Доставка</h3>
                <p><strong>Способ доставки:</strong> {{ $order['delivery_type_label'] ?? $order['delivery_type'] }}</p>
                @if(isset($order['delivery_city']) && $order['delivery_city'])
                    <p><strong>Город:</strong> {{ $order['delivery_city'] }}</p>
                @endif
                @if(isset($order['delivery_address']) && $order['delivery_address'])
                    <p><strong>Адрес:</strong> {{ $order['delivery_address'] }}</p>
                @endif
            </div>

            <div class="customer-section">
                <h3>👤 Данные покупателя</h3>
                <p><strong>Имя:</strong> {{ $order['customer_first_name'] }} {{ $order['customer_last_name'] }}</p>
                <p><strong>Телефон:</strong> {{ $order['customer_phone'] }}</p>
                <p><strong>Email:</strong> {{ $order['customer_email'] }}</p>
                @if(isset($order['customer_inn']) && $order['customer_inn'])
                    <p><strong>ИНН:</strong> {{ $order['customer_inn'] }}</p>
                @endif
                @if(isset($order['customer_kpp']) && $order['customer_kpp'])
                    <p><strong>КПП:</strong> {{ $order['customer_kpp'] }}</p>
                @endif
            </div>

            @if(isset($order['notes']) && $order['notes'])
            <div class="delivery-section">
                <h3>💬 Комментарий к заказу</h3>
                <p>{{ $order['notes'] }}</p>
            </div>
            @endif

            <div class="next-steps">
                <h3>📞 Что дальше?</h3>
                <ul>
                    <li>В ближайшее время с вами свяжется наш менеджер для уточнения деталей заказа</li>
                    <li>Мы подготовим коммерческое предложение и счет на оплату</li>
                    <li>После оплаты мы приступим к комплектации и отгрузке товара</li>
                    <li>Вы получите уведомление о готовности заказа к отправке</li>
                </ul>
            </div>
        </div>

        <div class="footer">
            <div class="contact-info">
                <p><strong>Контакты для связи:</strong></p>
                <p>📞 Телефон: +7 (XXX) XXX-XX-XX</p>
                <p>📧 Email: info@industriation.ru</p>
                <p>🌐 Сайт: www.industriation.ru</p>
            </div>
            <p style="margin-top: 20px;">Это автоматическое уведомление. Пожалуйста, не отвечайте на это письмо.</p>
        </div>
    </div>
</body>
</html>
