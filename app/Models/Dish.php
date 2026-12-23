<?php

namespace App\Models;

use App\Enums\Meal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['date', 'meal', 'name', 'description', 'position'])]
class Dish extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d', 'meal' => Meal::class];
    }
}
