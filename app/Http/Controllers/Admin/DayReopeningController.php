<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DayReopeningController extends Controller
{
    public function store(CarbonImmutable $date): RedirectResponse
    {
        DB::table('closed_days')->where('date', $date->toDateString())->delete();

        return back()->with('status', __('Day opened.'));
    }
}
