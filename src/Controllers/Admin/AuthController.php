<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $this->view('admin/login.twig', ['seo' => ['title' => 'Sign in', 'robots' => 'noindex']]);
    }

    public function login(): void
    {
        $email = (string) $this->request->input('email', '');
        $error = (new AuthService())->attempt($email, (string) ($_POST['password'] ?? ''), $this->request->ip());
        if ($error) {
            Session::withOld(['email' => $email]);
            $this->flash('error', $error);
            $this->redirect(\App\Middleware\AuthMiddleware::loginPath());
        }
        $intended = (string) Session::get('intended', '/admin');
        Session::forget('intended');
        $this->redirect(str_starts_with($intended, '/admin') ? $intended : '/admin');
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect(\App\Middleware\AuthMiddleware::loginPath());
    }
}
