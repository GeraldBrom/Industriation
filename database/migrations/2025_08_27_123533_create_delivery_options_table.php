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
        Schema::create('delivery_options', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Название способа доставки');
            $table->string('code')->unique()->comment('Код способа доставки');
            $table->text('description')->nullable()->comment('Описание способа доставки');
            $table->decimal('price', 10, 2)->default(0)->comment('Стоимость доставки');
            $table->boolean('requires_city')->default(false)->comment('Требует указания города');
            $table->boolean('requires_address')->default(false)->comment('Требует указания адреса');
            $table->boolean('is_active')->default(true)->comment('Активен ли способ доставки');
            $table->integer('sort_order')->default(0)->comment('Порядок сортировки');
            $table->timestamps();
            
            // Индексы
            $table->index('code');
            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_options');
    }
};
