<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    /** Hidden login URL, e.g. LOGIN_PATH=/portal-access (default /admin/login). */
    public static function loginPath(): string
    {
        $p = '/' . trim((string) Env::get('LOGIN_PATH', '/admin/login'), '/');
        return $p === '/' ? '/admin/login' : $p;
    }

    public function handle(Request $request): void
    {
        if (!Auth::check()) {
            Session::put('intended', $request->path());
            Response::redirect(self::loginPath());
        }
        $idle = (int) Env::get('SESSION_IDLE_TIMEOUT', '1800');
        $absolute = (int) Env::get('SESSION_ABSOLUTE_TIMEOUT', '28800');
        $last = (int) Session::get('last_seen', time());
        $loginAt = (int) Session::get('login_at', time());
        if (time() - $last > $idle || time() - $loginAt > $absolute) {
            Auth::logout();
            Session::start();
            Session::flash('error', 'You were signed out after a period of inactivity.');
            Response::redirect(self::loginPath());
        }
        Session::put('last_seen', time());
        $user = Auth::user();
        if ($user) {
            Session::put('permissions', (new \App\Repositories\UserRepository())->permissionsFor((int) $user['role_id']));
        }
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }
}
