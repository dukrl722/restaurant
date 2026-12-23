<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Sem sinal: o banco recusa qualquer débito que deixe o saldo negativo.
            $table->unsignedInteger('balance_cents')->default(0)->after('active');
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->string('meal');
            $table->string('time', 5);
            $table->unsignedSmallInteger('seats');
            $table->timestamps();
            $table->unique(['meal', 'time']);
        });

        // Valores iniciais; a administração altera em "Preços e horários".
        foreach (['lunch' => ['11:30', '12:00', '12:30', '13:00'], 'dinner' => ['18:30', '19:00', '19:30', '20:00']] as $meal => $times) {
            foreach ($times as $time) {
                DB::table('time_slots')->insert(['meal' => $meal, 'time' => $time, 'seats' => 30, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->string('meal');
            $table->string('time', 5);
            $table->unsignedTinyInteger('quantity');
            $table->unsignedInteger('unit_price_cents');
            $table->unsignedInteger('late_fee_cents');
            $table->unsignedInteger('total_cents');
            $table->string('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['date', 'meal', 'time']);
        });

        Schema::create('reservation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dish_id')->nullable()->constrained()->nullOnDelete();
            $table->string('dish_name', 120);
            $table->unsignedTinyInteger('quantity');
        });

        Schema::create('balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type');
            $table->integer('amount_cents');
            $table->unsignedInteger('balance_after_cents');
            $table->string('title');
            $table->string('detail', 1000)->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_entries');
        Schema::dropIfExists('reservation_items');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('time_slots');
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('balance_cents'));
    }
};
