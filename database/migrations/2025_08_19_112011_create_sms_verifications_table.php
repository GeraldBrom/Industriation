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
        Schema::create('sms_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('phone_number', 15)->index(); // Российский номер телефона
            $table->string('code', 6); // 6-значный SMS код
            $table->string('session_id', 64)->index(); // Идентификатор сессии
            $table->enum('status', ['pending', 'verified', 'expired', 'failed'])->default('pending');
            $table->integer('attempt_count')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('expires_at'); // Время истечения кода
            $table->timestamps();

            // Индексы для быстрого поиска
            $table->index(['phone_number', 'status']);
            $table->index(['phone_number', 'code']);
            $table->index(['session_id', 'created_at']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_verifications');
    }
};
