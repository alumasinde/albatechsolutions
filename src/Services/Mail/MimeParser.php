<?php
declare(strict_types=1);

namespace App\Services\Mail;

/** Minimal, dependency-free RFC 5322 / MIME parser for inbound mail. */
final class MimeParser
{
    public static function parse(string $raw): array
    {
        $raw = str_replace("\r\n", "\n", $raw);
        [$headerBlock, $body] = array_pad(explode("\n\n", $raw, 2), 2, '');
        $headers = self::parseHeaders($headerBlock);

        $result = ['text' => '', 'html' => '', 'attachments' => []];
        self::walk($headers, $body, $result);

        if (trim($result['text']) === '' && $result['html'] !== '') {
            $result['text'] = self::htmlToText($result['html']);
        }
        [$fromName, $fromEmail] = self::address($headers['from'] ?? '');
        $replyTo = isset($headers['reply-to']) ? self::address($headers['reply-to'])[1] : null;

        return [
            'headers' => $headers,
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'reply_to' => $replyTo,
            'subject' => self::decodeHeader($headers['subject'] ?? '(no subject)'),
            'message_id' => self::angle($headers['message-id'] ?? ''),
            'in_reply_to' => self::angle($headers['in-reply-to'] ?? ''),
            'references' => array_values(array_filter(array_map([self::class, 'angle'], preg_split('/\s+/', $headers['references'] ?? '') ?: []))),
            'date' => isset($headers['date']) && strtotime($headers['date']) ? date('Y-m-d H:i:s', strtotime($headers['date'])) : null,
            'text' => trim($result['text']),
            'visible_text' => self::stripQuoted(trim($result['text'])),
            'html' => $result['html'],
            'attachments' => $result['attachments'],
            'is_automated' => self::isAutomated($headers, $fromEmail),
        ];
    }

    public static function parseHeaders(string $block): array
    {
        $block = preg_replace("/\n[ \t]+/", ' ', $block) ?? $block; // unfold
        $headers = [];
        foreach (explode("\n", $block) as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = explode(':', $line, 2);
            $k = strtolower(trim($k));
            if (!isset($headers[$k])) {
                $headers[$k] = trim($v);
            }
        }
        return $headers;
    }

    private static function walk(array $headers, string $body, array &$result, int $depth = 0): void
    {
        if ($depth > 10) {
            return;
        }
        [$type, $params] = self::contentType($headers['content-type'] ?? 'text/plain');
        $disposition = strtolower($headers['content-disposition'] ?? '');

        if (str_starts_with($type, 'multipart/') && !empty($params['boundary'])) {
            $boundary = '--' . $params['boundary'];
            $parts = explode($boundary, $body);
            array_shift($parts); // preamble
            foreach ($parts as $part) {
                if (str_starts_with($part, '--')) {
                    break; // closing boundary
                }
                $part = ltrim($part, "\n");
                [$h, $b] = array_pad(explode("\n\n", $part, 2), 2, '');
                self::walk(self::parseHeaders($h), $b, $result, $depth + 1);
            }
            return;
        }

        if ($type === 'message/rfc822') {
            return; // forwarded message attached; ignore contents
        }

        $isAttachment = str_starts_with($disposition, 'attachment') || (!str_starts_with($type, 'text/'));
        if ($isAttachment) {
            $name = $params['name'] ?? (preg_match('/filename\*?="?([^";]+)"?/i', $disposition, $m) ? $m[1] : 'attachment');
            $result['attachments'][] = self::decodeHeader($name);
            return;
        }

        $decoded = self::decodeBody($body, strtolower($headers['content-transfer-encoding'] ?? '7bit'));
        $decoded = self::toUtf8($decoded, $params['charset'] ?? 'UTF-8');
        if ($type === 'text/html') {
            $result['html'] .= $decoded;
        } else {
            $result['text'] .= ($result['text'] === '' ? '' : "\n") . $decoded;
        }
    }

    private static function contentType(string $value): array
    {
        $parts = array_map('trim', explode(';', $value));
        $type = strtolower(array_shift($parts) ?: 'text/plain');
        $params = [];
        foreach ($parts as $p) {
            if (str_contains($p, '=')) {
                [$k, $v] = explode('=', $p, 2);
                $params[strtolower(trim($k))] = trim($v, " \"'");
            }
        }
        return [$type, $params];
    }

    private static function decodeBody(string $body, string $encoding): string
    {
        return match ($encoding) {
            'base64' => (string) base64_decode(preg_replace('/\s+/', '', $body) ?? '', false),
            'quoted-printable' => quoted_printable_decode($body),
            default => $body,
        };
    }

    private static function toUtf8(string $s, string $charset): string
    {
        $charset = strtoupper(trim($charset));
        if ($charset === '' || $charset === 'UTF-8' || $charset === 'US-ASCII') {
            return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
        }
        $out = @mb_convert_encoding($s, 'UTF-8', $charset);
        return $out !== false && $out !== '' ? $out : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
    }

    public static function decodeHeader(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
        return trim($decoded !== false ? $decoded : mb_decode_mimeheader($value));
    }

    /** @return array{0:?string,1:?string} [name, email] */
    public static function address(string $value): array
    {
        $value = self::decodeHeader($value);
        if (preg_match('/^\s*"?([^"<]*?)"?\s*<([^>]+)>/', $value, $m)) {
            return [trim($m[1]) ?: null, strtolower(trim($m[2]))];
        }
        if (preg_match('/([A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,})/i', $value, $m)) {
            return [null, strtolower($m[1])];
        }
        return [null, null];
    }

    private static function angle(string $v): string
    {
        return trim($v, " <>\t");
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|head)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>|</p>|</div>|</tr>|</h[1-6]>|</li>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        return trim(preg_replace("/\n\s*\n\s*\n+/", "\n\n", $text) ?? $text);
    }

    /** Remove quoted history ("On ... wrote:", "> ..." lines, forwarded headers) for a clean thread view. */
    public static function stripQuoted(string $text): string
    {
        $patterns = [
            '/\n\s*On .{5,200}(\n.{0,120})?wrote:\s*\n.*/s',
            '/\n-{2,}\s*Original Message\s*-{2,}.*/si',
            '/\n_{10,}\s*\nFrom:.*/s',
            '/\nFrom:\s.*\nSent:\s.*/s',
        ];
        foreach ($patterns as $p) {
            $text = preg_replace($p, '', $text) ?? $text;
        }
        $lines = array_filter(explode("\n", $text), static fn($l) => !str_starts_with(ltrim($l), '>'));
        $out = trim(implode("\n", $lines));
        return $out !== '' ? $out : $text;
    }

    private static function isAutomated(array $h, ?string $from): bool
    {
        $auto = strtolower($h['auto-submitted'] ?? 'no');
        $prec = strtolower($h['precedence'] ?? '');
        return ($auto !== 'no' && $auto !== '')
            || in_array($prec, ['bulk', 'junk', 'list', 'auto_reply'], true)
            || isset($h['x-autoreply']) || isset($h['x-autorespond'])
            || ($from && preg_match('/^(no-?reply|mailer-daemon|postmaster|notifications?)@/i', $from));
    }
}
