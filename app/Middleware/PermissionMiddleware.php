<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

final class PermissionMiddleware
{
    public function handle(Request $request, callable $next, ?string $argument = null): void
    {
        Auth::requireAuth();
        $permissions = array_filter(explode('|', (string) $argument));
        foreach ($permissions as $permission) {
            if (Auth::can($permission)) {
                $next($request);
                return;
            }
        }
        abort(403, 'You do not have permission to do that.');
    }
}
