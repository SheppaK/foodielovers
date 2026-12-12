<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Services\CatalogService;

final class ReviewController extends Controller
{
    public function store(Request $request, array $params = []): void
    {
        $data = $this->validate($request, [
            'product_id' => 'required|integer',
            'rating' => 'required|integer',
            'comment' => 'required|min:8|max:1000',
        ]);
        $rating = (int) $data['rating'];
        if ($rating < 1 || $rating > 5) {
            Session::flash('error', 'Choose a rating from 1 to 5.');
            back();
        }
        $productId = (int) $data['product_id'];
        $userId = (int) Auth::id();
        $existing = Database::fetch('SELECT id FROM reviews WHERE user_id = :user AND product_id = :product', ['user' => $userId, 'product' => $productId]);
        if ($existing) {
            Session::flash('error', 'You have already reviewed this dish.');
            back();
        }
        $purchased = Database::fetch(
            "SELECT o.id FROM orders o INNER JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = :user AND oi.product_id = :product AND o.status = 'delivered' LIMIT 1",
            ['user' => $userId, 'product' => $productId]
        );
        if (!$purchased) {
            Session::flash('error', 'You can review a dish after a delivered order that included it.');
            back();
        }
        Database::insert('reviews', [
            'user_id' => $userId,
            'product_id' => $productId,
            'order_id' => (int) $purchased['id'],
            'rating' => $rating,
            'comment' => $data['comment'],
            'is_approved' => 1,
        ]);
        CatalogService::refreshRating($productId);
        Session::flash('success', 'Thanks. Your review is on the dish.');
        back();
    }
}
