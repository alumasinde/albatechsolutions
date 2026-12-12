<?php
declare(strict_types=1);

/**
 * Imports the labelled guide drafts in database/seeds/guides/*.md into the
 * guides table (upserts by slug — safe to rerun). Publishes them immediately.
 *
 * On the server, after `git pull`:  php bin/import-guides.php
 * Or point it at another folder:    php bin/import-guides.php /path/to/dir
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Database;

$dir = $argv[1] ?? BASE_PATH . '/database/seeds/guides';
$files = glob(rtrim($dir, '/') . '/*.md') ?: [];
if (!$files) {
    exit("No .md drafts found in $dir\n");
}
sort($files);
$db = Database::connection();

/**
 * Draft format: blank-line separated blocks, each "LABEL:\nvalue". Everything
 * after the "BODY (paste into Body field):" divider is the HTML body.
 */
$parse = static function (string $md): array {
    $out = [];
    if (!preg_match('/-{20,}\s*\nBODY \(paste into Body field\):\s*\n-{20,}\s*\n(.*)\z/ms', $md, $m)) {
        return $out;
    }
    $out['body'] = trim($m[1]);
    $head = substr($md, 0, (int) strpos($md, $m[0]));
    foreach (preg_split('/\n\s*\n/', $head) as $block) {
        if (preg_match('/^([A-Z][^\n]*):\s*\n(.*)\z/ms', trim($block), $b)) {
            $out[strtoupper(trim($b[1]))] = trim($b[2]);
        }
    }
    return $out;
};

$find = static function (array $f, string ...$labels): string {
    foreach ($labels as $l) {
        if (isset($f[$l]) && $f[$l] !== '') {
            return $f[$l];
        }
    }
    return '';
};

foreach ($files as $file) {
    $f = $parse((string) file_get_contents($file));

    $title = $find($f, 'TITLE (H1)', 'TITLE');
    $slug = $find($f, 'SLUG');
    $excerpt = $find($f, 'EXCERPT');
    $focus = $find($f, 'FOCUS KEYWORD');
    $metaTitle = $find($f, 'SEO TITLE (META_TITLE, MAX 70)', 'SEO TITLE');
    $metaDesc = $find($f, 'META DESCRIPTION (MAX 170)', 'META DESCRIPTION');
    $topic = $find($f, 'TOPIC LABEL', 'TOPIC');
    $serviceRef = $find($f, 'LINKED SERVICE');
    $body = $f['body'] ?? '';

    if (!$title || !$slug || !$excerpt || !$body) {
        echo "SKIP " . basename($file) . " — missing title/slug/excerpt/body\n";
        continue;
    }

    // "Business Website Design (website-design-kenya)" -> the slug in parens
    $serviceId = null;
    if (preg_match('/\(([a-z0-9-]+)\)\s*$/', $serviceRef, $m)) {
        $q = $db->prepare('SELECT id FROM services WHERE slug = ? AND deleted_at IS NULL');
        $q->execute([$m[1]]);
        $serviceId = $q->fetchColumn() ?: null;
        if (!$serviceId) {
            echo "  note: service slug {$m[1]} not found — guide saved unlinked\n";
        }
    }

    $db->prepare(
        'INSERT INTO guides (title, slug, excerpt, body, topic, service_id, focus_keyword, meta_title, meta_description, is_published, published_at)
         VALUES (?,?,?,?,?,?,?,?,?,1,NOW())
         ON DUPLICATE KEY UPDATE title=VALUES(title), excerpt=VALUES(excerpt), body=VALUES(body), topic=VALUES(topic),
             service_id=VALUES(service_id), focus_keyword=VALUES(focus_keyword), meta_title=VALUES(meta_title),
             meta_description=VALUES(meta_description), is_published=1, deleted_at=NULL'
    )->execute([$title, $slug, $excerpt, $body, $topic, $serviceId, $focus, $metaTitle, $metaDesc]);
    echo "OK  $slug — $title" . ($serviceId ? " (linked to service #$serviceId)" : '') . "\n";
}
\App\Core\PageCache::flush();
echo "Done. Page cache cleared.\n";
