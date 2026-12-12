<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\CatalogService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\UploadService;
use RuntimeException;

final class AccountController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        $user = Auth::user();
        $orders = Database::fetchAll('SELECT * FROM orders WHERE user_id = :id ORDER BY created_at DESC LIMIT 5', ['id' => (int) $user['id']]);
        View::render('account/dashboard', ['title' => 'Your account', 'user' => $user, 'orders' => $orders]);
    }

    public function profile(Request $request, array $params = []): void
    {
        View::render('account/profile', ['title' => 'Profile', 'user' => Auth::user()]);
    }

    public function updateProfile(Request $request, array $params = []): void
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'first_name' => 'required|name|max:80',
            'last_name' => 'required|name|max:80',
            'phone' => 'required|phone',
        ]);
        $taken = Database::fetch('SELECT id FROM users WHERE phone = :phone AND id <> :id', ['phone' => $data['phone'], 'id' => (int) $user['id']]);
        if ($taken) {
            Session::flash('error', 'That phone number is already in use.');
            back();
        }
        $update = [
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'],
        ];
        try {
            $path = UploadService::store($request->file('avatar'), 'branding');
            if ($path) {
                $update['avatar'] = $path;
            }
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
        Database::update('users', $update, 'id = :id', ['id' => (int) $user['id']]);
        Session::flash('success', 'Profile updated.');
        redirect('/account/profile');
    }

    public function password(Request $request, array $params = []): void
    {
        View::render('account/password', ['title' => 'Password', 'user' => Auth::user()]);
    }

    public function updatePassword(Request $request, array $params = []): void
    {
        $user = Auth::user();
        $data = $this->validate($request, [
            'current_password' => 'required|min:8',
            'password' => 'required|password|confirmed',
        ]);
        if (!password_verify((string) $request->input('current_password'), (string) $user['password'])) {
            Session::flash('error', 'The current password is not correct.');
            back();
        }
        Database::update('users', ['password' => password_hash($data['password'], PASSWORD_DEFAULT)], 'id = :id', ['id' => (int) $user['id']]);
        Database::delete('remember_tokens', 'user_id = :id', ['id' => (int) $user['id']]);
        Session::flash('success', 'Password changed. Other remembered devices were signed out.');
        redirect('/account/password');
    }

    public function orders(Request $request, array $params = []): void
    {
        $orders = Database::fetchAll('SELECT * FROM orders WHERE user_id = :id ORDER BY created_at DESC', ['id' => Auth::id()]);
        View::render('account/orders', ['title' => 'Orders', 'orders' => $orders]);
    }

    public function order(Request $request, array $params): void
    {
        $order = OrderService::findByNumber((string) ($params['number'] ?? ''));
        if (!$order || (int) ($order['user_id'] ?? 0) !== Auth::id()) {
            abort(404, 'That order is not on your account.');
        }
        $reviewed = Database::fetchAll('SELECT product_id FROM reviews WHERE user_id = :id', ['id' => Auth::id()]);
        View::render('account/order', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => OrderService::items((int) $order['id']),
            'history' => OrderService::historyRows((int) $order['id']),
            'payment' => OrderService::payment((int) $order['id']),
            'reviewed' => array_map('intval', array_column($reviewed, 'product_id')),
        ]);
    }

    public function addresses(Request $request, array $params = []): void
    {
        $rows = Database::fetchAll('SELECT * FROM user_addresses WHERE user_id = :id ORDER BY is_default DESC', ['id' => Auth::id()]);
        View::render('account/addresses', ['title' => 'Addresses', 'addresses' => $rows]);
    }

    public function storeAddress(Request $request, array $params = []): void
    {
        $data = $this->validate($request, [
            'label' => 'required|max:40',
            'recipient_name' => 'required|max:160',
            'phone' => 'required|phone',
            'address_line' => 'required|max:255',
            'city' => 'required|max:100',
        ]);
        if ($request->input('is_default')) {
            Database::execute('UPDATE user_addresses SET is_default = 0 WHERE user_id = :id', ['id' => Auth::id()]);
        }
        Database::insert('user_addresses', [
            'user_id' => Auth::id(),
            'label' => $data['label'],
            'recipient_name' => $data['recipient_name'],
            'phone' => $data['phone'],
            'address_line' => $data['address_line'],
            'city' => $data['city'],
            'area' => $request->string('area') ?: null,
            'notes' => $request->string('notes') ?: null,
            'is_default' => $request->input('is_default') ? 1 : 0,
        ]);
        Session::flash('success', 'Address saved.');
        redirect('/account/addresses');
    }

    public function deleteAddress(Request $request, array $params): void
    {
        Database::delete('user_addresses', 'id = :id AND user_id = :user', ['id' => (int) $params['id'], 'user' => Auth::id()]);
        Session::flash('success', 'Address removed.');
        redirect('/account/addresses');
    }

    public function defaultAddress(Request $request, array $params): void
    {
        $id = (int) $params['id'];
        $row = Database::fetch('SELECT id FROM user_addresses WHERE id = :id AND user_id = :user', ['id' => $id, 'user' => Auth::id()]);
        if (!$row) {
            abort(404, 'Address not found.');
        }
        Database::execute('UPDATE user_addresses SET is_default = 0 WHERE user_id = :id', ['id' => Auth::id()]);
        Database::update('user_addresses', ['is_default' => 1], 'id = :id', ['id' => $id]);
        Session::flash('success', 'Default address updated.');
        redirect('/account/addresses');
    }

    public function favourites(Request $request, array $params = []): void
    {
        $rows = Database::fetchAll(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                (SELECT path FROM product_images pi WHERE pi.product_id = p.id ORDER BY is_primary DESC LIMIT 1) AS image,
                1 AS is_favourite
             FROM products p
             INNER JOIN product_favourites f ON f.product_id = p.id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE f.user_id = :id AND p.deleted_at IS NULL
             ORDER BY f.created_at DESC',
            ['id' => Auth::id()]
        );
        $products = array_map([CatalogService::class, 'hydrate'], $rows);
        View::render('account/favourites', ['title' => 'Favourites', 'products' => $products]);
    }

    public function reviews(Request $request, array $params = []): void
    {
        $reviews = Database::fetchAll(
            'SELECT r.*, p.name AS product_name, p.slug FROM reviews r INNER JOIN products p ON p.id = r.product_id WHERE r.user_id = :id ORDER BY r.created_at DESC',
            ['id' => Auth::id()]
        );
        View::render('account/reviews', ['title' => 'Your reviews', 'reviews' => $reviews]);
    }

    public function notifications(Request $request, array $params = []): void
    {
        $rows = Database::fetchAll('SELECT * FROM notifications WHERE user_id = :id ORDER BY created_at DESC LIMIT 50', ['id' => Auth::id()]);
        View::render('account/notifications', ['title' => 'Notifications', 'notifications' => $rows]);
    }

    public function readNotification(Request $request, array $params): void
    {
        NotificationService::markRead((int) Auth::id(), (int) $params['id']);
        redirect('/account/notifications');
    }

    public function readAll(Request $request, array $params = []): void
    {
        NotificationService::markAllRead((int) Auth::id());
        redirect('/account/notifications');
    }

    public function settings(Request $request, array $params = []): void
    {
        View::render('account/settings', ['title' => 'Settings', 'user' => Auth::user()]);
    }

    public function updateSettings(Request $request, array $params = []): void
    {
        Database::update('users', ['notify_email' => $request->input('notify_email') ? 1 : 0], 'id = :id', ['id' => Auth::id()]);
        Session::flash('success', 'Settings saved.');
        redirect('/account/settings');
    }
}
