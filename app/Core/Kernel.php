<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\InstallService;
use Throwable;

final class Kernel
{
    public static function handle(): void
    {
        self::securityHeaders();
        Session::start();
        $flashes = Session::pullFlashes();
        View::share('_errors', $flashes['errors'] ?? []);
        View::share('_old', $flashes['_old'] ?? []);
        View::share('_success', $flashes['success'] ?? null);
        View::share('_error', $flashes['error'] ?? null);
        View::share('_warning', $flashes['warning'] ?? null);
        View::share('_dev_link', $flashes['dev_link'] ?? null);

        $request = Request::capture();

        if (!InstallService::isInstalled() && !str_starts_with($request->path(), '/install')) {
            redirect('/install');
        }

        if ($request->isPost() && !str_starts_with($request->path(), '/webhooks')) {
            Csrf::verify($request);
        }

        try {
            $router = new Router();
            require base_path('routes/web.php');
            $router->dispatch($request);
        } catch (Throwable $e) {
            self::renderException($e, $request);
        }
    }

    private static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    }

    private static function renderException(Throwable $e, Request $request): void
    {
        log_error($e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
        if ($request->wantsJson()) {
            $message = config('app.debug') ? $e->getMessage() : 'Something went wrong.';
            json_response(['ok' => false, 'message' => $message], 500);
        }
        http_response_code(500);
        $message = config('app.debug') ? $e->getMessage() : 'Something went wrong on our side. Please try again.';
        try {
            View::render('errors/500', ['message' => $message, 'code' => 500], 'layouts/minimal');
        } catch (Throwable) {
            echo 'Something went wrong.';
        }
    }
}
