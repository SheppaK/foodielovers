<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\UserService;
use RuntimeException;

final class AuthController extends Controller
{
    public function loginForm(Request $request, array $params = []): void
    {
        View::render('auth/login', ['title' => 'Sign in']);
    }

    public function login(Request $request, array $params = []): void
    {
        $data = $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required|min:8',
        ]);
        $email = strtolower($data['email']);
        if (Auth::tooManyAttempts($email)) {
            Session::flash('error', 'Too many sign-in attempts. Wait 15 minutes and try again.');
            back();
        }
        $remember = $request->input('remember') ? true : false;
        if (!Auth::attempt($email, (string) $request->input('password'), $remember)) {
            if (empty($_SESSION['_flash_next']['error'])) {
                Session::flash('error', 'Those details do not match an account.');
            }
            Session::flash('_old', ['email' => $email]);
            back();
        }
        redirect(Auth::intended(is_staff() ? '/admin' : '/account'));
    }

    public function registerForm(Request $request, array $params = []): void
    {
        View::render('auth/register', ['title' => 'Create account']);
    }

    public function register(Request $request, array $params = []): void
    {
        if (trim((string) $request->input('company', '')) !== '') {
            Session::flash('error', 'Registration could not be completed.');
            back();
        }
        $data = $this->validate($request, [
            'first_name' => 'required|name|max:80',
            'last_name' => 'required|name|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'required|phone',
            'password' => 'required|password|confirmed',
        ]);
        try {
            $created = UserService::register($data);
            $user = Database::fetch('SELECT * FROM users WHERE id = :id', ['id' => $created['id']]);
            Auth::login($user);
            if ((string) config('mail.driver') === 'log') {
                Session::flash('dev_link', $created['verify_url']);
            }
            Session::flash('success', 'Account created. Confirm your email before you check out.');
            redirect('/account');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            Session::flash('_old', [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);
            back();
        }
    }

    public function logout(Request $request, array $params = []): void
    {
        Auth::logout();
        Session::flash('success', 'You have signed out.');
        redirect('/');
    }

    public function forgotForm(Request $request, array $params = []): void
    {
        View::render('auth/forgot', ['title' => 'Forgot password']);
    }

    public function forgot(Request $request, array $params = []): void
    {
        $data = $this->validate($request, ['email' => 'required|email']);
        UserService::requestReset($data['email']);
        $dev = UserService::devResetUrl();
        if ($dev && (string) config('mail.driver') === 'log') {
            Session::flash('dev_link', $dev);
        }
        Session::flash('success', 'If that email is registered, a reset link is on its way.');
        redirect('/login');
    }

    public function resetForm(Request $request, array $params = []): void
    {
        View::render('auth/reset', [
            'title' => 'New password',
            'token' => $request->string('token') ?: (string) $request->query('token', ''),
        ]);
    }

    public function reset(Request $request, array $params = []): void
    {
        $data = $this->validate($request, ['password' => 'required|password|confirmed']);
        $ok = UserService::resetPassword($request->string('token'), $data['password']);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Password updated. You can sign in.' : 'That reset link is invalid or expired.');
        redirect('/login');
    }

    public function verify(Request $request, array $params = []): void
    {
        $ok = UserService::verify((string) $request->query('token', ''));
        Session::flash($ok ? 'success' : 'error', $ok ? 'Email verified. You can place orders.' : 'That verification link is invalid or expired.');
        redirect(Auth::check() ? '/account' : '/login');
    }

    public function resend(Request $request, array $params = []): void
    {
        $user = Auth::user();
        if (!$user) {
            redirect('/login');
        }
        if (!empty($user['email_verified_at'])) {
            Session::flash('success', 'Your email is already verified.');
            redirect('/account');
        }
        try {
            $url = UserService::issueVerification((int) $user['id']);
            if ((string) config('mail.driver') === 'log') {
                Session::flash('dev_link', $url);
            }
            Session::flash('success', 'Verification email sent.');
        } catch (RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        redirect('/account');
    }
}
