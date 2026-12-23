<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['dish_id', 'dish_name', 'quantity'])]
class ReservationItem extends Model
{
    public $timestamps = false;
}
