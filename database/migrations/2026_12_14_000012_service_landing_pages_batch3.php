<?php
declare(strict_types=1);

use App\Core\Migration;
use App\Services\ServicePageUpgrade;

/**
 * Landing-page upgrade, batch 3: landing page design, website redesign,
 * custom software, company annual returns, CV writing and the Launch Kit.
 *
 * Same rules as 000010: copy from database/seeds/service_pages.php replaces a
 * field only while it still holds the original seed text, new columns are only
 * filled when empty, and missing FAQs are added. The Launch Kit features list
 * is also corrected (a sole proprietor uses their personal KRA PIN, and BRS no
 * longer has a separate name reservation step).
 *
 * Safe to run twice.
 */
return new class extends Migration {
    /** md5 of the original seed values. */
    private const ORIGINAL = [
        'landing-page-design-kenya' => ['body' => ['a6d5e52c26435751e64867018c78be27']],
        'website-redesign-kenya' => ['body' => ['1f08f79c898fe53ae9c479520377d7bc']],
        'custom-software-kenya' => ['body' => ['8b63b5cab8670427a32eb2aca010ebf0']],
        'company-annual-returns-kenya' => ['body' => ['9a238935b229e365ae347046b8a81ca8']],
        'cv-writing' => ['body' => ['eb3085d9009e3ce377324f2e6321a558']],
        'start-a-business-in-kenya' => [
            'body' => ['2c6c2e8bcef25f61c1970cf4614d1326'],
            'features' => ['5b3d9d53785e61b81d625829230b3cc1'],
        ],
    ];

    public function up(PDO $db): void
    {
        ServicePageUpgrade::apply($db, self::ORIGINAL);
    }

    public function down(PDO $db): void
    {
        // Copy-only migration: nothing structural to undo.
    }
};
