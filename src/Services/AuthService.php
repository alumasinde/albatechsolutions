<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Log;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Repositories\MailboxRepository;
use App\Repositories\UserRepository;
use App\Services\Mail\SmtpClient;

final class AuthService
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 900; // 15 minutes

    /** @return string|null error message, or null on success (or pending 2FA) */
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

        // Second factor: park the verified user in session and let the
        // challenge page finish the login once the TOTP code checks out.
        if (!empty($user['totp_enabled'])) {
            Session::put('pending_2fa', (int) $user['id']);
            Session::put('pending_2fa_at', time());
            Audit::log('auth.password_ok', $user['email'], $user);
            return null;
        }

        $this->complete($user, $ip);
        return null;
    }

    /** Finishes the login: session, timestamp, alert email, audit. */
    public function complete(array $user, string $ip): void
    {
        $users = new UserRepository();
        $users->touchLogin((int) $user['id']);
        Auth::login($user, $users->permissionsFor((int) $user['role_id']));
        Audit::log('auth.login', $user['email'], $user);
        $this->alertLogin($user, $ip);
    }

    /** "Was this you?" email on every successful login. Fails silently. */
    private function alertLogin(array $user, string $ip): void
    {
        try {
            $mailboxes = new MailboxRepository();
            $sender = $mailboxes->defaultSender();
            if (!$sender) {
                return;
            }
            $site = SettingsService::instance()->get('site_name', 'AlbaTech Solutions');
            $when = date('D j M Y, H:i') . ' EAT';
            $text = "Hi {$user['name']},\n\nSomeone just signed in to the {$site} admin panel with your account.\n\nTime: {$when}\nIP address: {$ip}\n\nIf this was you, no action is needed. If it wasn't, sign in and change your password immediately, then review Admin → Audit log.\n\n— {$site}";

            $to = [$user['email']];
            $notify = (string) SettingsService::instance()->get('notify_email');
            if ($notify && !in_array(strtolower($notify), array_map('strtolower', $to), true)) {
                $to[] = $notify;
            }
            $smtp = new SmtpClient($sender['smtp_host'], (int) $sender['smtp_port'], $sender['smtp_encryption'], $sender['username'], Crypto::decrypt($sender['password_enc']));
            foreach ($to as $addr) {
                $smtp->send([
                    'from_email' => $sender['email'], 'from_name' => $site,
                    'to' => $addr, 'subject' => "Admin sign-in to {$site} — {$when}", 'text' => $text,
                ]);
            }
        } catch (\Throwable $e) {
            Log::write('mail', 'Login alert failed: ' . $e->getMessage());
        }
    }
}
