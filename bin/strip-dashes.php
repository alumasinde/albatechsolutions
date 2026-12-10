<?php
declare(strict_types=1);

/**
 * Removes long dashes (— and –) from website text already in the database:
 * services, projects, FAQs, guides and non-secret settings.
 *   php bin/strip-dashes.php           show what would change
 *   php bin/strip-dashes.php --apply   save the changes
 * Safe to rerun: rows without dashes are left alone.
 */

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

$apply = in_array('--apply', $argv, true);
$db = Database::connection();

$tables = [
    'services' => ['name', 'tagline', 'summary', 'body', 'features', 'audience', 'price_suffix', 'price_label', 'timeline', 'badge', 'cta_label', 'wa_message', 'meta_title', 'meta_description'],
    'projects' => ['title', 'industry', 'location', 'summary', 'body', 'highlights', 'meta_title', 'meta_description'],
    'faqs'     => ['question', 'answer'],
    'guides'   => ['title', 'excerpt', 'body', 'meta_title', 'meta_description'],
];
$titleColumns = ['name', 'title', 'meta_title'];

// Phrases from the original seed that read better rewritten than with a plain comma.
$phrases = [
    'no slow sliders — just a clear offer' => 'no slow sliders. Just a clear offer',
    'contact you — then fix what matters' => 'contact you, then we fix what matters',
    'really pay — part cash, part M-Pesa, sometimes card — and still' => 'really pay (part cash, part M-Pesa, sometimes card) and still',
    'one simple web system — accessible on any phone' => 'one simple web system you can use on any phone',
    'may suit you better — ask us' => 'may suit you better. Ask us',
    'on WhatsApp — we file your return' => 'on WhatsApp. We file your return',
    'electronic tax invoices — we set it up' => 'electronic tax invoices. We set it up',
    'one you choose — easy for you to update' => 'one you choose. Easy for you to update',
    'Live availability — no double bookings' => 'Live availability, no double bookings',
    'Mon–Sat, 8:00am – 7:00pm' => 'Mon-Sat, 8:00am to 7:00pm',
];

$clean = static function (string $text, bool $isTitle) use ($phrases): string {
    $text = strtr($text, $phrases);
    if ($isTitle) {
        $text = preg_replace('/\s+—\s+/u', ': ', $text, 1);
    }
    $text = preg_replace('/(\d)\s*[–—]\s*(\d)/u', '$1-$2', $text); // 3–5 days -> 3-5 days
    $text = preg_replace('/\s+[—–]\s+/u', ', ', $text);
    return str_replace(['—', '–', '&mdash;', '&ndash;'], '-', $text);
};

$changed = 0;
foreach ($tables as $table => $columns) {
    $rows = $db->query('SELECT id, ' . implode(', ', $columns) . " FROM $table")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $set = [];
        foreach ($columns as $col) {
            $old = (string) ($row[$col] ?? '');
            if ($old === '' || !preg_match('/[—–]|&[mn]dash;/u', $old)) {
                continue;
            }
            $new = $clean($old, in_array($col, $titleColumns, true));
            if ($new !== $old) {
                $set[$col] = $new;
                echo "$table #{$row['id']} $col: " . mb_substr($new, 0, 90) . "\n";
            }
        }
        if ($set && $apply) {
            $sql = "UPDATE $table SET " . implode(', ', array_map(static fn($c) => "$c = ?", array_keys($set))) . ' WHERE id = ?';
            $db->prepare($sql)->execute([...array_values($set), $row['id']]);
        }
        $changed += count($set);
    }
}

$rows = $db->query('SELECT setting_key, setting_value FROM settings WHERE is_secret = 0')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    $old = (string) $row['setting_value'];
    if (!preg_match('/[—–]/u', $old)) {
        continue;
    }
    $new = $clean($old, str_contains($row['setting_key'], 'title'));
    echo "settings {$row['setting_key']}: $new\n";
    if ($apply) {
        $db->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?')->execute([$new, $row['setting_key']]);
    }
    $changed++;
}

echo $changed === 0
    ? "No dashes left in the database.\n"
    : ($apply ? "Updated $changed fields.\n" : "$changed fields would change. Run again with --apply to save.\n");
