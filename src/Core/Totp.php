<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal RFC 6238 TOTP (SHA-1, 30s step, 6 digits) — compatible with
 * Google Authenticator, Authy, 1Password etc. No external dependency.
 */
final class Totp
{
    private const PERIOD = 30;
    private const DIGITS = 6;

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function code(string $base32Secret, ?int $timestamp = null): string
    {
        $secret = self::base32Decode($base32Secret);
        $counter = intdiv($timestamp ?? time(), self::PERIOD);
        $hash = hash_hmac('sha1', pack('N*', 0, $counter), $secret, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % (10 ** self::DIGITS);
        return str_pad((string) $value, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Accepts the current step plus/minus one, to tolerate device clock drift. */
    public static function verify(string $base32Secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        foreach ([-1, 0, 1] as $step) {
            if (hash_equals(self::code($base32Secret, time() + $step * self::PERIOD), $code)) {
                return true;
            }
        }
        return false;
    }

    /** otpauth:// URI for manual entry into an authenticator app. */
    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer) . '&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    private static function base32Encode(string $bin): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $out = '';
        $bits = 0;
        $buffer = 0;
        foreach (str_split($bin) as $char) {
            $buffer = ($buffer << 8) | ord($char);
            $bits += 8;
            while ($bits >= 5) {
                $out .= $alphabet[($buffer >> ($bits - 5)) & 31];
                $bits -= 5;
            }
        }
        if ($bits > 0) {
            $out .= $alphabet[($buffer << (5 - $bits)) & 31];
        }
        return $out;
    }

    private static function base32Decode(string $b32): string
    {
        $alphabet = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
        $bin = '';
        $bits = 0;
        $buffer = 0;
        foreach (str_split(strtoupper($b32)) as $char) {
            if (!isset($alphabet[$char])) {
                continue;
            }
            $buffer = ($buffer << 5) | $alphabet[$char];
            $bits += 5;
            if ($bits >= 8) {
                $bin .= chr(($buffer >> ($bits - 8)) & 0xFF);
                $bits -= 8;
            }
        }
        return $bin;
    }
}
