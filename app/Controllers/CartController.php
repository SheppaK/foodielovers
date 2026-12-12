<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Services\CartService;
use App\Services\PricingService;
use RuntimeException;

final class CartController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        View::render('cart/index', [
            'title' => 'Cart',
            'cart' => CartService::detailed(),
        ]);
    }

    public function add(Request $request, array $params = []): void
    {
        try {
            $productId = $request->int('product_id');
            $quantity = max(1, min(20, $request->int('quantity', 1)));
            $values = $this->selectedValues($request, $productId);
            CartService::add($productId, $quantity, $values, $request->string('instructions'));
            $this->finish($request, true, 'Added to cart.', ['count' => CartService::count()]);
        } catch (RuntimeException $e) {
            $this->finish($request, false, $e->getMessage());
        }
    }

    public function update(Request $request, array $params = []): void
    {
        try {
            CartService::update($request->int('item_id'), $request->int('quantity'));
            $this->finish($request, true, 'Cart updated.', ['count' => CartService::count()]);
        } catch (RuntimeException $e) {
            $this->finish($request, false, $e->getMessage());
        }
    }

    public function remove(Request $request, array $params = []): void
    {
        try {
            CartService::remove($request->int('item_id'));
            $this->finish($request, true, 'Removed from cart.', ['count' => CartService::count()]);
        } catch (RuntimeException $e) {
            $this->finish($request, false, $e->getMessage());
        }
    }

    public function coupon(Request $request, array $params = []): void
    {
        try {
            CartService::applyCoupon($request->string('code'));
            $this->finish($request, true, 'Coupon applied.');
        } catch (RuntimeException $e) {
            $this->finish($request, false, $e->getMessage());
        }
    }

    public function removeCoupon(Request $request, array $params = []): void
    {
        CartService::removeCoupon();
        $this->finish($request, true, 'Coupon removed.');
    }

    public function orderType(Request $request, array $params = []): void
    {
        try {
            CartService::setOrderType($request->string('order_type'));
            $this->finish($request, true, 'Order type updated.');
        } catch (RuntimeException $e) {
            $this->finish($request, false, $e->getMessage());
        }
    }

    private function selectedValues(Request $request, int $productId): array
    {
        $body = $request->all();
        if (!isset($body['option_select']) && !isset($body['option_multi']) && !isset($body['option_toggle'])) {
            return PricingService::defaultValueIds($productId);
        }
        $ids = [];
        foreach ((array) ($body['option_select'] ?? []) as $valueId) {
            $ids[] = (int) $valueId;
        }
        foreach ((array) ($body['option_multi'] ?? []) as $group) {
            foreach ((array) $group as $valueId) {
                $ids[] = (int) $valueId;
            }
        }
        foreach ((array) ($body['option_toggle'] ?? []) as $optionId => $flag) {
            if (!$flag) {
                continue;
            }
            foreach (\App\Services\CatalogService::options($productId) as $option) {
                if ((int) $option['id'] === (int) $optionId && !empty($option['values'][0])) {
                    $ids[] = (int) $option['values'][0]['id'];
                }
            }
        }
        return array_values(array_filter($ids));
    }
}
