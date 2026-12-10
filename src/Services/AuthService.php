<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Repositories\UserRepository;

final class AuthService
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 900; // 15 minutes

    /** @return string|null error message, or null on success */
    public function attempt(string $email, string $password, string $ip): ?string
    {
        $key = 'login:' . sha1(strtolower($email) . '|' . $ip);
        $ipKey = 'login-ip:' . sha1($ip);
        if (RateLimiter::tooMany($key, self::MAX_ATTEMPTS, self::WINDOW) || RateLimiter::tooMany($ipKey, 30, self::WINDOW)) {
            return 'Too many attempts. Wait 15 minutes and try again.';
        }

        $users = new UserRepository();
        $user = $users->findByEmail($email);
        // constant-ish time even when user doesn't exist
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($password, $hash) || !$user || !$user['is_active']) {
            RateLimiter::hit($key, self::WINDOW);
            RateLimiter::hit($ipKey, self::WINDOW);
            return 'Wrong email or password.';
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $users->update((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        RateLimiter::clear($key);
        $users->touchLogin((int) $user['id']);
        Auth::login($user, $users->permissionsFor((int) $user['role_id']));
        return null;
    }
}
