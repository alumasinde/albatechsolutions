<?php
declare(strict_types=1);

use App\Core\Migration;
use App\Services\ServicePageUpgrade;

/**
 * Landing-page upgrade for the priority service pages.
 *
 * 1. Adds services.h1, services.steps and services.requirements (editable in
 *    Admin → Services).
 * 2. Applies the content in database/seeds/service_pages.php. A field is only
 *    replaced while it still holds the original seed text (checked by hash), so
 *    anything edited in the admin is left alone. New columns are only filled
 *    when empty.
 * 3. Adds the new FAQs for those pages (skips questions that already exist).
 * 4. Moves the homepage default title off the exact service phrases, so the
 *    homepage stops competing with the service pages for the same searches.
 *
 * Safe to run twice.
 */
return new class extends Migration {
    /** md5 of the original seed values. Only rows still matching get the new copy. */
    private const ORIGINAL = [
        'kra-returns-filing' => ['body' => ['1b819f46151a2fc7f8b76558d03b0610'], 'meta_title' => ['cc4aaaac829db4ba82e1329280b4aaac'], 'meta_description' => ['2091479b65b314410a55e2b7b5e0ff38']],
        'kra-pin-registration' => ['body' => ['9f8e0b6baa0b2a89a8e7619fffa19c47'], 'meta_title' => ['21aba0a5f25f89a1a404943b76a4671a'], 'meta_description' => ['a8b2f9da31251bd109f6b5889876974f']],
        'etims-registration' => ['body' => ['a7a71e654145aacd11fbea169f398965'], 'meta_title' => ['1714c82619bcec3f106b94c53d9faddc'], 'meta_description' => ['76b3ffbf5add8da58114f4962ef5fb52']],
        'pos-system-kenya' => ['body' => ['76a460714285c9050b8179b31298a801'], 'meta_title' => ['7a7be95c4e81af0502c75bce4d51d92b'], 'meta_description' => ['00846a55d54981fe8d0413be261c0623']],
        'website-design-kenya' => ['body' => ['052679497e1daaf62f8303b2af1a88e2'], 'meta_title' => ['88fcb33bf86e817890e2e9641f64e228'], 'meta_description' => ['1829d4d9fb67b307aec7d6f32a0a8bb3']],
        'booking-system-kenya' => ['body' => ['2fe0854072e641ea25113501fcb023a3'], 'meta_title' => ['17fed985e481db659743af44467ea7f5'], 'meta_description' => ['7b65269a75b29c6045d26f38583cffb7']],
    ];

    private const OLD_ETIMS_FAQ = 'Most businesses are onboarded and issuing invoices within one to three days, depending on KRA approval.';
    private const OLD_HOME_TITLE = 'Web Design, Business Systems & KRA Services | AlbaTech';
    private const NEW_HOME_TITLE = 'AlbaTech Solutions: Digital Services Company in Nairobi';

    public function up(PDO $db): void
    {
        $this->addColumn($db, 'services', 'h1', 'VARCHAR(150) NULL AFTER name');
        $this->addColumn($db, 'services', 'steps', 'TEXT NULL AFTER features');
        $this->addColumn($db, 'services', 'requirements', 'TEXT NULL AFTER steps');

        ServicePageUpgrade::apply($db, self::ORIGINAL);

        $faqs = require dirname(__DIR__) . '/seeds/faqs.php';

        // eTIMS no longer needs KRA approval (self-onboarding)
        $new = null;
        foreach ($faqs['etims-registration'] ?? [] as [$q, $a]) {
            if ($q === 'How long does eTIMS setup take?') {
                $new = $a;
            }
        }
        if ($new) {
            $db->prepare('UPDATE faqs SET answer = ? WHERE answer = ?')->execute([$new, self::OLD_ETIMS_FAQ]);
        }

        // Homepage title: brand + location, not the service phrases
        $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'default_meta_title' AND setting_value = ?")
            ->execute([self::NEW_HOME_TITLE, self::OLD_HOME_TITLE]);
    }

    public function down(PDO $db): void
    {
        $this->dropColumn($db, 'services', 'requirements');
        $this->dropColumn($db, 'services', 'steps');
        $this->dropColumn($db, 'services', 'h1');
        $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'default_meta_title' AND setting_value = ?")
            ->execute([self::OLD_HOME_TITLE, self::NEW_HOME_TITLE]);
        // Page copy and added FAQs stay: rolling back copy would only make the pages thinner.
    }
};
