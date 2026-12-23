<?php

declare(strict_types = 1);

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDayIsNotPast
{
    public function handle(Request $request, Closure $next): Response
    {
        $day = $request->route('date');
        abort_if($day instanceof CarbonImmutable && $day->isBefore(CarbonImmutable::today()), Response::HTTP_FORBIDDEN, 'Dias passados não podem ser alterados.');

        return $next($request);
    }
}
