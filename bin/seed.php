<?php
declare(strict_types=1);

/**
 * Safe to rerun: inserts only what is missing. It never overwrites services,
 * FAQs or settings you have edited in the admin.
 *   php bin/seed.php
 */

use App\Core\Database;
use App\Repositories\SettingRepository;
use App\Services\SettingsService;

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}
require dirname(__DIR__) . '/src/bootstrap.php';
$db = Database::connection();

// ---- Roles & permissions (DB-driven RBAC) ----
$roles = [
    'admin' => 'Administrator (everything)',
    'editor' => 'Editor (content + inbox)',
    'agent' => 'Support agent (inbox only)',
];
$permissions = [
    'inbox.view' => 'View inbox',
    'inbox.reply' => 'Reply to conversations',
    'inbox.delete' => 'Delete conversations',
    'content.manage' => 'Manage services, work and FAQs',
    'mailboxes.manage' => 'Manage connected mailboxes',
    'settings.manage' => 'Manage site settings and WhatsApp',
    'users.manage' => 'Manage users',
];
$grants = [
    'editor' => ['inbox.view', 'inbox.reply', 'content.manage'],
    'agent' => ['inbox.view', 'inbox.reply'],
];
$st = $db->prepare('INSERT IGNORE INTO roles (name, label) VALUES (?, ?)');
foreach ($roles as $n => $l) {
    $st->execute([$n, $l]);
}
$st = $db->prepare('INSERT IGNORE INTO permissions (perm_key, label) VALUES (?, ?)');
foreach ($permissions as $k => $l) {
    $st->execute([$k, $l]);
}
$st = $db->prepare('INSERT IGNORE INTO role_permissions (role_id, permission_id) SELECT r.id, p.id FROM roles r, permissions p WHERE r.name = ? AND p.perm_key = ?');
foreach ($grants as $role => $perms) {
    foreach ($perms as $p) {
        $st->execute([$role, $p]);
    }
}
echo "Roles & permissions: ok\n";

// ---- Settings defaults ----
$settings = new SettingRepository();
foreach (SettingsService::DEFAULTS as $k => $v) {
    if (!in_array($k, SettingsService::SECRET_KEYS, true) && !isset(SettingsService::ENV_FALLBACK[$k])) {
        $settings->setIfMissing($k, $v);
    }
}
// The first release shipped a 77-character homepage title; replace it only if it was never edited.
if ((array_column($settings->all(), 'setting_value', 'setting_key')['default_meta_title'] ?? null) === 'Website Design, Business Systems & KRA Services in Kenya | AlbaTech Solutions') {
    $settings->set('default_meta_title', SettingsService::DEFAULTS['default_meta_title']);
}
echo "Settings: ok\n";

// ---- Services ----
$services = require BASE_PATH . '/database/seeds/services.php';
$columns = ['category', 'name', 'slug', 'tagline', 'summary', 'body', 'features', 'audience', 'price_from', 'price_compare', 'price_suffix', 'price_label', 'timeline', 'badge', 'cta_label', 'wa_message', 'icon', 'meta_title', 'meta_description', 'focus_keyword', 'sort_order', 'is_featured'];
$sql = 'INSERT IGNORE INTO services (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
$st = $db->prepare($sql);
$added = 0;
foreach ($services as $s) {
    $st->execute(array_map(static fn($c) => $s[$c] ?? null, $columns) + []);
    $added += $st->rowCount();
}
echo "Services: $added added (" . (count($services) - $added) . " already existed)\n";

// Replace old emoji icons with line-icon keys (never touches an icon you picked in the admin)
$iconKeys = ['monitor', 'zap', 'cart', 'refresh', 'calendar', 'building', 'receipt', 'code', 'file-text', 'id-card', 'file-check', 'briefcase', 'folder-check', 'landmark', 'user-file', 'rocket', 'globe', 'map-pin', 'search', 'shield', 'sparkles'];
$fixIcon = $db->prepare('UPDATE services SET icon = ? WHERE slug = ? AND (icon IS NULL OR icon NOT IN (' . implode(',', array_fill(0, count($iconKeys), '?')) . '))');
$fixed = 0;
foreach ($services as $s) {
    if (!empty($s['icon'])) {
        $fixIcon->execute([$s['icon'], $s['slug'], ...$iconKeys]);
        $fixed += $fixIcon->rowCount();
    }
}
if ($fixed) {
    echo "Icons: $fixed updated to line icons\n";
}

// ---- FAQs (only for services that have none yet) ----
$faqs = require BASE_PATH . '/database/seeds/faqs.php';
$addedF = 0;
foreach ($faqs as $slug => $items) {
    $serviceId = null;
    if ($slug !== '') {
        $q = $db->prepare('SELECT id FROM services WHERE slug = ?');
        $q->execute([$slug]);
        $serviceId = $q->fetchColumn() ?: null;
        if (!$serviceId) {
            continue;
        }
    }
    $count = $db->prepare('SELECT COUNT(*) FROM faqs WHERE service_id <=> ?');
    $count->execute([$serviceId]);
    if ((int) $count->fetchColumn() > 0) {
        continue;
    }
    $ins = $db->prepare('INSERT INTO faqs (service_id, question, answer, sort_order) VALUES (?, ?, ?, ?)');
    foreach ($items as $i => [$question, $answer]) {
        $ins->execute([$serviceId, $question, $answer, ($i + 1) * 10]);
        $addedF++;
    }
}
echo "FAQs: $addedF added\n";

