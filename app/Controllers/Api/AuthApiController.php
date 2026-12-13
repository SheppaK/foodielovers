<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\ApiAuth;
use App\Core\Request;
use App\Services\UserService;
use RuntimeException;

final class AuthApiController extends ApiController
{
    public function register(Request $request, array $params = []): void
    {
        $data = $this->validate($request, [
            'first_name' => 'required|name|max:80',
            'last_name' => 'required|name|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone',
            'password' => 'required|password|confirmed',
        ]);
        try {
            $created = ApiAuth::register([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => (string) $request->input('password'),
            ]);
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $payload = [
            'token' => $created['token'],
            'user' => ApiPresenter::user($created['user']),
        ];
        if (!empty($created['verify_url'])) {
            $payload['verify_url'] = $created['verify_url'];
        }
        $this->ok($payload, 'Account created. Confirm your email before you check out.', 201);
    }

    public function login(Request $request, array $params = []): void
    {
        $data = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);
        $result = ApiAuth::login($data['email'], (string) $request->input('password'));
        if (!$result['ok']) {
            $this->fail((string) $result['message'], (int) $result['status']);
        }
        $this->ok([
            'token' => $result['token'],
            'user' => ApiPresenter::user($result['user']),
        ], 'Signed in.');
    }

    public function logout(Request $request, array $params = []): void
    {
        $this->user();
        ApiAuth::revokeCurrent();
        Auth::setUser(null);
        $this->ok([], 'You have signed out.');
    }

    public function me(Request $request, array $params = []): void
    {
        $this->ok(['user' => ApiPresenter::user($this->user())]);
    }

    public function verify(Request $request, array $params = []): void
    {
        $token = (string) $request->input('token', '');
        if (!UserService::verify($token)) {
            $this->fail('That verification link is invalid or expired.', 422);
        }
        $user = Auth::user();
        if ($user) {
            $fresh = Auth::load((int) $user['id']);
            if ($fresh) {
                Auth::setUser($fresh);
                $user = $fresh;
            }
        }
        $this->ok([
            'user' => $user ? ApiPresenter::user($user) : null,
        ], 'Email verified. You can place orders.');
    }

    public function resend(Request $request, array $params = []): void
    {
        $user = $this->user();
        if (!empty($user['email_verified_at'])) {
            $this->ok(['user' => ApiPresenter::user($user)], 'Your email is already verified.');
        }
        try {
            $url = UserService::issueVerification((int) $user['id']);
        } catch (RuntimeException $e) {
            $this->fail($e->getMessage());
        }
        $payload = [];
        if ((string) config('mail.driver') === 'log') {
            $payload['verify_url'] = $url;
        }
        $this->ok($payload, 'Verification email sent.');
    }
}
