<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservations:remind')->everyFiveMinutes()->withoutOverlapping(10);
