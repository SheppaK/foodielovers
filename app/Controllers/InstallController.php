<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\InstallService;
use RuntimeException;
use Throwable;

final class InstallController extends Controller
{
    public function show(Request $request, array $params = []): void
    {
        if (InstallService::isInstalled()) {
            View::render('install/locked', ['title' => 'Installed'], 'layouts/minimal');
            return;
        }
        View::render('install/form', [
            'title' => 'Install',
            'error' => null,
            'suggestedUrl' => self::suggestedUrl(),
        ], 'layouts/minimal');
    }

    public function store(Request $request, array $params = []): void
    {
        if (InstallService::isInstalled()) {
            redirect('/');
        }
        try {
            $result = InstallService::run([
                'db_host' => $request->string('db_host'),
                'db_port' => $request->string('db_port'),
                'db_name' => $request->string('db_name'),
                'db_user' => (string) $request->input('db_user', 'root'),
                'db_pass' => (string) $request->input('db_pass', ''),
                'admin_first' => $request->string('admin_first'),
                'admin_last' => $request->string('admin_last'),
                'admin_email' => $request->string('admin_email'),
                'admin_phone' => $request->string('admin_phone'),
                'admin_password' => (string) $request->input('admin_password', ''),
                'admin_password_confirmation' => (string) $request->input('admin_password_confirmation', ''),
                'business_name' => $request->string('business_name'),
                'app_url' => $request->string('app_url'),
                'seed_demo' => $request->input('seed_demo') ? 1 : 0,
                'mail_driver' => 'log',
            ]);
            View::render('install/done', ['title' => 'Installed', 'result' => $result], 'layouts/minimal');
        } catch (RuntimeException $e) {
            Session::flash('_old', $request->except(['db_pass', 'admin_password', 'admin_password_confirmation', '_token']));
            View::render('install/form', [
                'title' => 'Install',
                'error' => $e->getMessage(),
                'suggestedUrl' => self::suggestedUrl(),
            ], 'layouts/minimal');
        } catch (Throwable $e) {
            log_error($e->getMessage());
            View::render('install/form', [
                'title' => 'Install',
                'error' => 'Installation failed. Check the database details and storage permissions.',
                'suggestedUrl' => self::suggestedUrl(),
            ], 'layouts/minimal');
        }
    }

    private static function suggestedUrl(): string
    {
        $scheme = is_https() ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host . (config('base_path') ?: '');
    }
}
