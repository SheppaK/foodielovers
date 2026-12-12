<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

final class RoleMiddleware
{
    public function handle(Request $request, callable $next, ?string $argument = null): void
    {
        $roles = array_filter(explode('|', (string) $argument));
        Auth::requireRole($roles);
        $next($request);
    }
}
