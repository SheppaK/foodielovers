<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\InstallService;
use App\Services\KcPayService;
use App\Services\MailService;
use App\Services\SecretBox;
use App\Services\ReportService;
use App\Services\SettingService;
use App\Services\UploadService;
use RuntimeException;

final class SystemController extends Controller
{
    public function promotions(Request $request, array $params = []): void
    {
        authorize('promotions.manage');
        View::render('admin/promotions', [
            'title' => 'Promotions',
            'coupons' => Database::fetchAll('SELECT * FROM coupons ORDER BY created_at DESC'),
            'edit' => $request->query('edit') ? Database::fetch('SELECT * FROM coupons WHERE id = :id', ['id' => (int) $request->query('edit')]) : null,
        ], 'layouts/admin');
    }

    public function savePromotion(Request $request, array $params = []): void
    {
        authorize('promotions.manage');
        $data = $this->validate($request, [
            'code' => 'required|max:40',
            'value' => 'required|numeric',
            'type' => 'required|in:percent,fixed',
            'applies_to' => 'required|in:order,delivery',
        ]);
        $payload = [
            'code' => strtoupper($data['code']),
            'description' => $request->string('description'),
            'type' => $data['type'],
            'applies_to' => $data['applies_to'],
            'value' => number_format((float) $data['value'], 2, '.', ''),
            'min_order' => number_format((float) $request->input('min_order', 0), 2, '.', ''),
            'usage_limit' => $request->string('usage_limit') === '' ? null : max(1, $request->int('usage_limit')),
            'per_user_limit' => max(1, $request->int('per_user_limit', 1)),
            'starts_at' => $request->string('starts_at') ?: null,
            'expires_at' => $request->string('expires_at') ?: null,
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];
        $id = $request->int('id');
        if ($id) {
            Database::update('coupons', $payload, 'id = :id', ['id' => $id]);
        } else {
            $id = Database::insert('coupons', $payload);
        }
        AuditService::log('coupon.save', 'coupon', $id);
        Session::flash('success', 'Promotion saved.');
        redirect('/admin/promotions');
    }

    public function deletePromotion(Request $request, array $params): void
    {
        authorize('promotions.manage');
        Database::update('coupons', ['is_active' => 0], 'id = :id', ['id' => (int) $params['id']]);
        AuditService::log('coupon.disable', 'coupon', (int) $params['id']);
        Session::flash('success', 'Promotion disabled.');
        redirect('/admin/promotions');
    }

    public function reports(Request $request, array $params = []): void
    {
        authorize('reports.view');
        $preset = $request->string('preset') ?: 'month';
        [$from, $to] = ReportService::bounds($preset, $request->string('from') ?: null, $request->string('to') ?: null);
        View::render('admin/reports', [
            'title' => 'Reports',
            'preset' => $preset,
            'from' => substr($from, 0, 10),
            'to' => substr($to, 0, 10),
            'report' => ReportService::sales($from, $to),
        ], 'layouts/admin');
    }

    public function export(Request $request, array $params = []): void
    {
        authorize('reports.view');
        [$from, $to] = ReportService::bounds($request->string('preset') ?: 'month', $request->string('from') ?: null, $request->string('to') ?: null);
        $report = ReportService::sales($from, $to);
        $type = $request->string('type') ?: 'sales';
        $rows = match ($type) {
            'products' => array_map(static fn ($row) => [$row['product_name'], $row['qty'], $row['revenue']], $report['products']),
            'categories' => array_map(static fn ($row) => [$row['name'], $row['qty'], $row['revenue']], $report['categories']),
            'customers' => array_map(static fn ($row) => [$row['name'], $row['email'], $row['orders'], $row['spent']], $report['customers']),
            default => array_map(static fn ($row) => [$row['day'], $row['orders'], $row['revenue']], $report['days']),
        };
        $headers = match ($type) {
            'products' => ['Product', 'Quantity', 'Revenue'],
            'categories' => ['Category', 'Quantity', 'Revenue'],
            'customers' => ['Customer', 'Email', 'Orders', 'Spent'],
            default => ['Day', 'Orders', 'Revenue'],
        };
        AuditService::log('report.export', 'report', $type);
        ReportService::csv('foodie-' . $type . '.csv', $headers, $rows);
    }

