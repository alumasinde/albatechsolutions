<?php
declare(strict_types=1);

/**
 * Every URL from the previous site's sitemap → its new home (301).
 * Redirects only fire when no live page exists at the old path, so re-publishing
 * a guide with its old slug automatically replaces its redirect.
 */
return [
    // pages
    '/products' => '/business-systems',
    '/products/budget254' => 'https://budget254.co.ke',
    '/products/pesalens' => '/business-systems',
    '/products/rental-property-management' => '/services/rental-management-system-kenya',
    '/solutions' => '/business-systems',
    '/contact-details' => '/contact',
    '/get-help' => '/contact',
    // services (old slug → new slug)
    '/services/website-design' => '/services/website-design-kenya',
    '/services/landing-page-design' => '/services/landing-page-design-kenya',
    '/services/annual-returns-brs-compliance' => '/services/company-annual-returns-kenya',
    '/services/booking-reservation-systems' => '/services/booking-system-kenya',
    '/services/business-registration' => '/services/business-name-registration-kenya',
    '/services/custom-internal-tools' => '/services/custom-software-kenya',
    '/services/ecitizen-application-assistance' => '/services/ecitizen-services',
    '/services/etims-invoice-support' => '/services/etims-registration',
    '/services/pos-inventory-systems' => '/services/pos-system-kenya',
    '/services/property-rental-management-systems' => '/services/rental-management-system-kenya',
    '/services/sme-launchpad' => '/services/start-a-business-in-kenya',
    '/services/google-business-profile-setup' => '/website-design',
    '/services/kra-ecitizen-help' => '/kra-services',
    // guides: temporary homes until you re-publish them with the same slug
    '/guides/brs-annual-returns-kenya' => '/services/company-annual-returns-kenya',
    '/guides/etims-kenya-business-guide' => '/services/etims-registration',
    '/guides/how-to-file-a-kra-nil-return-in-kenya' => '/services/kra-returns-filing',
    '/guides/how-to-register-a-business-in-kenya' => '/services/business-name-registration-kenya',
    '/guides/how-to-apply-for-a-passport-in-kenya' => '/services/ecitizen-services',
    '/guides/how-much-does-a-website-cost-in-kenya' => '/services/website-design-kenya',
    '/guides/domain-and-hosting-explained' => '/website-design',
    '/guides/what-to-prepare-before-building-a-business-website' => '/services/website-design-kenya',
    '/guides/local-online-visibility-checklist' => '/website-design',
];
