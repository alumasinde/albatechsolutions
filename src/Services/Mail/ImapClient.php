<?php
declare(strict_types=1);

namespace App\Services\Mail;

/**
 * Tiny IMAP4rev1 client over PHP streams — no ext-imap needed (removed from core in PHP 8.4).
 * Works with Gmail (imap.gmail.com:993 SSL + App Password), cPanel, Zoho, Outlook (basic auth where allowed).
 */
final class ImapClient
{
    /** @var resource|null */
    private $fp = null;
    private int $tag = 0;

    public function connect(string $host, int $port, string $encryption, int $timeout = 25): void
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            throw new \RuntimeException("IMAP connect to $host:$port failed: $errstr ($errno)");
        }
        stream_set_timeout($fp, $timeout);
        $this->fp = $fp;
        $greeting = $this->readLine();
        if (!str_starts_with($greeting, '* OK') && !str_starts_with($greeting, '* PREAUTH')) {
            throw new \RuntimeException('Unexpected IMAP greeting: ' . trim($greeting));
        }
        if ($encryption === 'tls') {
            $this->command('STARTTLS');
            if (!stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('IMAP STARTTLS failed');
            }
        }
    }

    public function login(string $user, string $password): void
    {
        $this->command('LOGIN ' . $this->quote($user) . ' ' . $this->quote($password), 'Login failed. For Gmail, turn on 2-Step Verification and use an App Password.');
    }

    /** @return int|null UIDVALIDITY */
    public function select(string $folder): ?int
    {
        $r = $this->command('SELECT ' . $this->quote($folder));
        return preg_match('/UIDVALIDITY (\d+)/', $r['text'], $m) ? (int) $m[1] : null;
    }

    /** @return int[] */
    public function uidSearch(string $criteria): array
    {
        $r = $this->command('UID SEARCH ' . $criteria);
        if (preg_match('/^\* SEARCH ?([\d ]*)\r?$/m', $r['text'], $m)) {
            return array_map('intval', array_filter(explode(' ', trim($m[1])), 'strlen'));
        }
        return [];
    }

    public function fetchRaw(int $uid): ?string
    {
        $r = $this->command("UID FETCH $uid (BODY.PEEK[])");
        return $r['literals'][0] ?? null;
    }

    public function logout(): void
    {
        if ($this->fp) {
            try {
                $this->command('LOGOUT');
            } catch (\Throwable) {
            }
            fclose($this->fp);
            $this->fp = null;
        }
    }

    public function __destruct()
    {
        if ($this->fp) {
            @fclose($this->fp);
        }
    }

    /** @return array{text:string, literals:string[]} */
    private function command(string $cmd, ?string $failMessage = null): array
    {
        $tag = 'A' . str_pad((string) ++$this->tag, 4, '0', STR_PAD_LEFT);
        fwrite($this->fp, "$tag $cmd\r\n");
        $text = '';
        $literals = [];
        while (true) {
            $line = $this->readLine();
            // literal: line ends with {N}
            while (preg_match('/\{(\d+)\}\r\n$/', $line, $m)) {
                $text .= $line;
                $literals[] = $this->readBytes((int) $m[1]);
                $line = $this->readLine();
            }
            $text .= $line;
            if (str_starts_with($line, $tag . ' ')) {
                $status = substr($line, strlen($tag) + 1, 3);
                if (strtoupper($status) !== 'OK ') {
                    $verb = explode(' ', $cmd)[0];
                    throw new \RuntimeException($failMessage ?? ("IMAP $verb failed: " . trim(substr($line, strlen($tag) + 1))));
                }
                return ['text' => $text, 'literals' => $literals];
            }
        }
    }

    private function readLine(): string
    {
        $line = fgets($this->fp);
        if ($line === false) {
            $meta = stream_get_meta_data($this->fp);
            throw new \RuntimeException($meta['timed_out'] ? 'IMAP connection timed out' : 'IMAP connection closed');
        }
        return $line;
    }

    private function readBytes(int $n): string
    {
        $buf = '';
        while (strlen($buf) < $n) {
            $chunk = fread($this->fp, min(8192, $n - strlen($buf)));
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->fp);
                if ($meta['timed_out'] || feof($this->fp)) {
                    throw new \RuntimeException('IMAP connection lost while downloading a message');
                }
                continue;
            }
            $buf .= $chunk;
        }
        return $buf;
    }

    private function quote(string $s): string
    {
        $s = str_replace(["\r", "\n", "\0"], '', $s); // never allow a second IMAP command
        return '"' . addcslashes($s, "\"\\") . '"';
    }
}
