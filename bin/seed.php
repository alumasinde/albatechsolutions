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
// 2026-12 redesign: move the site-wide title and tagline to the IT-support-first wording,
// but only where they still hold an earlier default (an admin edit is kept).
foreach ([
    'tagline' => ['Websites, business systems & KRA services for Kenyan businesses'],
    'default_meta_title' => ['AlbaTech Solutions: Digital Services Company in Nairobi', 'Web Design, Business Systems & KRA Services | AlbaTech'],
    'default_meta_description' => ['Website design that brings enquiries, booking, rental and POS systems with M-Pesa, and fixed-fee KRA, eTIMS and business registration help. Nairobi-based.'],
] as $k => $old) {
    $db->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ? AND setting_value IN (' . implode(',', array_fill(0, count($old), '?')) . ')')
        ->execute([SettingsService::DEFAULTS[$k], $k, ...$old]);
}
echo "Settings: ok\n";

// ---- Services ----
$services = require BASE_PATH . '/database/seeds/services.php';
// Full landing-page copy (H1, steps, requirements, long body) for the priority pages
$pages = require BASE_PATH . '/database/seeds/service_pages.php';
foreach ($services as &$s) {
    $s = array_merge($s, $pages[$s['slug']] ?? []);
}
unset($s);
$columns = ['category', 'name', 'h1', 'slug', 'tagline', 'summary', 'body', 'features', 'steps', 'requirements', 'audience', 'price_from', 'price_compare', 'price_suffix', 'price_label', 'timeline', 'badge', 'cta_label', 'wa_message', 'icon', 'meta_title', 'meta_description', 'focus_keyword', 'sort_order', 'is_featured'];
$sql = 'INSERT IGNORE INTO services (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
$st = $db->prepare($sql);
$added = 0;
foreach ($services as $s) {
    $st->execute(array_map(static fn($c) => $s[$c] ?? null, $columns) + []);
    $added += $st->rowCount();
}
echo "Services: $added added (" . (count($services) - $added) . " already existed)\n";

// Replace old emoji icons with line-icon keys (never touches an icon you picked in the admin)
$iconKeys = \App\Core\ServiceIcon::KEYS;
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

// 2026-12 redesign: rename seeded services and retire the care plan add-on (folded into
// Website Maintenance). Only rows still holding the original seed text are touched.
$db->prepare("UPDATE services SET name = 'Website Rescue & Redesign', tagline = 'Slow, broken or outdated?' WHERE slug = 'website-redesign-kenya' AND name = 'Website Redesign & Speed Fix'")->execute();
$db->prepare("UPDATE services SET h1 = 'Website Redesign in Kenya: Rescue a Slow, Broken or Outdated Site' WHERE slug = 'website-redesign-kenya' AND h1 = 'Website Redesign in Kenya: Faster, Found on Google, Bringing Enquiries'")->execute();
// Drop links to the removed eCitizen page and M-Pesa calculator from seeded page copy
// (exact sentences only, so hand edits are left alone).
$db->prepare("UPDATE services SET body = REPLACE(body, ?, ?) WHERE slug = ?")->execute([
    ', or check what your customers pay to send money with the <a href="/tools/mpesa-charges">M-Pesa charges calculator</a>.', '.', 'ecommerce-website-kenya',
]);
$db->prepare("UPDATE services SET body = REPLACE(body, ?, '') WHERE slug = ?")->execute([
    ' Many roles also ask for a certificate of good conduct, which our <a href="/services/ecitizen-services">eCitizen services</a> team can apply for.', 'cv-writing',
]);
// eCitizen help is no longer offered (Albert, 2026-12-17); its URL redirects to /kra-services.
$db->prepare("UPDATE services SET deleted_at = NOW() WHERE slug = 'ecitizen-services' AND deleted_at IS NULL")->execute();
$db->prepare("UPDATE services SET deleted_at = NOW() WHERE slug = 'addon-care-plan' AND deleted_at IS NULL AND summary = 'Hosting, backups, updates and small changes every month.'")->execute();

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
$bkProblem = 'Big Kahuna Car Hire needed more than a brochure site. Customers wanted to see available cars, pick dates and pay without back-and-forth phone calls, and the team needed one place to manage bookings, vehicles and payments.';
$bkSolution = "A fast, mobile-first website with a browsable fleet\nOnline booking with live availability and pick-up locations\nM-Pesa STK Push and card payments\nAn operations admin for bookings, vehicles, payments and customers";
$bkResults = "Bookings and payments now happen in one flow\nThe team sees the day's pick-ups and returns at a glance";
$db->prepare('INSERT IGNORE INTO projects (title, slug, client_name, industry, location, summary, problem, solution, results, body, highlights, live_url, service_id, meta_title, meta_description, is_featured, sort_order)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 10)')->execute([
    'Big Kahuna Car Hire',
    'big-kahuna-car-hire',
    'Big Kahuna Car Hire',
    'Car hire',
    'Nairobi',
    'A car rental website where customers browse the fleet, book their dates and pay online with M-Pesa or card, while the team runs daily operations from an admin panel.',
    $bkProblem,
    $bkSolution,
    $bkResults,
    null,
    "Online booking with live availability\nM-Pesa STK Push and card payments\nAdmin panel for daily operations",
    'https://bigkahunacarhire.co.ke',
    $bookingId,
    'Big Kahuna Car Hire: Booking Website Case Study',
    'How AlbaTech built a car hire booking website for Big Kahuna in Nairobi with live availability, M-Pesa and card payments, and an operations admin.',
]);
// An older install has this case study as one HTML body. Move it into the
// problem / solution / results fields, but only while nobody has edited it.
$db->prepare('UPDATE projects SET problem = ?, solution = ?, results = ?, body = NULL
    WHERE slug = ? AND problem IS NULL AND solution IS NULL AND results IS NULL AND body = ?')->execute([
    $bkProblem, $bkSolution, $bkResults, 'big-kahuna-car-hire',
    '<p>Big Kahuna Car Hire needed more than a brochure site. Customers wanted to see available cars, pick dates and pay without back-and-forth phone calls, and the team needed one place to manage bookings, vehicles and payments.</p><h2>What we built</h2><ul><li>A fast, mobile-first website with a browsable fleet</li><li>Online booking with live availability and pick-up locations</li><li>M-Pesa STK Push and card payments</li><li>An operations admin for bookings, vehicles, payments and customers</li></ul><h2>The result</h2><p>Bookings and payments now happen in one flow, and the team sees the day\'s pick-ups and returns at a glance.</p>',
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
    echo "Mailbox: created from MAIL_* (.env), test it in Admin → Mailboxes. You can now remove MAIL_PASS from .env.\n";
}

