<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reservation_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('comment', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservation_items', fn(Blueprint $table) => $table->dropColumn(['rating', 'comment']));
    }
};
