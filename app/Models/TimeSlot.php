<?php

namespace App\Models;

use App\Enums\Meal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['meal', 'time', 'seats'])]
class TimeSlot extends Model
{
    protected function casts(): array
    {
        return ['meal' => Meal::class, 'seats' => 'integer'];
    }
}
