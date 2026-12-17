<?php
declare(strict_types=1);

/**
 * Starter catalogue. Each service page targets ONE search phrase (focus_keyword).
 * Prices are starting points, edit them in Admin → Services.
 */
return [
    // ---------------- IT support ----------------
    [
        'category' => 'it', 'sort_order' => 10, 'icon' => 'wrench', 'badge' => 'Most chosen', 'is_featured' => 1,
        'name' => 'Website Maintenance', 'slug' => 'website-maintenance-kenya', 'tagline' => 'Monthly care',
        'h1' => 'Website Maintenance in Kenya: Updates, Backups and Small Changes Every Month',
        'focus_keyword' => 'website maintenance Kenya',
        'summary' => 'We keep your website online, backed up, updated and secure, and make the small changes you ask for each month.',
        'price_from' => 3000, 'price_suffix' => '/ month', 'timeline' => 'Starts this week', 'cta_label' => 'Ask about maintenance',
        'wa_message' => "Hi AlbaTech, I'd like monthly maintenance for my website: ",
        'meta_title' => 'Website Maintenance in Kenya: From KES 3,000 a Month',
        'meta_description' => 'Website maintenance in Kenya: backups, updates, security fixes, hosting checks and small content changes every month. From KES 3,000 a month, any platform.',
        'features' => "Regular backups you can restore from\nSoftware, theme and plugin updates\nSSL and domain renewal reminders\nSmall text, price and photo changes\nA quick check when something looks broken\nOne WhatsApp number to report problems",
        'audience' => 'Businesses whose website was built once and then left alone',
        'steps' => "Send your link: Share your website address and what it runs on.\nFirst check: We look at backups, updates, security and speed, and fix anything urgent.\nMonthly care: Backups, updates and your small changes happen every month.\nOne number for problems: WhatsApp us when something looks wrong and we look into it.",
        'requirements' => "Your website address\nHosting and domain login details (or we help you find them)\nWho at your business sends change requests",
        'body' => <<<'HTML'
<p><strong>Website maintenance in Kenya</strong> is the work nobody sees until it is missing: backups, updates, renewals and the small changes a business needs every month. Most websites are built once and then left alone until something breaks, a domain expires or Google starts showing a "Not secure" warning.</p>
<h2>What we look after</h2>
<ul>
<li>Backups of your files and database, kept somewhere other than your hosting</li>
<li>Updates to WordPress, themes and plugins, or to your custom code</li>
<li>SSL certificates and domain renewals, so your site does not go offline by surprise</li>
<li>Contact forms and WhatsApp buttons, checked so enquiries keep reaching you</li>
<li>Small changes: new prices, photos, staff, opening hours or a short new section</li>
</ul>
<h2>Any website, not only ours</h2>
<p>We maintain sites we built and sites built by someone else, including WordPress, plain HTML and PHP sites. On the first check we tell you plainly what state the site is in and what we would fix first.</p>
<h2>When the site needs more than maintenance</h2>
<p>If the site is very slow, broken on phones or not bringing enquiries, monthly care will not fix that on its own. See <a href="/services/website-redesign-kenya">website rescue and redesign</a> for that kind of work.</p>
<h2>Price</h2>
<p>Maintenance starts at KES 3,000 a month for a small business website. Larger sites, online shops and systems are quoted after the first check.</p>
HTML,
    ],
    [
        'category' => 'it', 'sort_order' => 20, 'icon' => 'mail', 'badge' => null, 'is_featured' => 0,
        'name' => 'Business Email Setup', 'slug' => 'business-email-setup-kenya', 'tagline' => 'you@yourbusiness.co.ke',
        'h1' => 'Business Email Setup in Kenya: Professional Email on Your Own Domain',
        'focus_keyword' => 'business email setup Kenya',
        'summary' => 'Email on your own domain, set up on every phone and computer, with old mail moved across and spam kept out.',
        'price_from' => null, 'price_label' => 'Quoted per mailbox', 'timeline' => 'Usually 1–3 days', 'cta_label' => 'Ask about business email',
        'wa_message' => "Hi AlbaTech, I need business email for my company.",
        'meta_title' => 'Business Email Setup in Kenya on Your Own .co.ke Domain',
        'meta_description' => 'Business email setup in Kenya: mailboxes on your own domain, set up on phones and laptops, old Gmail or Yahoo mail moved across, and spam and spoofing protection.',
        'features' => "Mailboxes on your own domain\nSet up on staff phones and computers\nOld mail and contacts moved across\nSPF, DKIM and DMARC so your mail lands in inboxes\nShared addresses like info@ and accounts@\nA short guide for your staff",
        'audience' => 'Businesses still using Gmail or Yahoo addresses for customers and suppliers',
        'steps' => "Tell us who needs email: List the people and shared addresses you need.\nPick the right option: Hosting email, Google Workspace or Microsoft 365, based on your budget and how you work.\nSet up and move mail: We create the mailboxes, connect your domain and move old mail across.\nSet up devices: Every phone and computer is connected and tested before we leave.",
        'requirements' => "Your domain name (or we help you register one)\nA list of staff and the addresses they need\nLogins for any old email you want moved across",
        'body' => <<<'HTML'
<p><strong>Business email setup in Kenya</strong> gives your team addresses on your own domain, like accounts@yourbusiness.co.ke, instead of personal Gmail or Yahoo accounts. Customers trust it more, and when a staff member leaves, the mailbox and its history stay with the business.</p>
<h2>What we set up</h2>
<ul>
<li>Mailboxes for each person and shared addresses such as info@ and sales@</li>
<li>Email on staff phones, laptops and desktop computers</li>
<li>Old emails and contacts moved across from Gmail, Yahoo or an old host</li>
<li>SPF, DKIM and DMARC records, so your mail lands in inboxes and others cannot easily fake your address</li>
</ul>
<h2>Which email option suits you</h2>
<p>Email that comes with your hosting is the cheapest and fine for a few people. Google Workspace or Microsoft 365 cost more per person but add shared calendars, file storage and stronger spam filtering. We explain the difference in plain terms and set up whichever fits.</p>
<h2>Email that stops working</h2>
<p>If mail is bouncing, landing in spam or your mailbox is full, we find the cause and fix it. That is often a missing DNS record or an old hosting plan.</p>
HTML,
    ],
    [
        'category' => 'it', 'sort_order' => 30, 'icon' => 'database', 'badge' => null, 'is_featured' => 0,
        'name' => 'Data Backup', 'slug' => 'data-backup-nairobi', 'tagline' => 'Before you need it',
        'h1' => 'Data Backup in Nairobi for Small Businesses',
        'focus_keyword' => 'data backup Nairobi',
        'summary' => 'Automatic backups of your office computers, accounts and system data, with a tested way to get them back.',
        'price_from' => null, 'price_label' => 'Quoted after a short check', 'timeline' => 'Usually within a week', 'cta_label' => 'Ask about backups',
        'wa_message' => "Hi AlbaTech, I'd like to set up backups for my business.",
        'meta_title' => 'Data Backup in Nairobi for Small Businesses | AlbaTech',
        'meta_description' => 'Data backup in Nairobi for small businesses: automatic backups of computers, accounts data and systems to the cloud and a local drive, with restores tested.',
        'features' => "Automatic daily backups\nOne copy in the cloud, one in the office\nAccounting, POS and system databases included\nRestores tested, not just assumed\nAlerts when a backup fails",
        'audience' => 'Offices, shops, hotels and clinics that keep records on one or two computers',
        'steps' => "Find what matters: We list the computers, folders and databases you cannot afford to lose.\nSet up backups: Automatic backups go to the cloud and to a drive in your office.\nTest a restore: We bring files back from the backup to prove it works.\nKeep it working: You get alerts if a backup fails, and we check it regularly.",
        'requirements' => "Access to the computers and systems to back up\nAn idea of how much data you keep\nWho should get backup alerts",
        'body' => <<<'HTML'
<p>Most small businesses only think about <strong>data backup</strong> after a laptop is stolen, a hard drive fails or a computer gets ransomware. By then, years of invoices, customer records and photos can be gone. We set up backups in Nairobi offices, shops and hotels so that one bad day does not become a lost business.</p>
<h2>What we back up</h2>
<ul>
<li>Office computers: documents, desktop folders and email</li>
<li>Accounting and POS data, including the database behind them</li>
<li>Websites and web systems</li>
<li>Shared folders on a server or network drive</li>
</ul>
<h2>Two copies, one tested restore</h2>
<p>We keep one copy in the cloud and one on a drive in your office, so a fire, theft or ransomware attack does not take both. A backup you have never restored is a guess, so we test a restore when we set it up.</p>
<h2>Outside Nairobi</h2>
<p>Much of the setup can be done remotely. Where we need to be on site, we agree a visit with you first.</p>
HTML,
    ],
    [
        'category' => 'it', 'sort_order' => 40, 'icon' => 'activity', 'badge' => null, 'is_featured' => 0,
        'name' => 'IT Health Check', 'slug' => 'it-health-check', 'tagline' => 'Start here',
        'h1' => 'IT Health Check for Small Businesses in Nairobi',
        'focus_keyword' => 'IT health check',
        'summary' => 'We review your computers, Wi-Fi, email, backups and website, then give you a plain list of what to fix first.',
        'price_from' => null, 'price_label' => 'Fixed price, quoted first', 'timeline' => 'Report within a few days', 'cta_label' => 'Book an IT health check',
        'wa_message' => "Hi AlbaTech, I'd like to book an IT health check.",
        'meta_title' => 'IT Health Check for Small Businesses in Nairobi',
        'meta_description' => 'An IT health check for Nairobi small businesses: computers, Wi-Fi, email, backups, passwords and website reviewed, with a plain list of what to fix first.',
        'features' => "Computers, Wi-Fi and printers reviewed\nEmail, passwords and accounts checked\nBackups found and tested\nWebsite and domain renewals checked\nA short written report, most urgent first",
        'audience' => 'Owners who are not sure what state their IT is in',
        'steps' => "Book a time: Agree a visit or a remote session.\nWe look around: Computers, network, email, backups, accounts and website.\nYou get a report: A short list in plain words, most urgent first, with a quote for each fix.\nYou decide: Fix things yourself, with us, or not at all.",
        'requirements' => "Someone who knows the office computers and passwords\nAbout two hours of access for a small office\nAny past IT invoices or notes, if you have them",
        'body' => <<<'HTML'
<p>An <strong>IT health check</strong> is a short review of the technology your business runs on, done by someone who has supported offices and hotels day to day. You get a clear picture of what is fine, what is at risk and what to fix first, without being sold things you do not need.</p>
<h2>What we check</h2>
<ul>
<li>Computers: age, updates, antivirus and disk health</li>
<li>Wi-Fi and network: coverage, guest access and who has the router password</li>
<li>Email and accounts: shared passwords, ex-staff who still have access</li>
<li>Backups: whether they exist, and whether they work</li>
<li>Website and domain: renewals, security warnings and contact forms</li>
</ul>
<h2>What you get</h2>
<p>A short written report in plain language, ordered from most urgent to least, with a quote for any fix you want us to do. You are free to use it with your own IT person.</p>
HTML,
    ],

    // ---------------- Websites ----------------
    [
        'category' => 'website', 'sort_order' => 10, 'icon' => 'zap', 'badge' => null, 'is_featured' => 0,
        'name' => 'Landing Page Design', 'slug' => 'landing-page-design-kenya', 'tagline' => 'Fastest start',
        'focus_keyword' => 'landing page design Kenya',
        'summary' => 'One focused page for a product, event or ad campaign, built to turn visitors into WhatsApp leads.',
        'price_from' => 15000, 'timeline' => 'Ready in 3–5 days', 'cta_label' => 'Ask about a landing page',
        'wa_message' => "Hi AlbaTech, I'm interested in a landing page.",
        'meta_title' => 'Landing Page Design in Kenya: From KES 15,000',
        'meta_description' => 'Landing page design in Kenya for ads, launches and events. Fast on mobile data, WhatsApp click-to-chat and lead forms. Ready in 3–5 days from KES 15,000.',
        'features' => "Single high-converting page\nWhatsApp click-to-chat & lead form\nMobile-first, loads in under 2 seconds\nFacebook/Google Ads & Analytics tracking ready\nOne round of copy help included",
        'audience' => 'Product launches, events, Facebook and Google ad campaigns',
        'body' => '<p>Our <strong>landing page design in Kenya</strong> service gives you one sharp page with one job: turning visitors from your ads, posters or social posts into WhatsApp chats and calls. No menus to get lost in, no slow sliders, just a clear offer, proof, and a button.</p><h2>When a landing page beats a full website</h2><p>If you are running Facebook, Instagram, TikTok or Google ads, sending that traffic to a busy homepage wastes money. A landing page keeps attention on a single offer, so more of the people you paid for actually get in touch.</p><ul><li>Launching a new product or service</li><li>Promoting an event, open day or seasonal offer</li><li>Testing a business idea before investing in a full website</li></ul><h2>What you get</h2><p>We write the headline and structure with you, design the page mobile-first, connect WhatsApp click-to-chat and a short lead form, and set up tracking so you can see which ads bring enquiries. Pages are built to load fast on Safaricom and Airtel data, because a slow page loses most visitors before it appears.</p><h2>Timeline and price</h2><p>Most landing pages go live in 3–5 working days once we have your logo, photos and offer. Prices start at KES 15,000 and are confirmed in writing before we begin. Add a .co.ke domain and hosting if you do not have one yet.</p>',
    ],
    [
        'category' => 'website', 'sort_order' => 20, 'icon' => 'monitor', 'badge' => 'Most chosen', 'is_featured' => 1,
        'name' => 'Business Website Design', 'slug' => 'website-design-kenya', 'tagline' => 'For most SMEs',
        'focus_keyword' => 'website design Kenya',
        'summary' => 'Up to 6 pages: home, services, about, gallery, contact and one you choose, easy for you to update.',
        'price_from' => 35000, 'timeline' => 'Ready in 7–10 days', 'cta_label' => 'Ask about a business website',
        'wa_message' => "Hi AlbaTech, I'm interested in a business website.",
        'meta_title' => 'Website Design in Kenya: Business Websites from KES 35,000',
        'meta_description' => 'Professional website design in Kenya for SMEs: mobile-first, fast, SEO-ready, with WhatsApp and Google Business Profile. Live in 7–10 days from KES 35,000.',
        'features' => "Up to 6 pages, mobile-first design\nWhatsApp click-to-chat on every page\nOn-page SEO: titles, descriptions, sitemap, schema\nContact form delivered to your email & admin inbox\nSimple admin to update text and photos\n30 days of free fixes after launch",
        'audience' => 'Service businesses, shops, schools, clinics, consultants and NGOs',
        'body' => '<p>Good <strong>website design in Kenya</strong> is not about fancy animations. It is about a site that loads quickly on a phone, shows up when people search for what you do, and makes it effortless to call or WhatsApp you. That is what our business websites are built for.</p><h2>Built for how Kenyans actually browse</h2><p>Most of your visitors arrive on a mobile phone, often on limited data. We design mobile-first, compress every image to modern WebP format, and keep pages light so they open in about two seconds. Every page has a WhatsApp button, because that is where Kenyan customers prefer to talk.</p><h2>Found on Google</h2><p>Each site ships with the SEO basics done properly: unique page titles and descriptions, clean URLs, an XML sitemap, structured data that tells Google your business name, location and services, and fast Core Web Vitals. We can also set up your Google Business Profile so you appear on Maps.</p><h2>What is included</h2><ul><li>Up to six pages written around the searches your customers make</li><li>Contact form that lands in your email and your admin inbox</li><li>An easy admin area to update text, prices and photos</li><li>Free .co.ke setup help, SSL certificate and launch checklist</li></ul><h2>How long it takes</h2><p>Most business websites go live in 7–10 working days after we receive your content. You see a private preview link as we build, approve each stage, and pay in milestones by M-Pesa or bank transfer. After launch you get 30 days of free fixes and full ownership of your domain and content.</p>',
    ],
    [
        'category' => 'website', 'sort_order' => 30, 'icon' => 'cart', 'badge' => null, 'is_featured' => 0,
        'name' => 'Online Shop with M-Pesa', 'slug' => 'ecommerce-website-kenya', 'tagline' => 'Sell online',
        'focus_keyword' => 'ecommerce website Kenya',
        'summary' => 'Product catalogue, cart and M-Pesa STK Push checkout, with every order sent to your WhatsApp.',
        'price_from' => 65000, 'timeline' => 'Ready in 2–3 weeks', 'cta_label' => 'Ask about an online shop',
        'wa_message' => "Hi AlbaTech, I'm interested in an online shop.",
        'meta_title' => 'Ecommerce Website in Kenya with M-Pesa Checkout',
        'meta_description' => 'Ecommerce website design in Kenya with M-Pesa STK Push, card payments, stock tracking and WhatsApp order alerts. Online shops from KES 65,000.',
        'features' => "Unlimited products with photos and variants\nM-Pesa STK Push checkout (card optional)\nOrder alerts on WhatsApp and email\nDelivery zones and fees for Nairobi & countrywide\nStock levels and low-stock alerts\nSales reports you can export",
        'audience' => 'Fashion, beauty, electronics, food and home goods sellers',
        'body' => '<p>An <strong>ecommerce website in Kenya</strong> only works if paying is as easy as sending money to a friend. Our online shops use M-Pesa STK Push, so the customer enters their number, gets a prompt on their phone, types their PIN, and the order is confirmed automatically.</p><h2>Stop taking orders in your DMs</h2><p>Selling through Instagram and WhatsApp alone means chasing screenshots, confirming payments by hand and losing track of stock. A proper shop lists every product with prices and photos, collects delivery details, confirms payment, and sends the order straight to your WhatsApp.</p><h2>Features that matter for Kenyan sellers</h2><ul><li>M-Pesa Paybill or Till with automatic payment confirmation</li><li>Optional card payments for diaspora customers</li><li>Delivery zones with different fees for Nairobi and upcountry</li><li>Stock tracking with low-stock alerts</li><li>Discount codes and simple sales reports</li></ul><h2>Fast, searchable product pages</h2><p>Each product gets its own search-friendly page with structured data, so Google can show your price and availability. Images are compressed automatically when you upload them, keeping the shop fast even with hundreds of products.</p><h2>Timeline</h2><p>Most shops launch in two to three weeks, depending on how many products need loading. We train you to add products, manage orders and read your sales reports before handover.</p>',
    ],
    [
        'category' => 'website', 'sort_order' => 40, 'icon' => 'refresh', 'badge' => null, 'is_featured' => 0,
        'name' => 'Website Rescue & Redesign', 'slug' => 'website-redesign-kenya', 'tagline' => 'Slow, broken or outdated?',
        'focus_keyword' => 'website redesign Kenya',
        'summary' => 'Slow, outdated or not bringing enquiries? We rebuild it to load fast and convert visitors.',
        'price_from' => 25000, 'price_label' => null, 'timeline' => 'Free audit first', 'cta_label' => 'Get a free website audit',
        'wa_message' => 'Hi AlbaTech, please audit my website: ',
        'meta_title' => 'Website Redesign in Kenya: Free Speed & SEO Audit',
        'meta_description' => 'Website redesign in Kenya for slow or outdated sites. Free audit, faster loading, better Google rankings and more WhatsApp enquiries. From KES 25,000.',
        'features' => "Free speed, SEO and conversion audit\nKeep your domain and Google rankings\nImages converted to WebP, pages under 1 MB\nRedirects so old links keep working\nNew WhatsApp and enquiry flows",
        'audience' => 'Businesses with a slow, outdated or broken website',
        'body' => '<p>A <strong>website redesign in Kenya</strong> starts with a simple question: why is your current site not bringing enquiries? We run a free audit covering speed on mobile data, Google visibility and how easy it is to contact you, then fix what matters.</p><h2>Common problems we fix</h2><ul><li>Pages that take 8–10 seconds to load on a phone</li><li>Old WordPress themes full of plugins and security holes</li><li>No WhatsApp button, or a contact form that never delivers</li><li>Missing page titles and descriptions, so Google ignores you</li></ul><h2>Keep your rankings</h2><p>Redesigns can hurt search rankings when old links break. We map every old URL to its new page with permanent redirects, keep your domain and email, and submit the new sitemap to Google Search Console.</p><h2>How it works</h2><p>Send your website link on WhatsApp. Within a day you get a short audit with the top issues and a fixed quote. Most redesigns take one to two weeks, and you approve everything on a preview link before it goes live.</p>',
    ],

    // ---------------- Systems ----------------
    [
        'category' => 'system', 'sort_order' => 10, 'icon' => 'calendar', 'is_featured' => 1,
        'name' => 'Booking System', 'slug' => 'booking-system-kenya', 'tagline' => 'Car hire · salons · clinics · stays · tours',
        'focus_keyword' => 'booking system Kenya',
        'summary' => 'Customers book and pay a deposit online, you see the day on your phone, and reminders cut no-shows.',
        'price_from' => 80000, 'timeline' => '2–4 weeks', 'cta_label' => 'Request a demo',
        'wa_message' => "Hi AlbaTech, I'd like a demo of the booking system.",
        'meta_title' => 'Online Booking System in Kenya with M-Pesa Deposits',
        'meta_description' => 'Online booking system for Kenyan businesses: live availability, M-Pesa deposits, WhatsApp and SMS reminders, staff calendars. Car hire, salons, clinics, stays.',
        'features' => "Live availability, no double bookings\nM-Pesa STK Push deposits or full payment\nWhatsApp/SMS confirmations and reminders\nStaff and resource calendars\nAdmin dashboard with daily schedule\nReports: bookings, revenue, no-shows",
        'audience' => 'Car hire, salons & spas, clinics, guest houses, tours and studios',
        'body' => '<p>A <strong>booking system in Kenya</strong> should work the way your customers already do: on their phone, paying with M-Pesa, confirmed on WhatsApp. Ours lets customers pick a service or vehicle, see real availability, pay a deposit and get an instant confirmation, while you see the whole day in one dashboard.</p><h2>Who it is for</h2><ul><li>Car hire companies managing a fleet and pick-up locations</li><li>Salons, barbers and spas with several staff</li><li>Clinics and therapists with appointment slots</li><li>Guest houses, Airbnbs and tour operators</li></ul><h2>Why deposits matter</h2><p>No-shows cost Kenyan service businesses real money. Taking a small M-Pesa deposit at booking, plus an automatic reminder the day before, dramatically reduces empty slots. The payment is confirmed automatically, so nobody has to check statements.</p><h2>Built on real projects</h2><p>We built the booking platform behind Big Kahuna Car Hire in Nairobi, with fleet browsing, online booking, M-Pesa and card payments and an operations admin. Your system is configured around your own services, prices and rules.</p><h2>What happens next</h2><p>Request a demo on WhatsApp. We will show you a working system, agree what needs changing for your business, and give you a fixed quote. Most booking systems go live in two to four weeks.</p>',
    ],
    [
        'category' => 'system', 'sort_order' => 20, 'icon' => 'building', 'is_featured' => 1,
        'name' => 'Rental Management System', 'slug' => 'rental-management-system-kenya', 'tagline' => 'Landlords · agents · caretakers',
        'focus_keyword' => 'rental management system Kenya',
        'summary' => 'M-Pesa rent matched to each unit, automatic receipts and reminders, water bills and statements in one place.',
        'price_from' => 2500, 'price_suffix' => '/ month', 'timeline' => 'Set up in 1 week', 'cta_label' => 'Request a demo',
        'wa_message' => "Hi AlbaTech, I'd like a demo of the rental management system.",
        'meta_title' => 'Rental Management System in Kenya with M-Pesa Rent',
        'meta_description' => 'Rental management system for Kenyan landlords: M-Pesa rent matched to units, automatic receipts, reminders, water bills and statements. From KES 2,500/month.',
        'features' => "M-Pesa Paybill rent matched to each unit\nAutomatic SMS/WhatsApp receipts\nLate-payment reminders\nWater and service-charge billing\nArrears, deposits and move-outs\nLandlord statements and exports",
        'audience' => 'Landlords, property agents and caretakers with 5 to 500 units',
        'body' => '<p>Our <strong>rental management system in Kenya</strong> ends the month-end chase. Tenants pay rent through your M-Pesa Paybill using their unit number, the system matches each payment to the right unit, sends a receipt, and shows you exactly who has paid and who has not.</p><h2>The problems it solves</h2><ul><li>Matching dozens of M-Pesa messages to tenants by hand</li><li>Forgetting who owes what after partial payments</li><li>Water bills calculated on paper and disputed later</li><li>Tenants claiming they paid when they did not</li></ul><h2>Everything in one dashboard</h2><p>See collections, arrears and occupancy for every property at a glance. Record water meter readings and the system adds the bill to each tenant. Send reminders before the due date and receipts the moment money arrives. Export statements for owners or your accountant in one click.</p><h2>Simple monthly pricing</h2><p>Plans start at KES 2,500 per month depending on the number of units, with setup and data import included. We load your tenants, units and balances so you start on day one with accurate records.</p>',
    ],
    [
        'category' => 'system', 'sort_order' => 30, 'icon' => 'receipt', 'is_featured' => 0,
        'name' => 'POS & Stock System', 'slug' => 'pos-system-kenya', 'tagline' => 'Shops · restaurants · hotels · distributors',
        'focus_keyword' => 'POS system Kenya',
        'summary' => 'Cash and M-Pesa split payments, staff PIN login, shift reports, stock alerts and eTIMS-ready invoices.',
        'price_from' => 60000, 'timeline' => '2–3 weeks', 'cta_label' => 'Request a demo',
        'wa_message' => "Hi AlbaTech, I'd like a demo of the POS system.",
        'meta_title' => 'POS System in Kenya: M-Pesa, Stock & eTIMS Ready',
        'meta_description' => 'POS system for Kenyan shops, restaurants and hotels: cash and M-Pesa split payments, staff PIN login, shift reports, stock control and eTIMS-ready receipts.',
        'features' => "Cash, M-Pesa and card split payments\nStaff PIN login and permissions\nShift close and night-audit reports\nStock control with low-stock alerts\nKitchen/bar order tickets\neTIMS-ready receipts",
        'audience' => 'Retail shops, restaurants, bars, hotels and distributors',
        'body' => '<p>A <strong>POS system in Kenya</strong> has to handle the way customers really pay, part cash, part M-Pesa, sometimes card, and still balance at the end of the shift. Ours is built by people who have run hotel IT, so shift reports, voids and night audit work the way managers need them to.</p><h2>Control every shilling</h2><ul><li>Each staff member logs in with a PIN, so every sale and void is traceable</li><li>Shift close shows expected versus actual cash and M-Pesa</li><li>Managers approve discounts and voids</li></ul><h2>Stock that stays accurate</h2><p>Every sale deducts stock automatically. Receive deliveries, transfer between stores, and get alerts before you run out. Restaurants can track ingredients and print kitchen and bar tickets.</p><h2>Compliance ready</h2><p>Receipts are structured for KRA eTIMS, and reports export cleanly for your accountant. We help you set up eTIMS if you have not yet.</p><h2>Getting started</h2><p>Book a demo and we will walk through a working POS with your own menu or product list. Most setups take two to three weeks including staff training.</p>',
    ],
    [
        'category' => 'system', 'sort_order' => 40, 'icon' => 'code', 'is_featured' => 0,
        'name' => 'Custom Business Software', 'slug' => 'custom-software-kenya', 'tagline' => "When off-the-shelf doesn't fit",
        'focus_keyword' => 'custom software Kenya',
        'summary' => 'Replace repetitive spreadsheets, approvals and follow-ups with a system built around your process.',
        'price_from' => null, 'price_label' => 'Quoted per project', 'timeline' => 'Built in stages', 'cta_label' => 'Describe your process',
        'wa_message' => 'Hi AlbaTech, I need a custom system for: ',
        'meta_title' => 'Custom Software Development in Kenya for SMEs',
        'meta_description' => 'Custom software in Kenya: replace spreadsheets and manual follow-ups with a web system built around your process, with M-Pesa, WhatsApp and reports.',
        'features' => "Built around your current process\nRole-based access for staff\nM-Pesa and WhatsApp integrations\nDashboards and exportable reports\nDelivered in affordable stages",
        'audience' => 'Growing businesses, SACCOs, chamas, schools and NGOs',
        'body' => '<p>Sometimes no ready-made app fits. Our <strong>custom software in Kenya</strong> service turns the spreadsheets, notebooks and WhatsApp groups your team juggles into one simple web system, accessible on any phone or computer.</p><h2>Typical projects</h2><ul><li>Order and delivery tracking for distributors</li><li>Member contributions and loans for chamas and SACCOs</li><li>Approval workflows for purchases and leave</li><li>Client and job tracking for service teams</li></ul><h2>How we keep it affordable</h2><p>We start with the one process that wastes the most time, build that first, and get your team using it within weeks. Further modules are added in stages, so you only pay for what proves useful.</p><h2>Start with a conversation</h2><p>Describe how the work flows today on WhatsApp or a short call. We will map it, suggest what to automate first, and send a fixed quote for stage one.</p>',
    ],

    [
        'category' => 'system', 'sort_order' => 50, 'icon' => 'message', 'is_featured' => 0,
        'name' => 'WhatsApp Business Automation', 'slug' => 'whatsapp-business-automation-kenya', 'tagline' => 'Answer faster, lose fewer leads',
        'h1' => 'WhatsApp Business Automation in Kenya: Replies, Orders and a Shared Inbox',
        'focus_keyword' => 'WhatsApp Business automation Kenya',
        'summary' => 'Instant replies, a shared team inbox, order and booking alerts, and follow-ups, on the official WhatsApp Business API.',
        'price_from' => null, 'price_label' => 'Quoted per setup', 'timeline' => 'Usually 1–2 weeks', 'cta_label' => 'Book a demo',
        'wa_message' => "Hi AlbaTech, I'd like to automate our WhatsApp Business.",
        'meta_title' => 'WhatsApp Business Automation in Kenya | AlbaTech',
        'meta_description' => 'WhatsApp Business automation in Kenya: official API setup, instant and after-hours replies, a shared team inbox, order and booking alerts and follow-ups.',
        'features' => "Official WhatsApp Business API setup\nInstant and after-hours auto-replies\nShared inbox so several staff can answer\nSaved replies for common questions\nOrder, booking and payment alerts\nEvery chat kept with the customer's history",
        'audience' => 'Businesses where most enquiries arrive on WhatsApp',
        'steps' => "See your chats: We look at what customers ask most and where replies get delayed.\nSet up the API: We connect your number to the official WhatsApp Business API with Meta.\nBuild the flows: Auto-replies, saved answers and alerts from your website or system.\nTrain your team: Staff learn the shared inbox and we adjust the replies after the first weeks.",
        'requirements' => "The WhatsApp number you use for business\nAccess to your Facebook Business account (or we help you create one)\nYour most common customer questions and answers",
        'body' => <<<'HTML'
<p>For most Kenyan businesses, WhatsApp is where customers ask, order and complain. <strong>WhatsApp Business automation in Kenya</strong> stops enquiries getting lost on one staff member's phone: every chat lands in one shared inbox, customers get an answer straight away, and orders or bookings from your website arrive as WhatsApp alerts.</p>
<h2>What it fixes</h2>
<ul>
<li>Enquiries missed because they came in after hours or while staff were busy</li>
<li>One phone that only one person can answer</li>
<li>Typing the same price list and directions many times a day</li>
<li>No record of what was promised to which customer</li>
</ul>
<h2>Official API, not a hack</h2>
<p>We set this up on the official WhatsApp Business API through Meta, which is the approved way to automate replies and connect several staff to one number. Meta charges for some message types, and we explain those costs before you commit.</p>
<h2>Works with your website and systems</h2>
<p>Website forms, bookings, online shop orders and M-Pesa payments can send a WhatsApp message to the customer and an alert to your team. See <a href="/services/booking-system-kenya">booking systems</a> and <a href="/services/ecommerce-website-kenya">online shops</a>.</p>
HTML,
    ],
    [
        'category' => 'system', 'sort_order' => 60, 'icon' => 'headset', 'is_featured' => 0,
        'name' => 'Helpdesk System', 'slug' => 'helpdesk-system-kenya', 'tagline' => 'Every request tracked',
        'h1' => 'Helpdesk System in Kenya: Track Every Request Until It Is Done',
        'focus_keyword' => 'helpdesk system Kenya',
        'summary' => 'Requests from customers, tenants or staff become tickets with an owner, a status and a deadline, so nothing is forgotten.',
        'price_from' => null, 'price_label' => 'Quoted per project', 'timeline' => '2–4 weeks', 'cta_label' => 'Book a demo',
        'wa_message' => "Hi AlbaTech, I'd like a demo of a helpdesk system.",
        'meta_title' => 'Helpdesk System in Kenya for Support and Maintenance Teams',
        'meta_description' => 'Helpdesk and ticketing system in Kenya: requests from email, WhatsApp and web forms become tickets with an owner, status and deadline, plus reports.',
        'features' => "Tickets from email, WhatsApp and a web form\nEach ticket has an owner, status and deadline\nCustomers get updates without calling\nRoles and permissions for staff\nReports on response times and open work",
        'audience' => 'Support teams, property managers, hotels, schools and service companies',
        'steps' => "Map the requests: We list where requests come from and who handles them today.\nSet up the helpdesk: Categories, staff roles, deadlines and the messages customers receive.\nConnect your channels: Email, WhatsApp and a web form all create tickets.\nGo live: Your team works from the helpdesk and you see what is open at a glance.",
        'requirements' => "The kinds of requests you get and who handles each\nThe email addresses and WhatsApp numbers requests arrive on\nHow quickly you want each kind answered",
        'body' => <<<'HTML'
<p>A <strong>helpdesk system</strong> turns requests scattered across phones, emails and notebooks into tickets your team can see and close. Each request gets an owner, a status and a deadline, so the customer is not chasing you and you are not guessing what is still open.</p>
<h2>Who it suits</h2>
<ul>
<li>IT and support teams handling staff or client requests</li>
<li>Property managers taking repair requests from tenants</li>
<li>Hotels tracking guest and maintenance requests</li>
<li>Service companies with field technicians</li>
</ul>
<h2>What your team gets</h2>
<p>One list of open work, filtered by person, category or deadline. Requests can come in by email, WhatsApp or a form on your website, and customers get a message when their ticket is updated or closed.</p>
<h2>What you see as the owner</h2>
<p>How many requests came in, how long they took and where work piles up, so you can fix the process rather than chase people.</p>
HTML,
    ],
    // ---------------- Compliance ----------------
    [
        'category' => 'compliance', 'sort_order' => 10, 'icon' => 'file-text', 'is_featured' => 1,
        'name' => 'KRA Returns Filing', 'slug' => 'kra-returns-filing', 'tagline' => 'Individual employment & nil returns',
        'focus_keyword' => 'KRA returns filing',
        'summary' => 'Send your KRA PIN and P9 on WhatsApp, we file your return and send the acknowledgement receipt.',
        'price_from' => 500, 'timeline' => 'Same day', 'cta_label' => 'File my returns',
        'wa_message' => 'Hi AlbaTech, I need help filing my KRA returns.',
        'meta_title' => 'KRA Returns Filing Help: From KES 500, Same Day',
        'meta_description' => 'KRA returns filing for employees, nil returns and small businesses. Send your P9 on WhatsApp, pay by M-Pesa, get your iTax receipt the same day.',
        'features' => "Employment returns using your P9\nNil returns for students and the unemployed\nAcknowledgement receipt sent to you\nReminder before next year's deadline",
        'audience' => 'Employees, students, freelancers and small business owners',
        'body' => '<p>Our <strong>KRA returns filing</strong> service takes the stress out of iTax. Send us your KRA PIN details and P9 form from your employer on WhatsApp, pay a fixed fee by M-Pesa, and we file your return and send you the acknowledgement receipt, usually the same day.</p><h2>Who needs to file</h2><p>Every person with a KRA PIN is expected to file an annual return by 30 June, even if they had no income. Missing the deadline attracts penalties, so filing a nil return when you have no income is important.</p><ul><li>Employees with a P9 from their employer</li><li>Students and unemployed people (nil returns)</li><li>Freelancers and sole traders with simple income</li></ul><h2>What we need</h2><p>Your KRA PIN, iTax password (or we help you reset it), and your P9 form if you are employed. Your details are used only to file your return and are never shared.</p><h2>Important</h2><p>AlbaTech Solutions is an independent service provider, not KRA. We prepare and submit returns on your behalf through iTax; any tax due is paid directly to KRA.</p>',
    ],
    [
        'category' => 'compliance', 'sort_order' => 20, 'icon' => 'id-card', 'is_featured' => 0,
        'name' => 'KRA PIN Registration', 'slug' => 'kra-pin-registration', 'tagline' => 'Individuals and businesses',
        'focus_keyword' => 'KRA PIN registration',
        'summary' => 'New KRA PIN for individuals or businesses, plus PIN retrieval and iTax password resets.',
        'price_from' => 500, 'timeline' => 'Same day', 'cta_label' => 'Get my KRA PIN',
        'wa_message' => 'Hi AlbaTech, I need a KRA PIN.',
        'meta_title' => 'KRA PIN Registration Online: Same Day, KES 500',
        'meta_description' => 'KRA PIN registration for individuals and businesses in Kenya, plus PIN retrieval and iTax password resets. Send your details on WhatsApp, same day.',
        'features' => "New individual KRA PIN\nBusiness / company PIN\nPIN certificate retrieval\niTax password and email reset",
        'audience' => 'First-time job seekers, new business owners, anyone who lost their PIN',
        'body' => '<p>Need a KRA PIN for a job, bank account or business? Our <strong>KRA PIN registration</strong> service handles the iTax application for you. Send your ID details on WhatsApp and receive your PIN certificate, usually within the day.</p><h2>Services covered</h2><ul><li>New KRA PIN for individuals</li><li>KRA PIN for a business name or company</li><li>Retrieving a lost PIN certificate</li><li>Resetting iTax passwords and updating your email</li></ul><h2>What you need</h2><p>Your national ID number and date of birth, an active email address, and for businesses, the registration certificate. We guide you through anything missing.</p><p>We are an independent service provider, not KRA.</p>',
    ],
    [
        'category' => 'compliance', 'sort_order' => 30, 'icon' => 'file-check', 'is_featured' => 1,
        'name' => 'eTIMS Registration & Setup', 'slug' => 'etims-registration', 'tagline' => 'Issue compliant tax invoices',
        'focus_keyword' => 'eTIMS registration',
        'summary' => 'Get onboarded on KRA eTIMS and start issuing compliant electronic tax invoices, we set it up and train you.',
        'price_from' => 2500, 'timeline' => '1–3 days', 'cta_label' => 'Set up eTIMS',
        'wa_message' => 'Hi AlbaTech, I need eTIMS registration.',
        'meta_title' => 'eTIMS Registration & Setup in Kenya: From KES 2,500',
        'meta_description' => 'eTIMS registration and setup for Kenyan businesses. We onboard you on KRA eTIMS, choose the right solution, and train you to issue electronic tax invoices.',
        'features' => "eTIMS onboarding on the KRA portal\nChoosing the right eTIMS solution for you\nFirst invoices issued with you\nTraining for you or your staff\nPOS / system integration options",
        'audience' => 'VAT and non-VAT registered businesses, suppliers and contractors',
        'body' => '<p>KRA requires businesses to issue electronic tax invoices through the Electronic Tax Invoice Management System. Our <strong>eTIMS registration</strong> service gets you onboarded, picks the right eTIMS option for how you sell, and trains you to issue invoices correctly.</p><h2>Why it matters</h2><p>Buyers increasingly ask for eTIMS invoices because expenses without valid electronic invoices may not be allowed for tax purposes. Suppliers without eTIMS risk losing customers, especially corporates and government.</p><h2>What we do</h2><ul><li>Register and onboard your business on eTIMS</li><li>Recommend the right option: online portal, app or system integration</li><li>Issue your first invoices together so you are confident</li><li>Connect eTIMS to your POS or billing system where needed</li></ul><h2>Fixed fee</h2><p>Setup starts at KES 2,500. Businesses using one of our POS or booking systems can have eTIMS built into their invoices.</p><p>AlbaTech Solutions is an independent service provider, not KRA.</p>',
    ],
    [
        'category' => 'compliance', 'sort_order' => 40, 'icon' => 'briefcase', 'is_featured' => 0,
        'name' => 'Business Name Registration', 'slug' => 'business-name-registration-kenya', 'tagline' => 'Name search, BRS filing, certificate',
        'focus_keyword' => 'business name registration Kenya',
        'summary' => 'Name search and reservation, BRS registration on eCitizen, and your certificate sent to you.',
        'price_from' => 3000, 'timeline' => '2–5 days', 'cta_label' => 'Register my business',
        'wa_message' => 'Hi AlbaTech, I want to register a business name.',
        'meta_title' => 'Business Name Registration in Kenya: Fast & Remote',
        'meta_description' => 'Business name registration in Kenya through BRS on eCitizen: name search, reservation, registration and certificate. Fixed service fee, government fees at cost.',
        'features' => "Name availability search\nName reservation\nBRS registration on eCitizen\nCertificate and CR documents sent to you\nOptional business KRA PIN",
        'audience' => 'Sole proprietors and partnerships starting out',
        'body' => '<p>Our <strong>business name registration in Kenya</strong> service handles the Business Registration Service process on eCitizen from start to finish: without you visiting Huduma Centre or a cyber.</p><h2>The process</h2><ul><li>We search your proposed names and reserve the best available one</li><li>We complete the registration with your details and documents</li><li>You receive your registration certificate by email and WhatsApp</li></ul><h2>Business name or limited company?</h2><p>A business name suits sole traders and small partnerships starting out. If you need investors, contracts with large clients or limited liability, a private limited company may suit you better: ask us and we will explain the difference plainly.</p><h2>Fees</h2><p>Our service fee is fixed. Government fees are charged at cost and shown before you pay. We are an independent service provider, not BRS.</p>',
    ],
    [
        'category' => 'compliance', 'sort_order' => 50, 'icon' => 'folder-check', 'is_featured' => 0,
        'name' => 'Company Annual Returns', 'slug' => 'company-annual-returns-kenya', 'tagline' => 'Stay in good standing with BRS',
        'focus_keyword' => 'company annual returns Kenya',
        'summary' => 'File your company annual returns with BRS on time and keep your company in good standing.',
        'price_from' => 3500, 'timeline' => '1–3 days', 'cta_label' => 'File annual returns',
        'wa_message' => 'Hi AlbaTech, I need to file company annual returns.',
        'meta_title' => 'Company Annual Returns Filing in Kenya (BRS)',
        'meta_description' => 'Company annual returns filing in Kenya with BRS on eCitizen. Avoid penalties, stay in good standing and get your CR12 when you need it. Fixed service fee.',
        'features' => "Annual returns filed on eCitizen\nBacklog returns cleared\nCR12 requests\nDirector and shareholder updates",
        'audience' => 'Private limited companies',
        'body' => '<p>Every limited company in Kenya must file annual returns with the Business Registration Service. Our <strong>company annual returns Kenya</strong> service files them on time, clears any backlog, and keeps your company in good standing for tenders, bank accounts and contracts.</p><h2>Why it matters</h2><p>Unfiled returns attract penalties and can block you from getting a CR12, opening accounts or bidding for tenders. Many owners only discover the problem when a client asks for documents.</p><h2>What we handle</h2><ul><li>Current-year annual returns</li><li>Backlog returns for previous years</li><li>CR12 requests</li><li>Updating directors, shareholders and addresses</li></ul><p>Fixed service fee from KES 3,500; government fees at cost. We are an independent service provider, not BRS.</p>',
    ],
    [
        'category' => 'compliance', 'sort_order' => 60, 'icon' => 'landmark', 'is_featured' => 0,
        'name' => 'eCitizen Applications', 'slug' => 'ecitizen-services', 'tagline' => 'Good conduct, SHA, NTSA and more',
        'focus_keyword' => 'eCitizen services',
        'summary' => 'Good conduct certificates, SHA registration, NTSA services and other eCitizen applications done for you.',
        'price_from' => 300, 'timeline' => 'Same day', 'cta_label' => 'Get help',
        'wa_message' => 'Hi AlbaTech, I need help with an eCitizen application: ',
        'meta_title' => 'eCitizen Services Help: Good Conduct, SHA, NTSA',
        'meta_description' => 'Help with eCitizen services in Kenya: certificate of good conduct, SHA registration, NTSA applications, HELB and more. Send details on WhatsApp, pay by M-Pesa.',
        'features' => "Certificate of good conduct applications\nSHA registration and updates\nNTSA services\nHELB and other eCitizen portals",
        'audience' => 'Anyone who needs a government service done without the hassle',
        'body' => '<p>Our <strong>eCitizen services</strong> help covers the applications people most often struggle with online. Send your details on WhatsApp, pay a small fee by M-Pesa, and we complete the application and send you the confirmation.</p><h2>Common applications</h2><ul><li>Certificate of good conduct (police clearance)</li><li>SHA registration and dependant updates</li><li>NTSA services such as logbook and licence applications</li><li>HELB and other government portals</li></ul><p>Government fees, where they apply, are paid at cost. AlbaTech Solutions is an independent service provider, not a government office.</p>',
    ],

    [
        'category' => 'compliance', 'sort_order' => 70, 'icon' => 'user-file', 'is_featured' => 0,
        'name' => 'CV Writing', 'slug' => 'cv-writing', 'tagline' => 'Professional CVs and cover letters',
        'focus_keyword' => 'CV writing services Kenya',
        'summary' => 'A clear, ATS-friendly CV and cover letter written around the job you want, delivered in Word and PDF.',
        'price_from' => 1500, 'timeline' => '1–2 days', 'cta_label' => 'Get my CV done',
        'wa_message' => 'Hi AlbaTech, I need help with my CV.',
        'meta_title' => 'CV Writing Services in Kenya: ATS-Friendly CVs',
        'meta_description' => 'Professional CV writing services in Kenya: ATS-friendly CVs and cover letters tailored to the job you want, delivered in Word and PDF within 1–2 days.',
        'features' => "ATS-friendly layout recruiters can scan\nTailored to your target role\nCover letter included\nWord and PDF versions\nOne round of revisions",
        'audience' => 'Job seekers, graduates and professionals changing roles',
        'body' => '<p>Our <strong>CV writing services in Kenya</strong> turn your experience into a clear, one- or two-page CV that passes applicant tracking systems and gets read by recruiters. Send your current CV or details on WhatsApp and tell us the job you are aiming for.</p><h2>What you get</h2><ul><li>A rewritten CV focused on results, not duties</li><li>A matching cover letter you can adapt for each application</li><li>Word and PDF versions, plus one round of changes</li></ul><h2>Why ATS-friendly matters</h2><p>Many employers in Kenya now screen applications with software before a person sees them. Fancy columns, images and tables can make your CV unreadable to these systems. We use clean formatting and the right keywords so your CV gets through.</p><p>Most CVs are delivered within one to two working days.</p>',
    ],

    // ---------------- Bundle ----------------
    [
        'category' => 'bundle', 'sort_order' => 10, 'icon' => 'rocket', 'is_featured' => 1, 'badge' => 'Best value',
        'name' => 'Launch Kit', 'slug' => 'start-a-business-in-kenya', 'tagline' => 'For new businesses',
        'focus_keyword' => 'start a business in Kenya',
        'summary' => 'Registered, compliant and online in one go: business name, KRA PIN, eTIMS, one-page website, Google profile and WhatsApp Business.',
        'price_from' => 24900, 'price_compare' => 31500, 'timeline' => 'About 2 weeks', 'cta_label' => 'Get the Launch Kit',
        'wa_message' => "Hi AlbaTech, I'm starting a business and want the Launch Kit.",
        'meta_title' => 'Start a Business in Kenya: Registered & Online in 2 Weeks',
        'meta_description' => 'Start a business in Kenya the easy way: business name registration, KRA PIN, eTIMS, website, domain and Google Business Profile for KES 24,900.',
        'features' => "Business name registration\nBusiness KRA PIN\neTIMS setup\nOne-page website + .co.ke domain (1 year)\nGoogle Business Profile\nWhatsApp Business setup",
        'audience' => 'First-time founders and side hustles going official',
        'body' => '<p>Want to <strong>start a business in Kenya</strong> without running between a cyber, a web designer and KRA? The Launch Kit does everything in the right order, so you go from an idea to a registered, compliant business that customers can find online in about two weeks.</p><h2>What is included</h2><ul><li>Business name search, reservation and registration</li><li>Business KRA PIN</li><li>eTIMS onboarding so you can issue tax invoices</li><li>A one-page website on your own .co.ke domain for a year</li><li>Google Business Profile so you appear on Maps</li><li>WhatsApp Business set up with your catalogue and greeting</li></ul><h2>Why the order matters</h2><p>Your KRA PIN depends on registration, eTIMS depends on the PIN, and your website and Google profile should use your official name. Doing it as one project avoids delays and mismatched details.</p><h2>Price</h2><p>KES 24,900 compared with KES 31,500 if bought separately. Government fees are charged at cost and shown upfront.</p>',
    ],

    // ---------------- Add-ons (listed, no page) ----------------
    ['icon' => 'globe', 'category' => 'addon', 'sort_order' => 10, 'name' => '.co.ke domain + hosting', 'slug' => 'addon-domain-hosting', 'summary' => 'Your .co.ke domain, fast SSD hosting, SSL and business email.', 'price_from' => 6500, 'price_suffix' => '/ year'],
    ['icon' => 'map-pin', 'category' => 'addon', 'sort_order' => 20, 'name' => 'Google Business Profile', 'slug' => 'addon-google-business-profile', 'summary' => 'Set up and verified so you appear on Google Maps.', 'price_from' => 4000, 'price_suffix' => 'one-off'],
    ['icon' => 'search', 'category' => 'addon', 'sort_order' => 30, 'name' => 'Local SEO setup', 'slug' => 'addon-local-seo', 'summary' => 'Keyword research, Search Console and local listings.', 'price_from' => 12000, 'price_suffix' => 'one-off'],
];
