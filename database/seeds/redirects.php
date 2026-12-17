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
    '/services/ecitizen-application-assistance' => '/kra-services',
    '/services/etims-invoice-support' => '/services/etims-registration',
    '/services/pos-inventory-systems' => '/services/pos-system-kenya',
    '/services/property-rental-management-systems' => '/services/rental-management-system-kenya',
    '/services/sme-launchpad' => '/services/start-a-business-in-kenya',
    '/services/google-business-profile-setup' => '/website-design',
    '/services/kra-ecitizen-help' => '/kra-services',
    // even older site (kept by the previous site's routes, still in Google)
    '/services/website-design-development' => '/services/website-design-kenya',
    '/services/ntsa-services' => '/kra-services',
    '/services/ntsa-smart-dl-assistance' => '/kra-services',
    '/services/sha-registration' => '/kra-services',
    '/services/sha-registration-help-in-kenya' => '/kra-services',
    '/services/tax-compliance' => '/services/kra-returns-filing',
    '/services/kra-nil-return' => '/services/kra-returns-filing',
    '/services/cr12-application' => '/services/company-annual-returns-kenya',
    '/services/cr12-applications' => '/services/company-annual-returns-kenya',
    '/services/nssf-services' => '/kra-services',
    '/services/domain-registration' => '/website-design',
    '/services/web-hosting' => '/website-design',
    '/services/business-email-setup' => '/services/business-email-setup-kenya',
    '/services/digital-marketing' => '/website-design',
    '/services/software-development' => '/services/custom-software-kenya',
    '/services/it-support' => '/it-support',
    '/services/computer-repair' => '/it-support',
    '/services/networking' => '/it-support',
    '/services/cctv-installation' => '/services',
    '/services/wifi-networking' => '/it-support',
    '/services/graphic-design' => '/services',
    '/faqs' => '/contact',
    '/blog' => '/guides',
    '/blog/how-to-apply-for-a-kenyan-passport-in-2026' => '/guides',
    '/blog/*' => '/guides',

    // guides: temporary homes until you re-publish them with the same slug
    '/guides/brs-annual-returns-kenya' => '/services/company-annual-returns-kenya',
    '/guides/etims-kenya-business-guide' => '/services/etims-registration',
    '/guides/how-to-file-a-kra-nil-return-in-kenya' => '/services/kra-returns-filing',
    '/guides/how-to-register-a-business-in-kenya' => '/services/business-name-registration-kenya',
    '/guides/how-to-apply-for-a-passport-in-kenya' => '/guides',
    '/guides/how-much-does-a-website-cost-in-kenya' => '/services/website-design-kenya',
    '/guides/domain-and-hosting-explained' => '/website-design',
    '/guides/what-to-prepare-before-building-a-business-website' => '/services/website-design-kenya',
    '/guides/local-online-visibility-checklist' => '/website-design',
    // 2026-12 redesign: eCitizen help dropped; personal-finance calculators moved to Budget254
    '/services/ecitizen-services' => '/kra-services',
    '/tools/paye-calculator' => 'https://budget254.co.ke/tools/paye-calculator-kenya',
    '/tools/mpesa-charges' => 'https://budget254.co.ke/tools/mpesa-charges-calculator',
    '/tools/zero-paye-calculator' => 'https://budget254.co.ke/tools',
    '/tools/fuliza-calculator' => 'https://budget254.co.ke/tools',
    '/tools/ev-vs-petrol-calculator' => 'https://budget254.co.ke/tools',
    '/tools/kuccps-cluster-points-calculator' => 'https://budget254.co.ke/tools',
];
