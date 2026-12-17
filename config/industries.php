<?php
declare(strict_types=1);

/*
 * Industry pages, in the order /industries lists them. One source for the
 * industries hub, each /industries/{slug} page, the sitemap and llms.txt.
 *
 * services:          service slugs shown on the page (unpublished ones are skipped)
 * project_industries: case studies whose "industry" field matches one of these words are shown
 */
return [
    'hotels-restaurants' => [
        'name' => 'Hotels & restaurants',
        'icon' => 'utensils',
        'blurb' => 'POS that balances at shift close, bookings in one place, guest Wi-Fi and backups that work.',
        'title' => 'Hotel & Restaurant Systems in Kenya: POS, Bookings, IT',
        'h1' => 'Systems and IT support for hotels and restaurants in Kenya',
        'description' => 'POS with M-Pesa and eTIMS, booking systems, WhatsApp automation, guest Wi-Fi, backups and IT support for hotels, lodges and restaurants in Kenya.',
        'intro' => 'We have supported hotel IT day to day, so we know what a busy shift, a night audit and a POS that will not print look like. We build and look after the systems hotels, lodges and restaurants run on.',
        'problems' => [
            ['Cash and stock do not match', 'Voids, comps and split payments make the end-of-shift numbers hard to trust.'],
            ['Bookings in five places', 'Calls, WhatsApp, walk-ins and booking sites, kept in a diary only reception can read.'],
            ['POS data with no backup', 'Months of sales and stock history sit on one machine behind the counter.'],
            ['eTIMS receipts', 'Corporate guests and suppliers ask for valid electronic tax invoices.'],
        ],
        'services' => ['pos-system-kenya', 'booking-system-kenya', 'whatsapp-business-automation-kenya', 'data-backup-nairobi', 'it-health-check', 'etims-registration'],
        'project_industries' => ['hotel', 'restaurant', 'hospitality', 'lodge', 'cafe'],
        'faqs' => [
            ['Can the POS handle split cash and M-Pesa payments?', 'Yes. A bill can be paid partly in cash, M-Pesa and card, and the shift report shows expected against actual for each.'],
            ['Can you help with guest Wi-Fi and the office network?', 'Yes. An IT health check covers Wi-Fi coverage, guest access and who has the router passwords, and we quote any fixes before doing them.'],
            ['Do you work with hotels outside Nairobi?', 'Yes. Systems and most IT support can be handled remotely, and we agree any site visits with you first.'],
        ],
    ],
    'property-managers' => [
        'name' => 'Property managers',
        'icon' => 'building',
        'blurb' => 'Rent matched to units automatically, repair requests tracked and landlord statements on time.',
        'title' => 'Property Management Software in Kenya for Agents & Landlords',
        'h1' => 'Property management software and IT for agents and landlords in Kenya',
        'description' => 'Rental management with M-Pesa rent matching, receipts and statements, plus repair request tracking, WhatsApp automation and IT support for property managers in Kenya.',
        'intro' => 'Managing units means hundreds of small payments, messages and repair requests every month. We build the systems that keep rent, tenants and maintenance in one place, and look after the IT behind them.',
        'problems' => [
            ['Rent matched by hand', 'M-Pesa payments come in with the wrong reference and someone sorts them out in a spreadsheet.'],
            ['Arrears found too late', 'Nobody sees who is behind until the landlord asks for a statement.'],
            ['Repairs forgotten', 'Tenant requests arrive by call and WhatsApp, and there is no record of what was fixed.'],
            ['Statements take days', 'Month-end landlord reports are put together by hand.'],
        ],
        'services' => ['rental-management-system-kenya', 'helpdesk-system-kenya', 'whatsapp-business-automation-kenya', 'website-design-kenya', 'business-email-setup-kenya', 'data-backup-nairobi'],
        'project_industries' => ['property', 'real estate', 'rental', 'landlord', 'apartment'],
        'faqs' => [
            ['How does M-Pesa rent matching work?', 'Tenants pay to your Paybill using their unit as the account number. The system records the payment against that unit and sends the tenant a receipt.'],
            ['Can tenants report repairs?', 'Yes. With the helpdesk, tenants report repairs by WhatsApp or a web form, each request gets an owner and a status, and tenants are told when it is done.'],
            ['Can I move my current tenant list across?', 'Yes. We can import units, tenants and opening balances from your spreadsheet before you go live.'],
        ],
    ],
    'retail-shops' => [
        'name' => 'Retail shops',
        'icon' => 'store',
        'blurb' => 'A POS that tracks every item, M-Pesa at the till, eTIMS receipts and an online shop when you are ready.',
        'title' => 'Retail Shop POS & Systems in Kenya with M-Pesa and eTIMS',
        'h1' => 'POS, online shops and IT support for retail shops in Kenya',
        'description' => 'Retail POS with M-Pesa, stock control and eTIMS receipts, online shops with M-Pesa checkout, WhatsApp orders and backups for shops and mini-marts in Kenya.',
        'intro' => 'Shops lose money in small ways: stock that walks out, sales that never reach the books and customers who message to order but never hear back. We build the till, the online shop and the backups that stop that.',
        'problems' => [
            ['Stock going missing', 'You cannot tell whether the gap is theft, damage or sales nobody recorded.'],
            ['M-Pesa not matched to sales', 'Till payments and receipts are checked against each other by hand.'],
            ['Orders lost on WhatsApp', 'Customers ask for prices and order on WhatsApp, and some messages are never answered.'],
            ['No online shop', 'Customers want to order from home and there is nowhere to send them.'],
        ],
        'services' => ['pos-system-kenya', 'ecommerce-website-kenya', 'etims-registration', 'whatsapp-business-automation-kenya', 'data-backup-nairobi', 'it-health-check'],
        'project_industries' => ['retail', 'shop', 'store', 'supermarket', 'mini-mart', 'boutique', 'hardware'],
        'faqs' => [
            ['Can I see the POS before I commit?', 'Yes. Book a demo and we walk through a working POS with your own product list, and check which of your current printers and scanners can be reused.'],
            ['Can the online shop and the POS share stock?', 'They can be connected so that sales in the shop and online come off one stock count. We confirm exactly how in the quote, based on what you already use.'],
            ['Do I need eTIMS?', 'Most businesses that sell to other businesses are asked for eTIMS invoices. We help you register and can build eTIMS-ready receipts into the POS.'],
        ],
    ],
];
