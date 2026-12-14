<?php
declare(strict_types=1);

/*
 * Every public tool, in the order the /tools page lists them. One source for
 * the tools index, sitemap, llms.txt and the "related tools" links at the
 * foot of each tool, so a new tool only needs a line here plus its route.
 *
 * group: money | tax | business | education
 */
return [
    'paye-calculator' => [
        'name' => 'PAYE Calculator',
        'blurb' => 'Gross salary to net pay (or the reverse), with NSSF, SHIF, Housing Levy and 2026 PAYE bands.',
        'icon' => '%', 'cta' => 'Open the calculator', 'group' => 'tax',
    ],
    'zero-paye-calculator' => [
        'name' => 'Zero-PAYE Bill Calculator',
        'blurb' => 'How much more you would take home if the proposal to exempt pay up to KES 32,333 from PAYE becomes law.',
        'icon' => '0%', 'cta' => 'See your savings', 'group' => 'tax', 'new' => true,
    ],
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
    'mpesa-charges' => [
        'name' => 'M-Pesa Charges',
        'blurb' => 'Exact send, agent withdrawal and ATM fees for any amount, current Safaricom tariffs.',
        'icon' => '⇄', 'cta' => 'Check a fee', 'group' => 'money',
    ],
    'fuliza-calculator' => [
        'name' => 'Fuliza Cost Calculator',
        'blurb' => 'What a Fuliza overdraft really costs: access fee, daily charges and excise, and the yearly rate it works out to.',
        'icon' => 'F', 'cta' => 'Price an overdraft', 'group' => 'money', 'new' => true,
    ],
    'ev-vs-petrol-calculator' => [
        'name' => 'Electric vs Petrol Cost Calculator',
        'blurb' => 'Running cost of an electric boda boda or car against petrol, with current EPRA pump prices and Kenya Power e-mobility rates.',
        'icon' => '⚡', 'cta' => 'Compare running costs', 'group' => 'money', 'new' => true,
    ],
    'kuccps-cluster-points-calculator' => [
        'name' => 'KUCCPS Cluster Points Calculator',
        'blurb' => 'Turn KCSE grades into weighted cluster points for any degree cluster, the same formula KUCCPS uses.',
        'icon' => 'A', 'cta' => 'Calculate cluster points', 'group' => 'education', 'new' => true,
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