// ---- Portfolio ----
$bookingId = $db->query("SELECT id FROM services WHERE slug = 'booking-system-kenya'")->fetchColumn() ?: null;
$db->prepare('INSERT IGNORE INTO projects (title, slug, client_name, industry, location, summary, body, highlights, live_url, service_id, meta_title, meta_description, is_featured, sort_order)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 10)')->execute([
    'Big Kahuna Car Hire',
    'big-kahuna-car-hire',
    'Big Kahuna Car Hire',
    'Car hire',
    'Nairobi',
    'A car rental website where customers browse the fleet, book their dates and pay online with M-Pesa or card, while the team runs daily operations from an admin panel.',
    '<p>Big Kahuna Car Hire needed more than a brochure site. Customers wanted to see available cars, pick dates and pay without back-and-forth phone calls, and the team needed one place to manage bookings, vehicles and payments.</p><h2>What we built</h2><ul><li>A fast, mobile-first website with a browsable fleet</li><li>Online booking with live availability and pick-up locations</li><li>M-Pesa STK Push and card payments</li><li>An operations admin for bookings, vehicles, payments and customers</li></ul><h2>The result</h2><p>Bookings and payments now happen in one flow, and the team sees the day\'s pick-ups and returns at a glance.</p>',
    "Online booking with live availability\nM-Pesa STK Push and card payments\nAdmin panel for daily operations",
    'https://bigkahunacarhire.co.ke',
    $bookingId,
    'Big Kahuna Car Hire: Booking Website Case Study',
    'How AlbaTech built a car hire booking website for Big Kahuna in Nairobi with live availability, M-Pesa and card payments, and an operations admin.',
]);
echo "Portfolio: ok\n";

// ---- Mailbox from MAIL_* in .env (same names as the previous site), only if none exist ----
$env = static fn(string $k, ?string $d = null) => App\Core\Env::get($k, $d);
$hasMailbox = (int) $db->query('SELECT COUNT(*) FROM mailboxes WHERE deleted_at IS NULL')->fetchColumn();
if (!$hasMailbox && $env('MAIL_HOST') && $env('MAIL_USER') && $env('MAIL_PASS')) {
    $smtpEnc = strtolower((string) $env('MAIL_ENCRYPTION', 'tls'));
    $smtpEnc = in_array($smtpEnc, ['ssl', 'tls', 'none'], true) ? $smtpEnc : 'tls';
    (new App\Repositories\MailboxRepository())->insert([
        'label' => 'Website email',
        'email' => strtolower((string) ($env('MAIL_FROM_ADDRESS') ?: $env('MAIL_USER'))),
        'imap_host' => $env('MAIL_IMAP_HOST', $env('MAIL_HOST')),
        'imap_port' => (int) $env('MAIL_IMAP_PORT', '993'),
        'imap_encryption' => 'ssl',
        'imap_folder' => 'INBOX',
        'smtp_host' => $env('MAIL_HOST'),
        'smtp_port' => (int) $env('MAIL_PORT', $smtpEnc === 'ssl' ? '465' : '587'),
        'smtp_encryption' => $smtpEnc,
        'username' => $env('MAIL_USER'),
        'password_enc' => App\Core\Crypto::encrypt((string) $env('MAIL_PASS')),
        'is_active' => 1,
        'is_default_sender' => 1,
    ]);
    echo "Mailbox: created from MAIL_* (.env). Test it in Admin → Mailboxes. You can now remove MAIL_PASS from .env.\n";
}

// ---- Redirects from the previous site (only adds missing ones) ----
$redirects = new App\Repositories\RedirectRepository();
$addedR = 0;
foreach (require BASE_PATH . '/database/seeds/redirects.php' as $from => $to) {
    $addedR += $redirects->insertIgnore($from, $to, 'Old site URL');
}
echo "Redirects: $addedR added\n";

// ---- Saved replies (only when there are none, so your edits and deletions stay) ----
$savedRepo = new App\Repositories\SavedReplyRepository();
if ($savedRepo->count() === 0) {
    foreach (require BASE_PATH . '/database/seeds/saved_replies.php' as $i => $r) {
        $savedRepo->insert(['title' => $r[0], 'body' => $r[1], 'sort_order' => ($i + 1) * 10]);
    }
    echo "Saved replies: added starters (edit them in Admin → Saved replies)\n";
}

$admins = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
echo $admins ? "Done.\n" : "Done. Now create your login:  php bin/create-admin.php \"Albert Masinde\" you@example.com\n";
