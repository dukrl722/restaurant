<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Preço de cada refeição, na ordem em que entrou. Vazio: todas custaram unit_price_cents.
        Schema::table('reservations', fn(Blueprint $table) => $table->json('meal_prices')->nullable());
    }

    public function down(): void
    {
        Schema::table('reservations', fn(Blueprint $table) => $table->dropColumn('meal_prices'));
    }
};
