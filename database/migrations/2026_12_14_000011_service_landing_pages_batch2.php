<?php
declare(strict_types=1);

use App\Core\Migration;
use App\Services\ServicePageUpgrade;

/**
 * Landing-page upgrade, batch 2: rental management system, business name
 * registration, eCitizen services and ecommerce website.
 *
 * Same rules as 000010: copy from database/seeds/service_pages.php replaces a
 * field only while it still holds the original seed text, new columns are only
 * filled when empty, and missing FAQs are added.
 *
 * Also refreshes the "register a business name" guide, which described the old
 * BRS name-search step and fee, but only if it was never edited in the admin.
 *
 * Safe to run twice.
 */
return new class extends Migration {
    /** md5 of the original seed values (two where an older install stored a different version). */
    private const ORIGINAL = [
        'rental-management-system-kenya' => [
            'body' => ['3284b43243cacffd1f202a75793cb864'],
        ],
        'business-name-registration-kenya' => [
            'body' => ['4e56600b138c9c7c186e732cc4caae49', '419374967add3c3c675ce473770a1161'],
            'meta_title' => ['3828acbc53c7df149837f43b7fde6b8f'],
            'meta_description' => ['111d6a5ccbc296b7c34734b06b9de751'],
            'features' => ['f94e19ccff6585951f53a54174cc0140'],
        ],
        'ecitizen-services' => [
            'body' => ['38d2c3b387378231ecd0613513f3e955'],
        ],
        'ecommerce-website-kenya' => [
            'body' => ['f91adb1c7ba74477367758fde9908c7c'],
            'meta_description' => ['4b147b9d6589ce47c5e85299522308f2'],
        ],
    ];

    private const GUIDE_SLUG = 'how-to-register-a-business-name-in-kenya';
    private const GUIDE_FILE = '/database/seeds/guides/03-register-business-name-ecitizen.md';
    /** Imported guide bodies as shipped before this change (LF and Windows CRLF checkouts). */
    private const GUIDE_ORIGINAL = [
        '5dc8003ca3a66e168d1a382347d6af94',
        'a1b5abddea4f9ed455a5f48f260afb76',
        'c4f8412ffcd40f982e2280fe521ed184',
        '5322f39e240d611d1262b6595d358ecb',
    ];

    public function up(PDO $db): void
    {
        ServicePageUpgrade::apply($db, self::ORIGINAL);

        // Guide body, same parsing as bin/import-guides.php
        $md = (string) @file_get_contents(BASE_PATH . self::GUIDE_FILE);
        if (preg_match('/-{20,}\s*\nBODY \(paste into Body field\):\s*\n-{20,}\s*\n(.*)\z/ms', $md, $m)) {
            $body = trim($m[1]);
            $q = $db->prepare('SELECT id, body FROM guides WHERE slug = ? AND deleted_at IS NULL');
            $q->execute([self::GUIDE_SLUG]);
            $guide = $q->fetch(PDO::FETCH_ASSOC);
            if ($guide && in_array(md5((string) $guide['body']), self::GUIDE_ORIGINAL, true)) {
                $db->prepare('UPDATE guides SET body = ? WHERE id = ?')->execute([$body, $guide['id']]);
            }
        }
    }

    public function down(PDO $db): void
    {
        // Copy-only migration: nothing structural to undo.
    }
};
