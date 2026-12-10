<?php
declare(strict_types=1);

namespace App\Services\Mail;

/** Minimal SMTP client (SSL 465 / STARTTLS 587, AUTH LOGIN). Gmail: smtp.gmail.com:465 + App Password. */
final class SmtpClient
{
    /** @var resource|null */
    private $fp = null;

    public function __construct(
        private string $host,
        private int $port,
        private string $encryption,
        private string $username,
        private string $password,
    ) {
    }

    /**
     * @param array{from_email:string, from_name:string, to:string, to_name?:?string, subject:string, text:string,
     *              in_reply_to?:?string, references?:array, reply_to?:?string} $mail
     * @return string Message-ID (without angle brackets)
     */
    public function send(array $mail): string
    {
        foreach (['from_email', 'from_name', 'to', 'to_name', 'subject', 'in_reply_to', 'reply_to'] as $k) {
            if (isset($mail[$k])) {
                $mail[$k] = self::oneLine((string) $mail[$k]);
            }
        }
        $mail['references'] = array_map([self::class, 'oneLine'], $mail['references'] ?? []);
        foreach (['from_email', 'to'] as $k) {
            if (!filter_var($mail[$k], FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException("Invalid email address in '$k'.");
            }
        }
        $this->open();
        try {
            $this->cmd('MAIL FROM:<' . $mail['from_email'] . '>', [250]);
            $this->cmd('RCPT TO:<' . $mail['to'] . '>', [250, 251]);
            $this->cmd('DATA', [354]);
            $domain = substr(strrchr($mail['from_email'], '@') ?: '@localhost', 1);
            $messageId = bin2hex(random_bytes(12)) . '@' . $domain;
            $this->write($this->build($mail, $messageId) . "\r\n.");
            $this->expect([250]);
            $this->cmd('QUIT', [221]);
            return $messageId;
        } finally {
            $this->close();
        }
    }

    /** Connect + authenticate only (used by "Test connection"). */
    public function test(): void
    {
        $this->open();
        $this->cmd('QUIT', [221]);
        $this->close();
    }

    private function open(): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $remote = ($this->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect to {$this->host}:{$this->port} failed: $errstr ($errno)");
        }
        stream_set_timeout($fp, 25);
        $this->fp = $fp;
        $this->expect([220]);
        $helo = gethostname() ?: 'localhost';
        $this->cmd("EHLO $helo", [250]);
        if ($this->encryption === 'tls') {
            $this->cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('SMTP STARTTLS failed');
            }
            $this->cmd("EHLO $helo", [250]);
        }
        $this->cmd('AUTH LOGIN', [334]);
        $this->cmd(base64_encode(self::oneLine($this->username)), [334]);
        try {
            $this->cmd(base64_encode($this->password), [235]);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException('SMTP login failed. For Gmail use an App Password. (' . $e->getMessage() . ')');
        }
    }

    private function build(array $m, string $messageId): string
    {
        $enc = static fn(string $s) => preg_match('/[^\x20-\x7E]/', $s) ? mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n") : $s;
        $name = static fn(?string $n) => $n ? '"' . addcslashes($enc($n), '"') . '" ' : '';
        $headers = [
            'Date: ' . date('r'),
            'From: ' . $name($m['from_name']) . '<' . $m['from_email'] . '>',
            'To: ' . $name($m['to_name'] ?? null) . '<' . $m['to'] . '>',
            'Subject: ' . $enc($m['subject']),
            'Message-ID: <' . $messageId . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
        ];
        if (!empty($m['reply_to'])) {
            $headers[] = 'Reply-To: <' . $m['reply_to'] . '>';
        }
        if (!empty($m['in_reply_to'])) {
            $headers[] = 'In-Reply-To: <' . $m['in_reply_to'] . '>';
        }
        if (!empty($m['references'])) {
            $headers[] = 'References: ' . implode(' ', array_map(static fn($r) => "<$r>", $m['references']));
        }
        $text = str_replace(["\r\n", "\r"], "\n", $m['text']);
        $body = quoted_printable_encode(str_replace("\n", "\r\n", $text));
        $body = preg_replace('/^\./m', '..', $body) ?? $body; // dot-stuffing
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    /** Removes CR, LF and NUL so values can never start a new header or SMTP command. */
    public static function oneLine(string $v): string
    {
        return trim(preg_replace('/[\r\n\0]+/', ' ', $v) ?? '');
    }

    private function cmd(string $line, array $okCodes): string
    {
        $this->write($line);
        return $this->expect($okCodes);
    }

    private function write(string $data): void
    {
        fwrite($this->fp, $data . "\r\n");
    }

    private function expect(array $okCodes): string
    {
        $response = '';
        while (($line = fgets($this->fp, 1024)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $okCodes, true)) {
            throw new \RuntimeException('SMTP error: ' . trim($response ?: 'no response'));
        }
        return $response;
    }

    private function close(): void
    {
        if ($this->fp) {
            @fclose($this->fp);
            $this->fp = null;
        }
    }
}
