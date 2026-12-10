<?php
declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepository;

final class Auth
{
    private static ?array $user = null;

    public static function login(array $user, array $permissions): void
    {
        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('permissions', $permissions);
        Session::put('login_at', time());
        self::$user = $user;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }

    public static function id(): ?int
    {
        $id = Session::get('user_id');
        return $id ? (int) $id : null;
    }

    public static function user(): ?array
    {
        if (self::$user === null && ($id = self::id())) {
            self::$user = (new UserRepository())->find($id);
            if (!self::$user || !self::$user['is_active']) {
                self::logout();
                return null;
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function can(string $permission): bool
    {
        $perms = Session::get('permissions', []);
        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
