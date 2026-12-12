<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Services\OrderService;
use App\Services\ReportService;

final class DashboardController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        if (!Auth::can('reports.view') && Auth::can('delivery.view_assigned') && !Auth::can('orders.view')) {
            redirect('/admin/deliveries');
        }
        $data = Auth::can('reports.view') ? ReportService::overview() : null;
        $queue = OrderService::search(['status' => '']);
        $active = array_values(array_filter($queue, static fn ($order) => in_array($order['status'], ['pending', 'confirmed', 'preparing', 'ready_for_collection', 'out_for_delivery'], true)));
        View::render('admin/dashboard', [
            'title' => 'Overview',
            'overview' => $data,
            'active' => array_slice($active, 0, 8),
        ], 'layouts/admin');
    }

    public function kitchen(Request $request, array $params = []): void
    {
        authorize('kitchen.update');
        $orders = array_values(array_filter(OrderService::search([]), static fn ($order) => in_array($order['status'], ['pending', 'confirmed', 'preparing'], true)));
        View::render('admin/orders', [
            'title' => 'Kitchen queue',
            'orders' => $orders,
            'drivers' => [],
            'filters' => [],
        ], 'layouts/admin');
    }
}
