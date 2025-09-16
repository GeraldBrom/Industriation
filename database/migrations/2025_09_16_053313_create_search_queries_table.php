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
        Schema::create('search_queries', function (Blueprint $table) {
            $table->id();
            $table->string('query', 500);
            $table->integer('search_count')->default(1);
            $table->integer('results_count')->default(0);
            $table->integer('click_count')->default(0);
            $table->string('user_ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('last_searched_at');
            $table->timestamps();

            $table->index(['query', 'search_count']);
            $table->index('last_searched_at');
            $table->index('search_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_queries');
    }
};
