<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Services\CatalogService;

final class HomeController extends Controller
{
    public function index(Request $request, array $params = []): void
    {
        $home = CatalogService::home();
        View::render('shop/home', [
            'title' => 'Foodie Lovers · Good Food, Good Mood',
            'categories' => CatalogService::categories(),
            'special' => $home['special'],
            'popular' => $home['popular'],
            'bestsellers' => $home['bestsellers'],
            'arrivals' => $home['arrivals'],
            'reviews' => $home['reviews'],
            'user' => Auth::user(),
        ]);
    }
}
