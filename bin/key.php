<?php
declare(strict_types=1);

/** Generates APP_KEY in .env (only if empty, unless --force). */
if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
$root = dirname(__DIR__);
$env = $root . '/.env';
if (!is_file($env)) {
    copy($root . '/.env.example', $env);
    echo "Created .env from .env.example\n";
}
$contents = (string) file_get_contents($env);
$force = in_array('--force', $argv, true);
if (preg_match('/^APP_KEY=(.+)$/m', $contents, $m) && trim($m[1]) !== '' && !$force) {
    exit("APP_KEY already set. Use --force to replace it (stored mailbox passwords and tokens will need re-entering).\n");
}
$key = 'base64:' . base64_encode(random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES));
$contents = preg_match('/^APP_KEY=.*$/m', $contents)
    ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $contents)
    : "APP_KEY=$key\n" . $contents;
file_put_contents($env, $contents);
echo "APP_KEY generated.\n";
