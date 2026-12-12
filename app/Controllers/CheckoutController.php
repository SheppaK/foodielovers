<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\KcPayService;
use App\Services\PaymentService;
use App\Services\ScheduleService;
use RuntimeException;

final class CheckoutController extends Controller
{
    public function show(Request $request, array $params = []): void
    {
        $cart = CartService::detailed();
        if ($cart['items'] === []) {
            Session::flash('error', 'Your cart is empty.');
            redirect('/menu');
        }
        $user = Auth::user();
        if ($user && empty($user['email_verified_at'])) {
            Session::flash('error', 'Verify your email before placing an order.');
            redirect('/account');
        }
        $addresses = [];
        $default = null;
        if ($user) {
            $addresses = Database::fetchAll('SELECT * FROM user_addresses WHERE user_id = :id ORDER BY is_default DESC', ['id' => (int) $user['id']]);
            $default = $addresses[0] ?? null;
        }
        View::render('checkout/show', [
            'title' => 'Checkout',
            'cart' => $cart,
            'user' => $user,
            'addresses' => $addresses,
            'defaultAddress' => $default,
            'slots' => ScheduleService::slots(),
            'methods' => PaymentService::allowedFor($cart['order_type']),
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $user = Auth::user();
        if ($user && empty($user['email_verified_at'])) {
            Session::flash('error', 'Verify your email before placing an order.');
            redirect('/account');
        }
        $data = $this->validate($request, [
            'first_name' => 'required|name|max:80',
            'last_name' => 'required|name|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone',
            'order_type' => 'required|in:delivery,collection',
            'preferred_time' => 'required|max:80',
            'payment_method' => 'required|max:32',
        ]);
        $address = [
            'address_line' => $request->string('address_line'),
            'city' => $request->string('city'),
            'area' => $request->string('area'),
        ];
        $addressId = $request->int('address_id');
        if ($user && $addressId > 0) {
            $saved = Database::fetch('SELECT * FROM user_addresses WHERE id = :id AND user_id = :user', ['id' => $addressId, 'user' => (int) $user['id']]);
            if (!$saved) {
                Session::flash('error', 'That address is not on your account.');
                back();
            }
            $address = [
                'address_line' => $saved['address_line'],
                'city' => $saved['city'],
                'area' => $saved['area'],
            ];
        }
        $cart = CartService::detailed();
        $lines = [];
        foreach ($cart['items'] as $item) {
            if (empty($item['included'])) {
                Session::flash('error', $item['warning'] ?? 'Remove unavailable items before checkout.');
                redirect('/cart');
            }
            $ids = [];
            foreach ($item['options'] as $option) {
                if (!empty($option['id'])) {
                    $ids[] = (int) $option['id'];
                }
            }
            $lines[] = [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'option_value_ids' => $ids,
                'instructions' => (string) ($item['special_instructions'] ?? ''),
            ];
        }
        try {
            if ($data['payment_method'] === 'mobile_money') {
                KcPayService::localPhone($request->string('momo_phone') ?: $data['phone']);
                if (!in_array(strtolower($request->string('momo_network')), ['mtn', 'airtel', 'zamtel'], true)) {
                    throw new RuntimeException('Choose MTN, Airtel, or Zamtel.');
                }
            }
            $placed = OrderService::place([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'address_line' => $address['address_line'],
                'city' => $address['city'],
                'area' => $address['area'],
                'delivery_instructions' => $request->string('delivery_instructions'),
            ], $lines, [
                'order_type' => $data['order_type'],
                'preferred_time' => $data['preferred_time'],
                'payment_method' => $data['payment_method'],
                'coupon_code' => $cart['cart']['coupon_code'] ?? null,
                'notes' => $request->string('notes'),
            ], $user ? (int) $user['id'] : null);
            $order = OrderService::afterPlace($placed, false);
            if ($user && $request->input('save_address') && $data['order_type'] === 'delivery' && $addressId === 0 && $address['address_line'] !== '') {
                Database::insert('user_addresses', [
                    'user_id' => (int) $user['id'],
                    'label' => 'Home',
                    'recipient_name' => $data['first_name'] . ' ' . $data['last_name'],
                    'phone' => $data['phone'],
                    'address_line' => $address['address_line'],
                    'city' => $address['city'],
                    'area' => $address['area'] ?: null,
                    'is_default' => 0,
                ]);
            }
            CartService::clear();
            $access = Session::get('order_access', []);
            $access[$order['order_number']] = $order['tracking_token'];
            Session::set('order_access', $access);
            if ($order['payment_method'] === 'flutterwave') {
                $link = PaymentService::startFlutterwave($order);
                if ($link) {
                    redirect($link);
                }
                Session::flash('warning', 'The card payment link could not be created. Your order is saved and still unpaid.');
            }
            if ($order['payment_method'] === 'mobile_money') {
                try {
                    $started = KcPayService::initiate($order, $request->string('momo_phone') ?: $data['phone'], $request->string('momo_network'));
                    Session::flash('success', 'Order ' . $order['order_number'] . ' is in. ' . $started['message']);
                } catch (RuntimeException $e) {
                    Session::flash('warning', 'Order ' . $order['order_number'] . ' is saved. The phone prompt did not start: ' . $e->getMessage());
                }
                redirect('/order/' . $order['order_number'] . '?token=' . $order['tracking_token']);
            }
            Session::flash('success', 'Order ' . $order['order_number'] . ' is in.');
            redirect('/order/' . $order['order_number'] . '?token=' . $order['tracking_token']);
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            back();
        }
    }
}
