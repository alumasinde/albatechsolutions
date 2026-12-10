<?php
declare(strict_types=1);

namespace App\Core;

final class Http
{
    /** @return array{status:int, body:string, json:?array, error:?string} */
    public static function request(string $method, string $url, array $headers = [], ?array $json = null, int $timeout = 20): array
    {
        $ch = curl_init($url);
        $h = array_key_exists('Accept', $headers) ? [] : ['Accept: application/json'];
        foreach ($headers as $k => $v) {
            $h[] = "$k: $v";
        }
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
        ];
        if ($json !== null) {
            $h[] = 'Content-Type: application/json';
            $opts[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        $opts[CURLOPT_HTTPHEADER] = $h;
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $error = $body === false ? curl_error($ch) : null;
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $body = $body === false ? '' : (string) $body;
        $decoded = json_decode($body, true);
        return ['status' => $status, 'body' => $body, 'json' => is_array($decoded) ? $decoded : null, 'error' => $error];
    }
}
