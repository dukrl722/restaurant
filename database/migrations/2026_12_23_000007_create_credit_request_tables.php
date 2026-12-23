<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Uma linha só; a administração altera em "Créditos".
        Schema::create('credit_settings', function (Blueprint $table) {
            $table->id();
            $table->string('instructions', 1000)->nullable();
            $table->timestamps();
        });
        DB::table('credit_settings')->insert(['created_at' => now(), 'updated_at' => now()]);

        Schema::create('credit_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('status')->default('pending')->index();
            $table->string('reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_requests');
        Schema::dropIfExists('credit_settings');
    }
};
