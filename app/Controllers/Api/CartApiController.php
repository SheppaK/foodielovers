<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Services\CartService;
use App\Services\PricingService;
use RuntimeException;

final class CartApiController extends ApiController
{
    public function show(Request $request, array $params = []): void
    {
        $this->user();
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())]);
    }

    public function add(Request $request, array $params = []): void
    {
        $this->user();
        $productId = $request->int('product_id');
        if ($productId < 1) {
            $this->fail('Choose a dish to add.');
        }
        $quantity = $request->int('quantity', 1);
        if ($quantity < 1) {
            $quantity = 1;
        }
        if ($quantity > 20) {
            $quantity = 20;
        }
        $ids = $request->input('option_value_ids', null);
        $valueIds = $ids === null
            ? PricingService::defaultValueIds($productId)
            : $this->idList($request, 'option_value_ids');
        try {
            CartService::add($productId, $quantity, $valueIds, $request->string('instructions'));
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())], 'Added to cart.');
    }

    public function update(Request $request, array $params = []): void
    {
        $this->user();
        $itemId = (int) ($params['id'] ?? 0);
        try {
            CartService::update($itemId, $request->int('quantity', 1));
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())], 'Cart updated.');
    }

    public function remove(Request $request, array $params = []): void
    {
        $this->user();
        try {
            CartService::remove((int) ($params['id'] ?? 0));
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())], 'Removed from cart.');
    }

    public function coupon(Request $request, array $params = []): void
    {
        $this->user();
        $code = $request->string('code');
        if ($code === '') {
            $this->fail('Enter a coupon code.');
        }
        try {
            CartService::applyCoupon($code);
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())], 'Coupon applied.');
    }

    public function removeCoupon(Request $request, array $params = []): void
    {
        $this->user();
        CartService::removeCoupon();
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())], 'Coupon removed.');
    }

    public function orderType(Request $request, array $params = []): void
    {
        $this->user();
        try {
            CartService::setOrderType($request->string('order_type'));
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $this->ok(['cart' => ApiPresenter::cart(CartService::detailed())]);
    }
}
