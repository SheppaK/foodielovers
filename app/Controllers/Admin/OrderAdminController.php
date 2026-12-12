<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\PricingService;
use RuntimeException;

final class OrderAdminController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        if (!Auth::can('orders.view') && !Auth::can('orders.create')) {
            abort(403, 'You cannot view orders.');
        }
        $filters = [
            'q' => $request->string('q'),
            'status' => $request->string('status'),
            'from' => $request->string('from'),
            'to' => $request->string('to'),
        ];
        View::render('admin/orders', [
            'title' => 'Orders',
            'orders' => OrderService::search($filters),
            'filters' => $filters,
            'drivers' => Auth::can('orders.assign') ? OrderService::drivers() : [],
        ], 'layouts/admin');
    }

    public function show(Request $request, array $params): void
    {
        $order = $this->order((int) $params['id']);
        View::render('admin/order', [
            'title' => $order['order_number'],
            'order' => $order,
            'items' => OrderService::items((int) $order['id']),
            'history' => OrderService::historyRows((int) $order['id']),
            'payment' => OrderService::payment((int) $order['id']),
            'assignment' => OrderService::assignment((int) $order['id']),
            'drivers' => Auth::can('orders.assign') ? OrderService::drivers() : [],
            'transitions' => OrderService::transitions()[$order['status']] ?? [],
        ], 'layouts/admin');
    }

    public function status(Request $request, array $params): void
    {
        try {
            OrderService::changeStatus((int) $params['id'], $request->string('status'), $request->string('note'));
            Session::flash('success', 'Order status updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/orders/' . (int) $params['id']);
    }

    public function assign(Request $request, array $params): void
    {
        try {
            OrderService::assignDriver((int) $params['id'], $request->int('driver_id'));
            Session::flash('success', 'Driver assigned.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/orders/' . (int) $params['id']);
    }

    public function payment(Request $request, array $params): void
    {
        $status = $request->string('status');
        $payment = OrderService::payment((int) $params['id']);
        if (!$payment) {
            Session::flash('error', 'No payment record.');
            redirect('/admin/orders/' . (int) $params['id']);
        }
        try {
            if ($status === 'paid') {
                authorize('payments.confirm');
                PaymentService::markPaid((int) $payment['id'], Auth::id(), $request->string('reference') ?: null);
            } elseif ($status === 'failed') {
                authorize('payments.confirm');
                PaymentService::markStatus((int) $payment['id'], $status, Auth::id());
            } else {
                authorize('payments.refund');
                PaymentService::markStatus((int) $payment['id'], $status, Auth::id());
            }
            Session::flash('success', 'Payment updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/orders/' . (int) $params['id']);
    }

    public function receipt(Request $request, array $params): void
    {
        authorize('receipts.print');
        $order = $this->order((int) $params['id']);
        View::render('admin/receipt', [
            'title' => 'Receipt ' . $order['order_number'],
            'order' => $order,
            'items' => OrderService::items((int) $order['id']),
            'payment' => OrderService::payment((int) $order['id']),
        ], 'layouts/minimal');
    }

    public function create(Request $request, array $params = []): void
    {
        authorize('orders.create');
        View::render('admin/order-create', [
            'title' => 'Counter order',
            'products' => \App\Services\CatalogService::adminList(''),
            'methods' => PaymentService::enabled(),
        ], 'layouts/admin');
    }

    public function store(Request $request, array $params = []): void
    {
        authorize('orders.create');
        $lines = [];
        foreach ((array) $request->input('qty', []) as $productId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $lines[] = [
                    'product_id' => (int) $productId,
                    'quantity' => $qty,
                    'option_value_ids' => PricingService::defaultValueIds((int) $productId),
                    'instructions' => '',
                ];
            }
        }
        try {
            $placed = OrderService::place([
                'first_name' => $request->string('first_name'),
                'last_name' => $request->string('last_name'),
                'email' => $request->string('email'),
                'phone' => $request->string('phone'),
                'address_line' => $request->string('address_line'),
                'city' => $request->string('city'),
                'area' => $request->string('area'),
                'delivery_instructions' => $request->string('delivery_instructions'),
            ], $lines, [
                'order_type' => $request->string('order_type') ?: 'collection',
                'preferred_time' => 'ASAP',
                'payment_method' => $request->string('payment_method'),
                'coupon_code' => null,
                'notes' => 'Counter order',
                'mark_paid' => false,
            ], null, Auth::id());
            $order = OrderService::afterPlace($placed, (bool) $request->input('mark_paid'));
            Session::flash('success', 'Counter order ' . $order['order_number'] . ' created.');
            redirect('/admin/orders/' . $order['id']);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
    }

    public function deliveries(Request $request, array $params = []): void
    {
        authorize('delivery.view_assigned');
        $orders = OrderService::search([], Auth::can('orders.view') ? null : Auth::id());
        if (!Auth::can('orders.view')) {
            $orders = array_values(array_filter($orders, static fn ($order) => (int) ($order['driver_id'] ?? 0) === Auth::id()));
        }
        View::render('admin/deliveries', ['title' => 'Deliveries', 'orders' => $orders], 'layouts/admin');
    }

    public function deliveryStatus(Request $request, array $params): void
    {
        try {
            OrderService::changeStatus((int) $params['id'], $request->string('status'), $request->string('note'));
            Session::flash('success', 'Delivery updated.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/admin/deliveries');
    }

    private function order(int $id): array
    {
        $order = OrderService::find($id);
        if (!$order || !OrderService::canView($order)) {
            abort(404, 'Order not found.');
        }
        return $order;
    }
}
