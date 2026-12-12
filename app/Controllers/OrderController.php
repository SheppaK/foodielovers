<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\KcPayService;
use App\Services\OrderService;
use RuntimeException;

final class OrderController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $number = (string) ($params['number'] ?? '');
        $order = OrderService::findByNumber($number);
        $saved = Session::get('order_access', []);
        $token = (string) $request->query('token', $saved[$number] ?? '');
        if (!$order || !OrderService::canView($order, $token)) {
            abort(404, 'We could not find that order.');
        }
        View::render('checkout/confirmation', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => OrderService::items((int) $order['id']),
            'history' => OrderService::historyRows((int) $order['id']),
            'payment' => OrderService::payment((int) $order['id']),
            'payLink' => null,
        ]);
    }

    public function kcpayStatus(Request $request, array $params): void
    {
        $number = (string) ($params['number'] ?? '');
        $order = OrderService::findByNumber($number);
        $saved = Session::get('order_access', []);
        $token = $request->string('token') ?: (string) ($saved[$number] ?? '');
        if (!$order || !OrderService::canView($order, $token)) {
            abort(404, 'We could not find that order.');
        }
        try {
            $message = KcPayService::refresh($order);
            Session::flash(str_contains($message, 'confirmed') ? 'success' : 'warning', $message);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/order/' . $number . '?token=' . $token);
    }

    public function trackForm(Request $request, array $params = []): void
    {
        View::render('checkout/track', ['title' => 'Track order']);
    }

    public function track(Request $request, array $params = []): void
    {
        $attempts = (int) Session::get('track_attempts', 0);
        if ($attempts > 10) {
            Session::flash('error', 'Too many lookups. Please wait a few minutes.');
            back();
        }
        Session::set('track_attempts', $attempts + 1);
        $number = strtoupper($request->string('order_number'));
        $email = strtolower($request->string('email'));
        $order = OrderService::findByNumber($number);
        if (!$order || strcasecmp((string) $order['email'], $email) !== 0) {
            Session::flash('error', 'We could not find an order with those details.');
            Session::flash('_old', ['order_number' => $number, 'email' => $email]);
            back();
        }
        Session::set('track_attempts', 0);
        $access = Session::get('order_access', []);
        $access[$order['order_number']] = $order['tracking_token'];
        Session::set('order_access', $access);
        redirect('/order/' . $order['order_number'] . '?token=' . $order['tracking_token']);
    }
}
