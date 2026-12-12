<?php

declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use DateTime;

final class ReportService
{

    public static function bounds(string $preset, ?string $from, ?string $to): array
    {
        $end = new DateTime('today 23:59:59');
        $start = new DateTime('today 00:00:00');
        if ($preset === 'today') {
            return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        }
        if ($preset === 'week') {
            $start->modify('monday this week');
            return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        }
        if ($preset === 'year') {
            $start->modify('first day of january this year');
            return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        }
        if ($preset === 'custom' && $from && $to) {
            return [$from . ' 00:00:00', $to . ' 23:59:59'];
        }
        $start->modify('first day of this month');
        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    }

    public static function overview(): array
    {
        $sales = Database::fetch("SELECT COALESCE(SUM(total),0) AS revenue, COUNT(*) AS orders FROM orders WHERE status <> 'cancelled'");
        $paid = Database::fetch("SELECT COALESCE(SUM(amount),0) AS total FROM payments WHERE status = 'paid'");
        $pending = Database::fetch("SELECT COUNT(*) AS total FROM orders WHERE status = 'pending'");
        $completed = Database::fetch("SELECT COUNT(*) AS total FROM orders WHERE status = 'delivered'");
        $customers = Database::fetch(
            "SELECT COUNT(DISTINCT u.id) AS total FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id WHERE r.slug = 'customer'"
        );
        $products = Database::fetch('SELECT COUNT(*) AS total FROM products WHERE deleted_at IS NULL');
        $best = Database::fetchAll(
            "SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
             FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id
             WHERE o.status <> 'cancelled'
             GROUP BY oi.product_name ORDER BY qty DESC LIMIT 5"
        );
        $recent = Database::fetchAll('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8');
        $start = (new DateTime('today'))->modify('-13 days')->format('Y-m-d 00:00:00');
        $rows = Database::fetchAll(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue
             FROM orders WHERE status <> 'cancelled' AND created_at >= :start
             GROUP BY DATE(created_at) ORDER BY day",
            ['start' => $start]
        );
        $series = self::fillDays($rows, 14);
        $statuses = Database::fetchAll('SELECT status, COUNT(*) AS total FROM orders GROUP BY status');
        $categories = Database::fetchAll(
            "SELECT c.name, COALESCE(SUM(oi.line_total),0) AS revenue, COALESCE(SUM(oi.quantity),0) AS qty
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             LEFT JOIN order_items oi ON oi.product_id = p.id
             LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
             GROUP BY c.id, c.name ORDER BY revenue DESC"
        );
        return [
            'revenue' => $sales['revenue'] ?? 0,
            'paid' => $paid['total'] ?? 0,
            'orders' => (int) ($sales['orders'] ?? 0),
            'pending' => (int) ($pending['total'] ?? 0),
            'completed' => (int) ($completed['total'] ?? 0),
            'customers' => (int) ($customers['total'] ?? 0),
            'products' => (int) ($products['total'] ?? 0),
            'best' => $best,
            'recent' => $recent,
            'series' => $series,
            'statuses' => $statuses,
            'categories' => $categories,
        ];
    }

    public static function sales(string $from, string $to): array
    {
        return [
            'summary' => Database::fetch(
                "SELECT COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue, COALESCE(SUM(discount),0) AS discounts, COALESCE(AVG(total),0) AS average
                 FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN :from_date AND :to_date",
                ['from_date' => $from, 'to_date' => $to]
            ),
            'days' => Database::fetchAll(
                "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue
                 FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN :from_date AND :to_date
                 GROUP BY DATE(created_at) ORDER BY day",
                ['from_date' => $from, 'to_date' => $to]
            ),
            'products' => Database::fetchAll(
                "SELECT oi.product_name, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS revenue
                 FROM order_items oi INNER JOIN orders o ON o.id = oi.order_id
                 WHERE o.status <> 'cancelled' AND o.created_at BETWEEN :from_date AND :to_date
                 GROUP BY oi.product_name ORDER BY revenue DESC",
                ['from_date' => $from, 'to_date' => $to]
            ),
            'categories' => Database::fetchAll(
                "SELECT c.name, COALESCE(SUM(oi.quantity),0) AS qty, COALESCE(SUM(oi.line_total),0) AS revenue
                 FROM categories c
                 LEFT JOIN products p ON p.category_id = c.id
                 LEFT JOIN order_items oi ON oi.product_id = p.id
                 LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled' AND o.created_at BETWEEN :from_date AND :to_date
                 GROUP BY c.id, c.name ORDER BY revenue DESC",
                ['from_date' => $from, 'to_date' => $to]
            ),
            'customers' => Database::fetchAll(
                "SELECT CONCAT(first_name, ' ', last_name) AS name, email, COUNT(*) AS orders, SUM(total) AS spent
                 FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN :from_date AND :to_date
                 GROUP BY email, first_name, last_name ORDER BY spent DESC LIMIT 20",
                ['from_date' => $from, 'to_date' => $to]
            ),
            'fulfilment' => Database::fetch(
                "SELECT
                    SUM(o.status = 'delivered') AS delivered,
                    SUM(o.status = 'cancelled') AS cancelled,
                    SUM(o.status NOT IN ('delivered','cancelled')) AS open_orders,
                    AVG(TIMESTAMPDIFF(MINUTE, o.created_at, h.created_at)) AS avg_minutes
                 FROM orders o
                 LEFT JOIN order_status_history h ON h.id = (
                    SELECT MAX(id) FROM order_status_history WHERE order_id = o.id AND status = 'delivered'
                 )
                 WHERE o.created_at BETWEEN :from_date AND :to_date",
                ['from_date' => $from, 'to_date' => $to]
            ),
        ];
    }

    public static function csv(string $filename, array $header, array $rows): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    private static function fillDays(array $rows, int $days): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row['day']] = $row;
        }
        $series = [];
        $cursor = (new DateTime('today'))->modify('-' . ($days - 1) . ' days');
        for ($i = 0; $i < $days; $i++) {
            $key = $cursor->format('Y-m-d');
            $series[] = [
                'day' => $cursor->format('d M'),
                'orders' => (int) ($map[$key]['orders'] ?? 0),
                'revenue' => (float) ($map[$key]['revenue'] ?? 0),
            ];
            $cursor->modify('+1 day');
        }
        return $series;
    }
}
