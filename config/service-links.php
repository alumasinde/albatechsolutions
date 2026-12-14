<?php
declare(strict_types=1);

/*
 * Internal links between free tools and paid services, both directions.
 * People who use a tool are halfway to needing the service; the service page
 * gains a useful link and the tool page passes its traffic on.
 *
 * service_tools: service slug => tool slugs shown as "Free tools" on the service page
 * tool_service:  tool slug => the one service offered at the foot of the tool
 */
return [
    'service_tools' => [
        'kra-returns-filing' => ['kra-penalty-calculator', 'paye-calculator'],
        'kra-pin-registration' => ['paye-calculator'],
        'etims-registration' => ['vat-calculator'],
        'company-annual-returns-kenya' => ['kra-penalty-calculator'],
        'website-design-kenya' => ['website-cost-calculator', 'whatsapp-link-generator'],
        'landing-page-design-kenya' => ['website-cost-calculator', 'whatsapp-link-generator'],
        'ecommerce-website-kenya' => ['website-cost-calculator', 'mpesa-charges'],
        'website-redesign-kenya' => ['website-cost-calculator'],
        'pos-system-kenya' => ['vat-calculator', 'mpesa-charges'],
        'booking-system-kenya' => ['whatsapp-link-generator'],
    ],
    'tool_service' => [
        'kra-penalty-calculator' => ['service' => 'kra-returns-filing', 'pitch' => 'Behind on your returns? We file current and backlog KRA returns for you and check what the amnesty can wipe off.'],
        'paye-calculator' => ['service' => 'kra-returns-filing', 'pitch' => 'Send us your P9 on WhatsApp and we file your KRA return for you, usually the same day.'],
        'zero-paye-calculator' => ['service' => 'kra-returns-filing', 'pitch' => 'Whatever happens to the bill, your annual return is still due by 30 June. We file it for you.'],
        'vat-calculator' => ['service' => 'etims-registration', 'pitch' => 'Buyers need valid eTIMS invoices. We onboard you on eTIMS and train you to invoice correctly.'],
        'website-cost-calculator' => ['service' => 'website-design-kenya', 'pitch' => 'Get a fixed quote for a fast, mobile-first website with WhatsApp built in, usually the same day.'],
        'whatsapp-link-generator' => ['service' => 'website-design-kenya', 'pitch' => 'Put that WhatsApp button on a website that customers can find on Google.'],
        'mpesa-charges' => ['service' => 'ecommerce-website-kenya', 'pitch' => 'Selling online? Take M-Pesa STK Push payments straight from your own website.'],
    ],
];
