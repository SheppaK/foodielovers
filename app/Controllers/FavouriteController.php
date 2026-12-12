<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;

final class FavouriteController extends Controller
{
    public function toggle(Request $request, array $params = []): void
    {
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                json_response(['ok' => false, 'message' => 'Sign in to save favourites.', 'redirect' => url('/login')], 401);
            }
            Session::flash('error', 'Sign in to save favourites.');
            redirect('/login');
        }
        $productId = $request->int('product_id');
        $product = Database::fetch('SELECT id FROM products WHERE id = :id AND deleted_at IS NULL', ['id' => $productId]);
        if (!$product) {
            $this->finish($request, false, 'That dish is not available.');
        }
        $existing = Database::fetch(
            'SELECT user_id FROM product_favourites WHERE user_id = :user AND product_id = :product',
            ['user' => Auth::id(), 'product' => $productId]
        );
        if ($existing) {
            Database::delete('product_favourites', 'user_id = :user AND product_id = :product', ['user' => Auth::id(), 'product' => $productId]);
            $this->finish($request, true, 'Removed from favourites.');
        }
        Database::insert('product_favourites', ['user_id' => Auth::id(), 'product_id' => $productId]);
        $this->finish($request, true, 'Saved to favourites.');
    }
}
