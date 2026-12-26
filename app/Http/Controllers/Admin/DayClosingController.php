<?php

declare(strict_types = 1);

namespace App\Http\Controllers\Admin;

use App\Actions\Menus\CloseDay;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class DayClosingController extends Controller
{
    public function store(CarbonImmutable $date, CloseDay $closeDay): RedirectResponse
    {
        $closeDay->handle($date->toDateString());

        return back()->with('status', __('Day closed.'));
    }
}
