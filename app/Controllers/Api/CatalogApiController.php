<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Services\CatalogService;

final class CatalogApiController extends ApiController
{
    public function config(Request $request, array $params = []): void
    {
        $this->ok(ApiPresenter::storeConfig());
    }

    public function bootstrap(Request $request, array $params = []): void
    {
        $home = CatalogService::home();
        $this->ok([
            'business' => ApiPresenter::business(),
            'categories' => array_map([ApiPresenter::class, 'category'], CatalogService::categories()),
            'special' => $home['special'] ? ApiPresenter::productCard($home['special']) : null,
            'popular' => array_map([ApiPresenter::class, 'productCard'], $home['popular']),
            'bestsellers' => array_map([ApiPresenter::class, 'productCard'], $home['bestsellers']),
            'arrivals' => array_map([ApiPresenter::class, 'productCard'], $home['arrivals']),
            'offers' => array_map([ApiPresenter::class, 'productCard'], $home['offers']),
        ]);
    }

    public function categories(Request $request, array $params = []): void
    {
        $this->ok([
            'categories' => array_map([ApiPresenter::class, 'category'], CatalogService::categories()),
        ]);
    }

    public function menu(Request $request, array $params = []): void
    {
        $offers = $request->query('offers') === '1';
        $filters = [
            'q' => trim(strip_tags((string) $request->query('q', ''))),
            'category' => trim(strip_tags((string) $request->query('category', ''))),
            'min' => $request->query('min', ''),
            'max' => $request->query('max', ''),
            'rating' => $request->query('rating', ''),
            'sort' => (string) $request->query('sort', 'popular'),
            'available' => $request->query('available', ''),
            'offers' => $offers ? '1' : '',
            'page' => (int) $request->query('page', 1),
        ];
        $result = CatalogService::menu($filters);
        $this->ok([
            'products' => array_map([ApiPresenter::class, 'productCard'], $result['products']),
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'per_page' => $result['perPage'],
            'filters' => [
                'q' => $filters['q'],
                'category' => $filters['category'],
                'sort' => $filters['sort'],
                'offers' => $offers,
            ],
        ]);
    }

    public function show(Request $request, array $params = []): void
    {
        $product = CatalogService::findBySlug((string) ($params['slug'] ?? ''));
        if (!$product) {
            $this->fail('That dish is not on the menu.', 404);
        }
        $detail = ApiPresenter::productDetail($product);
        $detail['related'] = array_map(
            [ApiPresenter::class, 'productCard'],
            CatalogService::related($product, 4)
        );
        $this->ok(['product' => $detail]);
    }
}
