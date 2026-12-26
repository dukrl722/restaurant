<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('meal_settings', function (Blueprint $table) {
            $table->json('late_fees_cents')->nullable()->after('deadline');
        });

        foreach (DB::table('meal_settings')->get() as $setting) {
            $fees = array_fill_keys(['student', 'employee', 'visitor'], $setting->late_fee_cents);
            DB::table('meal_settings')->where('id', $setting->id)->update(['late_fees_cents' => json_encode($fees)]);
        }

        Schema::table('meal_settings', function (Blueprint $table) {
            $table->json('late_fees_cents')->nullable(false)->change();
            $table->dropColumn('late_fee_cents');
        });
    }

    public function down(): void
    {
        Schema::table('meal_settings', function (Blueprint $table) {
            $table->unsignedInteger('late_fee_cents')->default(0)->after('deadline');
        });

        foreach (DB::table('meal_settings')->get() as $setting) {
            DB::table('meal_settings')->where('id', $setting->id)->update(['late_fee_cents' => json_decode((string) $setting->late_fees_cents, true)['visitor']]);
        }

        Schema::table('meal_settings', function (Blueprint $table) {
            $table->unsignedInteger('late_fee_cents')->default(null)->change();
            $table->dropColumn('late_fees_cents');
        });
    }
};
