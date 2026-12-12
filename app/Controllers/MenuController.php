<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Services\CatalogService;

final class MenuController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        $offers = $request->path() === '/offers' || $request->query('offers') === '1';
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
        View::render('shop/menu', [
            'title' => $offers ? 'Offers' : 'Menu',
            'heading' => $offers ? 'Limited offers' : 'The menu',
            'headingKicker' => $offers ? 'Today' : 'Foodie Lovers',
            'formAction' => $offers ? '/offers' : '/menu',
            'categories' => CatalogService::categories(),
            'filters' => $filters,
            'result' => CatalogService::menu($filters),
        ]);
    }
}
