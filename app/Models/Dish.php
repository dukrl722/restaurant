<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\Meal;
use Database\Factories\DishFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['date', 'meal', 'name', 'description', 'position'])]
class Dish extends Model
{
    /** @use HasFactory<DishFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['date' => 'immutable_date:Y-m-d', 'meal' => Meal::class];
    }
}
