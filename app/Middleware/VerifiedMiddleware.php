<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;

final class VerifiedMiddleware
{
    public function handle(Request $request, callable $next, ?string $argument = null): void
    {
        Auth::requireAuth();
        $user = Auth::user();
        if (empty($user['email_verified_at'])) {
            Session::flash('error', 'Verify your email before placing an order.');
            redirect('/account');
        }
        $next($request);
    }
}
