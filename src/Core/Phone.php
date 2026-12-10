<?php
declare(strict_types=1);

namespace App\Core;

final class Phone
{
    /** Normalises Kenyan numbers to 2547XXXXXXXX / 2541XXXXXXXX. Returns null if invalid. */
    public static function normalize(string $input): ?string
    {
        $d = preg_replace('/\D+/', '', $input) ?? '';
        if (str_starts_with($d, '0') && strlen($d) === 10) {
            $d = '254' . substr($d, 1);
        } elseif (strlen($d) === 9 && ($d[0] === '7' || $d[0] === '1')) {
            $d = '254' . $d;
        }
        return preg_match('/^254[17]\d{8}$/', $d) ? $d : null;
    }

    /** International digits (any country) for WhatsApp IDs. */
    public static function digits(string $input): string
    {
        return preg_replace('/\D+/', '', $input) ?? '';
    }

    public static function pretty(?string $msisdn): string
    {
        if (!$msisdn) {
            return '';
        }
        if (preg_match('/^254(\d{3})(\d{3})(\d{3})$/', $msisdn, $m)) {
            return "0{$m[1]} {$m[2]} {$m[3]}";
        }
        return '+' . $msisdn;
    }
}
