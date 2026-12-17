<?php
declare(strict_types=1);

/*
 * Every public tool, in the order the /tools page lists them. One source for
 * the tools index, sitemap, llms.txt and the "related tools" links at the
 * foot of each tool, so a new tool only needs a line here plus its route.
 *
 * group: tax | business
 */
return [
    'kra-penalty-calculator' => [
        'name' => 'KRA Penalty & Amnesty Calculator',
        'blurb' => 'Late filing penalties and 1% monthly interest for PAYE, VAT, income tax, MRI and TOT, and what the 2026 amnesty wipes off.',
        'icon' => '!', 'cta' => 'Check what you owe', 'group' => 'tax', 'new' => true,
    ],
    'vat-calculator' => [
        'name' => 'VAT & Withholding Tax Calculator',
        'blurb' => 'Add or remove 16% VAT, and see withholding VAT and withholding tax on an invoice before you send it.',
        'icon' => '16', 'cta' => 'Work out VAT', 'group' => 'tax', 'new' => true,
    ],
    'website-cost-calculator' => [
        'name' => 'Website Cost Calculator',
        'blurb' => 'What a website actually costs in Kenya. Pick a type and extras for an instant, honest estimate.',
        'icon' => 'KES', 'cta' => 'Get an estimate', 'group' => 'business',
    ],
    'whatsapp-link-generator' => [
        'name' => 'WhatsApp Link Generator',
        'blurb' => 'Click-to-chat wa.me link with a prefilled message, plus a downloadable QR code.',
        'icon' => '✆', 'cta' => 'Generate a link', 'group' => 'business',
    ],
];
