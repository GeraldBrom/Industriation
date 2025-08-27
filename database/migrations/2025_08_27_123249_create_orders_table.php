<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique()->comment('Номер заказа');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('session_id')->nullable()->comment('ID сессии для анонимных заказов');
            
            // Данные покупателя (запеченные)
            $table->string('customer_inn', 12)->nullable()->comment('ИНН покупателя');
            $table->string('customer_kpp', 9)->nullable()->comment('КПП покупателя');
            $table->string('customer_first_name')->comment('Имя покупателя');
            $table->string('customer_last_name')->comment('Фамилия покупателя');
            $table->string('customer_phone', 20)->comment('Телефон покупателя');
            $table->string('customer_email')->comment('Email покупателя');
            
            // Доставка
            $table->enum('delivery_type', ['pickup', 'terminal'])->comment('Тип доставки');
            $table->string('delivery_city')->nullable()->comment('Город доставки');
            $table->text('delivery_address')->nullable()->comment('Адрес доставки');
            
            // Финансовые данные
            $table->decimal('subtotal', 15, 2)->comment('Сумма товаров без доставки');
            $table->decimal('delivery_cost', 10, 2)->default(0)->comment('Стоимость доставки');
            $table->decimal('total_amount', 15, 2)->comment('Общая сумма заказа');
            $table->string('currency', 3)->default('RUB')->comment('Валюта');
            
            // Статусы и временные метки
            $table->enum('status', [
                'pending',      // Ожидает подтверждения
                'confirmed',    // Подтвержден
                'processing',   // В обработке
                'shipped',      // Отгружен
                'delivered',    // Доставлен
                'cancelled',    // Отменен
                'refunded'      // Возвращен
            ])->default('pending')->comment('Статус заказа');
            
            $table->timestamp('confirmed_at')->nullable()->comment('Время подтверждения заказа');
            $table->timestamp('shipped_at')->nullable()->comment('Время отгрузки');
            $table->timestamp('delivered_at')->nullable()->comment('Время доставки');
            
            // Дополнительные поля
            $table->text('notes')->nullable()->comment('Примечания к заказу');
            $table->json('cart_snapshot')->nullable()->comment('Снимок корзины на момент заказа');
            
            $table->timestamps();
            
            // Индексы
            $table->index(['user_id', 'status']);
            $table->index(['session_id', 'status']);
            $table->index('order_number');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
