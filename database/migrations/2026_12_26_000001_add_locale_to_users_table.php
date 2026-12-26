<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private const array TITLES = [
        'Créditos adicionados'               => 'Credits added',
        'Créditos retirados'                 => 'Credits removed',
        'Reserva cancelada'                  => 'Reservation cancelled',
        'Reserva alterada'                   => 'Reservation changed',
        'Reserva cancelada pelo restaurante' => 'Reservation cancelled by the restaurant',
    ];

    public function up(): void
    {
        Schema::table('users', fn(Blueprint $table) => $table->string('locale', 5)->nullable());

        foreach (self::TITLES as $portuguese => $english) {
            DB::table('balance_entries')->where('title', $portuguese)->update(['title' => $english]);
        }
    }

    public function down(): void
    {
        foreach (self::TITLES as $portuguese => $english) {
            DB::table('balance_entries')->where('title', $english)->update(['title' => $portuguese]);
        }

        Schema::table('users', fn(Blueprint $table) => $table->dropColumn('locale'));
    }
};
