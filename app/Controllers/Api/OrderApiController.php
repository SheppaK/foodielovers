<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Services\OrderService;

final class OrderApiController extends ApiController
{
    public function index(Request $request, array $params = []): void
    {
        $user = $this->user();
        $rows = Database::fetchAll(
            'SELECT o.*, (SELECT COALESCE(SUM(quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_qty
             FROM orders o WHERE o.user_id = :id ORDER BY o.created_at DESC, o.id DESC',
            ['id' => (int) $user['id']]
        );
        $orders = [];
        foreach ($rows as $row) {
            $orders[] = ApiPresenter::orderSummary($row, (int) $row['item_qty']);
        }
        $this->ok(['orders' => $orders]);
    }

    public function show(Request $request, array $params = []): void
    {
        $user = $this->user();
        $order = OrderService::findByNumber((string) ($params['number'] ?? ''));
        if (!$order || (int) ($order['user_id'] ?? 0) !== (int) $user['id']) {
            $this->fail('That order is not on your account.', 404);
        }
        $this->ok([
            'order' => ApiPresenter::orderDetail($order),
            'statuses' => order_statuses(),
        ]);
    }
}
