<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;

final class StaffMiddleware
{
    public function handle(Request $request, callable $next, ?string $argument = null): void
    {
        Auth::requireAuth();
        if (!is_staff()) {
            abort(403, 'The kitchen and back office are for staff only.');
        }
        $next($request);
    }
}
