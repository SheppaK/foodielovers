<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Session;

final class NewsletterController extends Controller
{
    public function store(Request $request, array $params = []): void
    {
        $data = $this->validate($request, ['email' => 'required|email|max:190']);
        $email = strtolower($data['email']);
        $existing = Database::fetch('SELECT * FROM newsletter_subscribers WHERE email = :email', ['email' => $email]);
        if ($existing) {
            Database::update('newsletter_subscribers', ['is_active' => 1, 'unsubscribed_at' => null], 'id = :id', ['id' => (int) $existing['id']]);
        } else {
            Database::insert('newsletter_subscribers', ['email' => $email, 'is_active' => 1]);
        }
        Session::flash('success', 'You are on the list.');
        redirect('/');
    }
}
