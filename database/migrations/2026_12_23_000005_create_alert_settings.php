<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Uma linha só; a administração altera em "Preços e horários".
        Schema::create('alert_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('low_balance_cents');
            $table->unsignedTinyInteger('reminder_hours');
            $table->timestamps();
        });
        DB::table('alert_settings')->insert(['low_balance_cents' => 3000, 'reminder_hours' => 2, 'created_at' => now(), 'updated_at' => now()]);

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('low_balance_alert')->default(true);
            $table->boolean('deadline_reminder')->default(false);
            $table->timestamp('low_balance_notified_at')->nullable();
        });

        // Garante um lembrete por cliente, dia e refeição.
        Schema::create('deadline_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('meal');
            $table->unique(['user_id', 'date', 'meal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deadline_reminders');
        Schema::table('users', fn(Blueprint $table) => $table->dropColumn(['low_balance_alert', 'deadline_reminder', 'low_balance_notified_at']));
        Schema::dropIfExists('alert_settings');
    }
};