    public function settings(Request $request, array $params = []): void
    {
        if (!Auth::can('settings.manage') && !Auth::can('settings.system')) {
            abort(403, 'You cannot open settings.');
        }
        View::render('admin/settings', [
            'title' => 'Settings',
            'settings' => SettingService::all(),
            'hours' => SettingService::hours(),
            'kcpay' => KcPayService::publicConfig(),
        ], 'layouts/admin');
    }

    public function saveSettings(Request $request, array $params = []): void
    {
        authorize('settings.manage');
        $hours = [];
        foreach (['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'] as $day) {
            $hours[$day] = [$request->string($day . '_open') ?: '10:00', $request->string($day . '_close') ?: '22:00'];
        }
        $pairs = [
            'business_name' => $request->string('business_name'),
            'contact_email' => $request->string('contact_email'),
            'contact_phone' => $request->string('contact_phone'),
            'business_address' => $request->string('business_address'),
            'currency_code' => strtoupper($request->string('currency_code') ?: 'ZMW'),
            'currency_symbol' => $request->string('currency_symbol') ?: 'K',
            'delivery_fee' => number_format((float) $request->input('delivery_fee', 0), 2, '.', ''),
            'free_delivery_over' => number_format((float) $request->input('free_delivery_over', 0), 2, '.', ''),
            'min_order_value' => number_format((float) $request->input('min_order_value', 0), 2, '.', ''),
            'about_text' => $request->string('about_text'),
            'social_instagram' => $request->string('social_instagram'),
            'social_facebook' => $request->string('social_facebook'),
            'social_tiktok' => $request->string('social_tiktok'),
            'social_x' => $request->string('social_x'),
            'footer_visit_heading' => $request->string('footer_visit_heading') ?: 'Visit',
            'footer_explore_heading' => $request->string('footer_explore_heading') ?: 'Explore',
            'footer_social_heading' => $request->string('footer_social_heading') ?: 'Social',
            'footer_copyright' => $request->string('footer_copyright'),
            'opening_hours' => json_encode($hours),
        ];
        foreach (array_keys(SettingService::themeMap()) as $key) {
            $color = strtoupper($request->string($key));
            if (!preg_match('/^#[0-9A-F]{6}$/', $color)) {
                Session::flash('error', 'Choose a colour for every theme field.');
                back();
            }
            $pairs[$key] = $color;
        }
        $currentLogo = (string) setting('logo_path', '');
        try {
            $logo = UploadService::store($request->file('logo'), 'branding');
            if ($logo) {
                $this->deleteBranding($currentLogo);
                $pairs['logo_path'] = $logo;
            } elseif ($request->input('remove_logo')) {
                $this->deleteBranding($currentLogo);
                $pairs['logo_path'] = '';
            }
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
        SettingService::setMany($pairs);
        AuditService::log('settings.update', 'settings', null);
        Session::flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public function backup(Request $request, array $params = []): void
    {
        if (!Auth::can('settings.manage') && !Auth::can('settings.system')) {
            abort(403, 'You cannot download a database backup.');
        }
        try {
            BackupService::download();
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            redirect('/admin/settings');
        }
    }

    public function saveKcpay(Request $request, array $params = []): void
    {
        authorize('settings.system');
        $enabled = $request->input('kcpay_enabled') ? '1' : '0';
        $username = $request->string('kcpay_username');
        $product = $request->string('kcpay_product_reference');
        try {
            $base = KcPayService::baseUrl($request->string('kcpay_base_url'));
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            redirect('/admin/settings');
        }
        $password = trim((string) $request->input('kcpay_password', ''));
        $private = trim((string) $request->input('kcpay_private_key', ''));
        if (str_contains($password, "\n") || str_contains($private, "\n")) {
            Session::flash('error', 'Credentials cannot contain line breaks.');
            redirect('/admin/settings');
        }
        if ($enabled === '1' && ($username === '' || $product === '' || ($password === '' && setting('kcpay_password_enc', '') === ''))) {
            Session::flash('error', 'Username, password, and product reference are required before mobile money can be turned on.');
            redirect('/admin/settings');
        }
        $pairs = [
            'kcpay_enabled' => $enabled,
            'kcpay_mode' => $request->string('kcpay_mode') === 'production' ? 'production' : 'test',
            'kcpay_base_url' => $base,
            'kcpay_username' => $username,
            'kcpay_product_reference' => $product,
            'kcpay_public_key' => $request->string('kcpay_public_key'),
        ];
        if ($password !== '') {
            $pairs['kcpay_password_enc'] = SecretBox::encrypt($password);
            $pairs['kcpay_password_fp'] = SecretBox::fingerprint($password);
        }
        if ($private !== '') {
            $pairs['kcpay_private_key_enc'] = SecretBox::encrypt($private);
            $pairs['kcpay_private_key_fp'] = SecretBox::fingerprint($private);
        }
        SettingService::setMany($pairs);
        AuditService::log('kcpay.credentials', 'settings', null, [
            'enabled' => $enabled,
            'mode' => $pairs['kcpay_mode'],
            'username' => $username,
            'password_fp' => $pairs['kcpay_password_fp'] ?? (string) setting('kcpay_password_fp', ''),
        ]);
        Session::flash('success', 'KC Pay credentials saved. The password and private key are encrypted and will not be shown again.');
        redirect('/admin/settings');
    }

    public function testMail(Request $request, array $params = []): void
    {
        authorize('settings.system');
        $email = strtolower($request->string('test_email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Enter a valid email address for the test.');
            redirect('/admin/settings');
        }
        $attempts = array_values(array_filter(
            (array) Session::get('mail_test_attempts', []),
            static fn ($time) => (int) $time > time() - 900
        ));
        if (count($attempts) >= 5) {
            Session::flash('error', 'Too many mail tests. Wait 15 minutes and try again.');
            redirect('/admin/settings');
        }
        $attempts[] = time();
        Session::set('mail_test_attempts', $attempts);
        $result = MailService::probe($email);
        AuditService::log('mail.test', 'mail', null, ['to' => $email, 'ok' => $result['ok'], 'driver' => $result['driver']]);
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/admin/settings');
    }

    public function saveSystem(Request $request, array $params = []): void
    {
        authorize('settings.system');
        $pairs = [
            'MAIL_DRIVER' => $request->string('mail_driver') === 'smtp' ? 'smtp' : 'log',
            'MAIL_HOST' => $request->string('mail_host'),
            'MAIL_PORT' => $request->string('mail_port') ?: '587',
            'MAIL_USERNAME' => $request->string('mail_username'),
            'MAIL_ENCRYPTION' => $request->string('mail_encryption') ?: 'tls',
            'MAIL_FROM_ADDRESS' => $request->string('mail_from'),
            'MAIL_FROM_NAME' => $request->string('mail_from_name') ?: 'Foodie Lovers',
            'PAYMENT_COD_ENABLED' => $request->input('cod') ? 'true' : 'false',
            'PAYMENT_COC_ENABLED' => $request->input('coc') ? 'true' : 'false',
            'PAYMENT_MANUAL_ENABLED' => $request->input('manual') ? 'true' : 'false',
            'FLUTTERWAVE_ENABLED' => $request->input('flutterwave') ? 'true' : 'false',
            'FLUTTERWAVE_PUBLIC_KEY' => $request->string('flutterwave_public'),
        ];
        if ($request->string('mail_password') !== '') {
            $pairs['MAIL_PASSWORD'] = (string) $request->input('mail_password');
        }
        if ($request->string('flutterwave_secret') !== '') {
            $pairs['FLUTTERWAVE_SECRET_KEY'] = (string) $request->input('flutterwave_secret');
        }
        if ($request->string('flutterwave_hash') !== '') {
            $pairs['FLUTTERWAVE_WEBHOOK_HASH'] = (string) $request->input('flutterwave_hash');
        }
        InstallService::updateEnv($pairs);
        AuditService::log('settings.system', 'settings', null);
        Session::flash('success', 'System settings saved in the environment file. Secrets are not shown again.');
        redirect('/admin/settings');
    }

    public function audit(Request $request, array $params = []): void
    {
        authorize('audit.view');
        $logs = Database::fetchAll(
            'SELECT a.*, u.email FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 150'
        );
        View::render('admin/audit', ['title' => 'Audit log', 'logs' => $logs], 'layouts/admin');
    }

    private function deleteBranding(string $path): void
    {
        if (!str_starts_with($path, 'uploads/branding/')) {
            return;
        }
        $full = base_path('public/assets/' . $path);
        if (is_file($full)) {
            unlink($full);
        }
    }
}
