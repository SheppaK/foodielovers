<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Services\CatalogService;

final class ProductController extends Controller
{
    public function show(Request $request, array $params): void
    {
        $product = CatalogService::findBySlug((string) ($params['slug'] ?? ''));
        if (!$product) {
            abort(404, 'That dish is not on the menu.');
        }
        View::render('products/show', [
            'title' => $product['name'],
            'product' => $product,
            'related' => CatalogService::related($product),
        ]);
    }
}
