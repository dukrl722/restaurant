<?php

declare(strict_types = 1);

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(in_array($request->user()?->role, Role::staff(), true), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
