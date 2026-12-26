<?php

declare(strict_types = 1);

namespace App\Actions\Menus;

use App\Models\MealSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseDay
{
    public function __construct(private readonly CountReservedMeals $countReservedMeals) {}

    public function handle(string $date): void
    {
        DB::transaction(function () use ($date): void {
            MealSetting::query()->orderBy('id')->lockForUpdate()->get();

            if ($this->countReservedMeals->handle($date) > 0) {
                throw ValidationException::withMessages(['day' => __('This day has reservations and cannot be closed.')]);
            }

            DB::table('closed_days')->insertOrIgnore(['date' => $date, 'created_at' => now()]);
        });
    }
}
