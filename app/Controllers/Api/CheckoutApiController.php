<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ScheduleService;
use RuntimeException;
use Throwable;

final class CheckoutApiController extends ApiController
{
    public function show(Request $request, array $params = []): void
    {
        $user = $this->user();
        $cart = CartService::detailed();
        $addresses = Database::fetchAll(
            'SELECT * FROM user_addresses WHERE user_id = :id ORDER BY is_default DESC, id DESC',
            ['id' => (int) $user['id']]
        );
        $type = (string) ($cart['order_type'] ?? 'delivery');
        $this->ok([
            'cart' => ApiPresenter::cart($cart),
            'user' => ApiPresenter::user($user),
            'addresses' => array_map([ApiPresenter::class, 'address'], $addresses),
            'slots' => ScheduleService::slots(),
            'methods' => ApiPresenter::methods(PaymentService::allowedFor($type)),
            'methods_by_type' => [
                'delivery' => ApiPresenter::methods(PaymentService::allowedFor('delivery')),
                'collection' => ApiPresenter::methods(PaymentService::allowedFor('collection')),
            ],
            'business' => ApiPresenter::business(),
            'email_verified' => !empty($user['email_verified_at']),
        ]);
    }

    public function store(Request $request, array $params = []): void
    {
        $user = $this->user();
        if (empty($user['email_verified_at'])) {
            $this->fail('Verify your email before placing an order.', 403, ['code' => 'email_unverified']);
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
        try {
            CartService::setOrderType($data['order_type']);
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }

        $address = [
            'address_line' => $request->string('address_line'),
            'city' => $request->string('city'),
            'area' => $request->string('area'),
        ];
        $addressId = $request->int('address_id');
        if ($addressId > 0) {
            $saved = Database::fetch(
                'SELECT * FROM user_addresses WHERE id = :id AND user_id = :user',
                ['id' => $addressId, 'user' => (int) $user['id']]
            );
            if (!$saved) {
                $this->fail('That address is not on your account.');
            }
            $address = [
                'address_line' => $saved['address_line'],
                'city' => $saved['city'],
                'area' => (string) ($saved['area'] ?? ''),
            ];
        }

        $cart = CartService::detailed();
        $lines = [];
        foreach ($cart['items'] as $item) {
            if (empty($item['included'])) {
                $this->fail($item['warning'] ?? 'Remove unavailable items before checkout.');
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
            $placed = OrderService::place([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'],
                'address_line' => $address['address_line'],
                'city' => $address['city'],
                'area' => $address['area'],
                'delivery_instructions' => mb_substr($request->string('delivery_instructions'), 0, 500),
            ], $lines, [
                'order_type' => $data['order_type'],
                'preferred_time' => $data['preferred_time'],
                'payment_method' => $data['payment_method'],
                'coupon_code' => $cart['cart']['coupon_code'] ?? null,
                'notes' => mb_substr($request->string('notes'), 0, 500),
            ], (int) $user['id']);
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }

        $warning = null;
        try {
            $order = OrderService::afterPlace($placed, false);
        } catch (Throwable $e) {
            log_error('API afterPlace: ' . $e->getMessage());
            $order = OrderService::findByNumber($placed['order_number']);
            $warning = 'Your order is saved. The confirmation message could not be sent.';
        }
        if (!$order) {
            $this->fail('Order could not be loaded.', 500);
        }

        $save = $request->input('save_address');
        $shouldSave = $save === true || $save === 1 || $save === '1' || $save === 'true';
        if ($shouldSave && $data['order_type'] === 'delivery' && $addressId === 0 && $address['address_line'] !== '') {
            Database::insert('user_addresses', [
                'user_id' => (int) $user['id'],
                'label' => 'Home',
                'recipient_name' => $data['first_name'] . ' ' . $data['last_name'],
                'phone' => $data['phone'],
                'address_line' => $address['address_line'],
                'city' => $address['city'],
                'area' => $address['area'] !== '' ? $address['area'] : null,
                'is_default' => 0,
            ]);
        }
        CartService::clear();

        $paymentLink = null;
        if ($order['payment_method'] === 'flutterwave') {
            $paymentLink = PaymentService::startFlutterwave($order);
            if (!$paymentLink) {
                $warning = 'The card payment link could not be created. Your order is saved and still unpaid.';
            }
        }

        $payload = ['order' => ApiPresenter::orderDetail($order)];
        if ($paymentLink) {
            $payload['payment_link'] = $paymentLink;
        }
        if ($warning) {
            $payload['warning'] = $warning;
        }
        $this->ok($payload, 'Order ' . $order['order_number'] . ' is in.', 201);
    }
}
