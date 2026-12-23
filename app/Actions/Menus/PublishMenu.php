<?php

declare(strict_types = 1);

namespace App\Actions\Menus;

use App\Enums\Meal;
use App\Models\Dish;
use App\Models\MealSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishMenu
{
    public function __construct(private readonly CountReservedPortions $countReservedPortions) {}

    /** @param  list<array{id?: int|null, name: string, description?: string|null}>  $dishes */
    public function handle(string $date, Meal $meal, array $dishes): void
    {
        $scope = ['date' => $date, 'meal' => $meal->value];

        DB::transaction(function () use ($dishes, $scope, $meal): void {
            // Mesma trava usada ao reservar: nenhuma reserva entra durante a troca do cardápio.
            MealSetting::query()->where('meal', $meal)->lockForUpdate()->firstOrFail();

            $names = array_column($dishes, 'name', 'id');

            foreach (Dish::query()->where($scope)->get() as $dish) {
                $changed = ($names[$dish->id] ?? null) !== $dish->name;

                if ($changed && $this->countReservedPortions->handle($dish) > 0) {
                    throw ValidationException::withMessages(['dishes' => "\"{$dish->name}\" tem reservas. Não pode ser removido nem mudar de nome."]);
                }
            }

            Dish::query()->where($scope)->whereNotIn('id', array_filter(array_column($dishes, 'id')))->delete();

            foreach ($dishes as $position => $dish) {
                Dish::query()->updateOrCreate(['id' => $dish['id'] ?? null, ...$scope], [
                    'name' => $dish['name'],
                    'description' => $dish['description'] ?? null,
                    'position' => $position,
                ]);
            }
        });
    }
}
