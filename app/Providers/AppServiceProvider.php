<?php

declare(strict_types = 1);

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::bind('date', function (string $value): CarbonImmutable {
            abort_unless(CarbonImmutable::canBeCreatedFromFormat($value, 'Y-m-d'), Response::HTTP_NOT_FOUND);
            $day = CarbonImmutable::parse($value);
            abort_unless($day->toDateString() === $value, Response::HTTP_NOT_FOUND);

            return $day;
        });
    }
}
