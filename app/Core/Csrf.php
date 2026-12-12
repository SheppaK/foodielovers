<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(Request $request): void
    {
        $sent = (string) $request->input('_token', '');
        if ($sent === '') {
            $sent = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        }
        $known = (string) ($_SESSION['_csrf'] ?? '');
        if ($known === '' || $sent === '' || !hash_equals($known, $sent)) {
            if ($request->wantsJson()) {
                json_response(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.'], 419);
            }
            Session::flash('error', 'Your session expired. Please try again.');
            back();
        }
    }
}
