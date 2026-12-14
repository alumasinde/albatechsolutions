<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Applies landing-page copy from database/seeds/service_pages.php to an
 * existing database, without overwriting anything edited in the admin.
 *
 * For each slug in $original:
 *  - body / meta_title / meta_description are replaced only while the stored
 *    value still hashes to one of the original seed versions listed;
 *  - h1 / steps / requirements are filled only when empty;
 *  - FAQs from database/seeds/faqs.php are added when the question is missing.
 *
 * Used by migrations; safe to run more than once.
 */
final class ServicePageUpgrade
{
    /**
     * @param array<string,array<string,list<string>>> $original slug => field => md5 hashes of the seed versions
     */
    public static function apply(PDO $db, array $original): void
    {
        $pages = require BASE_PATH . '/database/seeds/service_pages.php';
        $faqs = require BASE_PATH . '/database/seeds/faqs.php';

        $find = $db->prepare('SELECT id, body, meta_title, meta_description, h1, steps, requirements FROM services WHERE slug = ? AND deleted_at IS NULL');
        foreach ($original as $slug => $hashes) {
            $page = $pages[$slug] ?? null;
            $find->execute([$slug]);
            $row = $find->fetch(PDO::FETCH_ASSOC);
            if (!$page || !$row) {
                continue; // fresh install: bin/seed.php inserts the new copy directly
            }

            $set = [];
            foreach ($hashes as $field => $allowed) {
                if (isset($page[$field]) && in_array(md5((string) $row[$field]), $allowed, true)) {
                    $set[$field] = $page[$field];
                }
            }
            foreach (['h1', 'steps', 'requirements'] as $field) {
                if (isset($page[$field]) && trim((string) $row[$field]) === '') {
                    $set[$field] = $page[$field];
                }
            }
            if ($set) {
                $cols = implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($set)));
                $db->prepare("UPDATE services SET $cols WHERE id = ?")->execute([...array_values($set), $row['id']]);
            }

            $have = $db->prepare('SELECT question FROM faqs WHERE service_id = ? AND deleted_at IS NULL');
            $have->execute([$row['id']]);
            $existing = array_map('mb_strtolower', $have->fetchAll(PDO::FETCH_COLUMN));
            $max = $db->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM faqs WHERE service_id = ?');
            $max->execute([$row['id']]);
            $sort = (int) $max->fetchColumn();
            $ins = $db->prepare('INSERT INTO faqs (service_id, question, answer, sort_order) VALUES (?, ?, ?, ?)');
            foreach ($faqs[$slug] ?? [] as [$q, $a]) {
                if (!in_array(mb_strtolower($q), $existing, true)) {
                    $sort += 10;
                    $ins->execute([$row['id'], $q, $a, $sort]);
                }
            }
        }
    }
}
