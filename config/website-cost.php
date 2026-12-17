<?php
declare(strict_types=1);

/*
 * Website cost calculator pricing, mirrors the published service prices.
 * 'suffix' marks recurring costs so the estimate can split one-off vs
 * ongoing spend. Update prices here when the services page changes.
 */
return [
    'types' => [
        'landing' => ['label' => 'Landing page / one-pager', 'price' => 15000, 'note' => 'Single page that turns ad or social traffic into calls and WhatsApp messages.'],
        'business' => ['label' => 'Business website', 'price' => 35000, 'note' => 'Multi-page site: services, about, portfolio, contact. The standard company site.'],
        'shop' => ['label' => 'Online shop with M-Pesa', 'price' => 65000, 'note' => 'Product catalogue, cart, M-Pesa checkout and order notifications.'],
        'booking' => ['label' => 'Booking / appointment system', 'price' => 80000, 'note' => 'Clients book and pay online: clinics, salons, consultants, rentals.'],
        'redesign' => ['label' => 'Redesign & speed fix', 'price' => 25000, 'note' => 'Keep your content, get a faster modern site that ranks better.'],
    ],
    'addons' => [
        'domain' => ['label' => '.co.ke domain + hosting', 'price' => 6500, 'suffix' => '/ year'],
        'seo' => ['label' => 'Local SEO setup', 'price' => 12000, 'suffix' => 'one-off'],
        'gbp' => ['label' => 'Google Business Profile', 'price' => 4000, 'suffix' => 'one-off'],
        'care' => ['label' => 'Website maintenance: updates, backups, support', 'price' => 3000, 'suffix' => '/ month'],
    ],
];
