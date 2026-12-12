<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Crypto;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Totp;
use App\Middleware\AuthMiddleware;
use App\Repositories\UserRepository;
use App\Services\Audit;
use App\Services\AuthService;

final class AuthController extends Controller
{
    /** Second-factor session stays pending at most this long. */
    private const PENDING_TTL = 300;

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
            $this->redirect(AuthMiddleware::loginPath());
        }
        if (Session::get('pending_2fa')) {
            $this->redirect('/admin/2fa');
        }
        $this->goToIntended();
    }

    public function showChallenge(): void
    {
        if (!$this->pendingUser()) {
            $this->redirect(AuthMiddleware::loginPath());
        }
        $this->view('admin/twofactor.twig', ['seo' => ['title' => 'Two-factor check', 'robots' => 'noindex']]);
    }

    public function verifyChallenge(): void
    {
        $user = $this->pendingUser();
        if (!$user) {
            $this->redirect(AuthMiddleware::loginPath());
        }

        $key = '2fa:' . $user['id'] . ':' . sha1($this->request->ip());
        if (RateLimiter::tooMany($key, 5, self::PENDING_TTL)) {
            Session::forget('pending_2fa');
            Session::forget('pending_2fa_at');
            $this->flash('error', 'Too many wrong codes. Sign in again.');
            $this->redirect(AuthMiddleware::loginPath());
        }

        $code = (string) $this->request->input('code', '');
        if (!Totp::verify(Crypto::decrypt((string) $user['totp_secret_enc']), $code)) {
            RateLimiter::hit($key, self::PENDING_TTL);
            Audit::log('auth.2fa_failed', $user['email'], $user);
            $this->flash('error', 'That code is wrong. Try again.');
            $this->redirect('/admin/2fa');
        }

        Session::forget('pending_2fa');
        Session::forget('pending_2fa_at');
        (new AuthService())->complete($user, $this->request->ip());
        $this->goToIntended();
    }

    public function logout(): void
    {
        Audit::log('auth.logout', Auth::user()['email'] ?? '');
        Auth::logout();
        $this->redirect(AuthMiddleware::loginPath());
    }

    private function pendingUser(): ?array
    {
        $id = (int) Session::get('pending_2fa', 0);
        $at = (int) Session::get('pending_2fa_at', 0);
        if (!$id || !$at || time() - $at > self::PENDING_TTL) {
            Session::forget('pending_2fa');
            Session::forget('pending_2fa_at');
            return null;
        }
        $user = (new UserRepository())->find($id);
        return ($user && $user['is_active'] && !empty($user['totp_enabled'])) ? $user : null;
    }

    private function goToIntended(): void
    {
        $intended = (string) Session::get('intended', '/admin');
        Session::forget('intended');
        $this->redirect(str_starts_with($intended, '/admin') ? $intended : '/admin');
    }
}
