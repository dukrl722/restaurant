<?php

declare(strict_types = 1);

namespace Database\Seeders;

use App\Enums\Meal;
use App\Models\Dish;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoMenuSeeder extends Seeder
{
    private const array DISHES = [
        'lunch' => [
            [['Frango grelhado', 'Arroz, feijão, farofa e salada'], ['Lasanha de berinjela', 'Vegetariano, com salada verde']],
            [['Carne de panela', 'Arroz, feijão, mandioca e salada'], ['Moqueca de banana-da-terra', 'Vegano, com arroz e farofa']],
            [['Peixe ao forno', 'Arroz, purê de batata e legumes'], ['Estrogonofe de cogumelos', 'Vegetariano, com arroz e batata palha']],
        ],
        'dinner' => [
            [['Escondidinho de carne', 'Com arroz e salada'], ['Risoto de abóbora', 'Vegetariano, com salada verde']],
            [['Massa ao molho bolonhesa', 'Com queijo ralado e salada'], ['Curry de grão-de-bico', 'Vegano, com arroz']],
            [['Sopa de legumes com frango', 'Com pão da casa'], ['Omelete de ervas', 'Vegetariano, com legumes']],
        ],
    ];

    public function run(?CarbonImmutable $from = null, int $days = 5): void
    {
        $day = $from ?? CarbonImmutable::today();

        for ($i = 0; $i < $days; $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }

            foreach (Meal::cases() as $meal) {
                if (Dish::query()->where('date', $day->toDateString())->where('meal', $meal)->exists()) {
                    continue;
                }

                foreach (self::DISHES[$meal->value][$i % 3] as $position => [$name, $description]) {
                    Dish::query()->create(['date' => $day->toDateString(), 'meal' => $meal, 'name' => $name, 'description' => $description, 'position' => $position]);
                }
            }

            $i++;
        }
    }
}