// ---- Redirects from the previous site (only adds missing ones) ----
$redirects = new App\Repositories\RedirectRepository();
$addedR = 0;
foreach (require BASE_PATH . '/database/seeds/redirects.php' as $from => $to) {
    $addedR += $redirects->insertIgnore($from, $to, 'Old site URL');
}
// Seeded redirects whose target changed in the 2026-12 redesign; updated only if never edited in the admin.
$retargeted = 0;
foreach ([
    '/services/business-email-setup' => ['/website-design', '/services/business-email-setup-kenya'],
    '/services/it-support' => ['/services', '/it-support'],
    '/services/computer-repair' => ['/services', '/it-support'],
    '/services/networking' => ['/services', '/it-support'],
    '/services/wifi-networking' => ['/services', '/it-support'],
    '/services/ecitizen-application-assistance' => ['/services/ecitizen-services', '/kra-services'],
    '/services/ntsa-services' => ['/services/ecitizen-services', '/kra-services'],
    '/services/ntsa-smart-dl-assistance' => ['/services/ecitizen-services', '/kra-services'],
    '/services/sha-registration' => ['/services/ecitizen-services', '/kra-services'],
    '/services/sha-registration-help-in-kenya' => ['/services/ecitizen-services', '/kra-services'],
    '/blog/how-to-apply-for-a-kenyan-passport-in-2026' => ['/guides/how-to-apply-for-a-passport-in-kenya', '/guides'],
    '/guides/how-to-apply-for-a-passport-in-kenya' => ['/services/ecitizen-services', '/guides'],
] as $from => [$oldTo, $newTo]) {
    $retargeted += $redirects->retarget($from, $oldTo, $newTo);
}
// Any redirect (seeded or added in the admin) that ends on a page removed in the
// 2026-12 redesign now goes straight to that page's new home, with no second hop.
foreach (require BASE_PATH . '/database/seeds/redirects.php' as $from => $to) {
    if (in_array($from, ['/services/ecitizen-services', '/tools/paye-calculator', '/tools/mpesa-charges', '/tools/zero-paye-calculator', '/tools/fuliza-calculator', '/tools/ev-vs-petrol-calculator', '/tools/kuccps-cluster-points-calculator'], true)) {
        $q = $db->prepare('UPDATE redirects SET to_path = ? WHERE to_path = ? AND from_path <> ?');
        $q->execute([$to, $from, $from]);
        $retargeted += $q->rowCount();
    }
}
echo "Redirects: $addedR added, $retargeted retargeted\n";

// ---- Saved replies (only when there are none, so your edits and deletions stay) ----
$savedRepo = new App\Repositories\SavedReplyRepository();
if ($savedRepo->count() === 0) {
    foreach (require BASE_PATH . '/database/seeds/saved_replies.php' as $i => $r) {
        $savedRepo->insert(['title' => $r[0], 'body' => $r[1], 'sort_order' => ($i + 1) * 10]);
    }
    echo "Saved replies: added starters (edit them in Admin → Saved replies)\n";
}

// Seeded content shows on cached public pages, so clear them.
\App\Core\PageCache::flush();

$admins = (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
echo $admins ? "Done.\n" : "Done. Now create your login:  php bin/create-admin.php \"Albert Masinde\" you@example.com\n";
