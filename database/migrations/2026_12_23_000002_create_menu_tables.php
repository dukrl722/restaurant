<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('meal_settings', function (Blueprint $table) {
            $table->id();
            $table->string('meal')->unique();
            $table->unsignedInteger('price_cents');
            $table->string('deadline', 5);
            $table->unsignedInteger('late_fee_cents');
            $table->timestamps();
        });

        // Valores iniciais; a administração altera em "Preços e prazos".
        DB::table('meal_settings')->insert([
            ['meal' => 'lunch', 'price_cents' => 2200, 'deadline' => '10:00', 'late_fee_cents' => 800, 'created_at' => now(), 'updated_at' => now()],
            ['meal' => 'dinner', 'price_cents' => 2600, 'deadline' => '16:00', 'late_fee_cents' => 800, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('dishes', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('meal');
            $table->string('name', 120);
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->index(['date', 'meal']);
        });

        Schema::create('closed_days', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closed_days');
        Schema::dropIfExists('dishes');
        Schema::dropIfExists('meal_settings');
    }
};
