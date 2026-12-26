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
            $table->string('category')->default('student')->after('role');
        });

        Schema::table('meal_settings', function (Blueprint $table) {
            $table->json('prices_cents')->nullable()->after('meal');
        });

        foreach (DB::table('meal_settings')->get() as $setting) {
            $prices = array_fill_keys(['student', 'employee', 'visitor'], $setting->price_cents);
            DB::table('meal_settings')->where('id', $setting->id)->update(['prices_cents' => json_encode($prices)]);
        }

        Schema::table('meal_settings', function (Blueprint $table) {
            $table->json('prices_cents')->nullable(false)->change();
            $table->dropColumn('price_cents');
        });
    }

    public function down(): void
    {
        Schema::table('meal_settings', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->default(0)->after('meal');
        });

        foreach (DB::table('meal_settings')->get() as $setting) {
            DB::table('meal_settings')->where('id', $setting->id)->update(['price_cents' => json_decode((string) $setting->prices_cents, true)['visitor']]);
        }

        Schema::table('meal_settings', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->default(null)->change();
            $table->dropColumn('prices_cents');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }
};
