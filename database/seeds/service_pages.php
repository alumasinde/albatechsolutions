<?php
declare(strict_types=1);

/**
 * Full landing-page content for the priority service pages, keyed by slug.
 * Each page targets one search phrase: the H1, SEO title, first paragraph and
 * URL all carry it.
 *
 * Used in two places:
 *  - bin/seed.php merges these over database/seeds/services.php on fresh installs.
 *  - migration 2026_12_14_000010 applies them to an existing database, but only
 *    to fields still holding the original seed text (admin edits are never
 *    overwritten).
 *
 * steps:        one per line, "Short title: one sentence"
 * requirements: one per line
 */
return [
    // ------------------------------------------------------------------ KRA
    'kra-returns-filing' => [
        'h1' => 'KRA Returns Filing in Nairobi, Done for You the Same Day',
        'meta_title' => 'KRA Returns Filing in Nairobi: Same Day, From KES 500',
        'meta_description' => 'KRA returns filing for employees, nil returns and small businesses in Nairobi and across Kenya. Send your P9 on WhatsApp, pay by M-Pesa, get your iTax receipt.',
        'steps' => "Send your details: Share your KRA PIN and P9 form on WhatsApp. No iTax password? We help you reset it.\nWe check and prepare: We confirm your income, PAYE and reliefs match your P9 before anything is submitted.\nPay a fixed fee: Pay by M-Pesa once we confirm what type of return you need.\nGet your receipt: We file on iTax and send you the e-Return acknowledgement receipt, usually the same day.",
        'requirements' => "Your KRA PIN (or your ID number if you have forgotten it)\nAccess to the email address on your iTax account, or we help you change it\nP9 form from each employer you worked for during the year\nDetails of any other income: rent, business or freelance work\nInsurance or mortgage certificates if you want to claim relief",
        'body' => <<<'HTML'
<p>Our <strong>KRA returns filing</strong> service takes iTax off your hands. Send your KRA PIN and P9 form on WhatsApp, pay a fixed fee by M-Pesa, and we file your annual income tax return and send you the acknowledgement receipt, usually the same day. We are based in Nairobi and file returns for clients across Kenya without anyone needing to visit an office or a cyber.</p>
<h2>Who has to file KRA returns</h2>
<p>Every person with a KRA PIN is expected to file an income tax return each year, even if they earned nothing. The deadline for individuals is <strong>30 June</strong>, covering income for the previous January to December.</p>
<ul>
<li><strong>Employees</strong> file using the P9 form from their employer. If you changed jobs during the year, you need a P9 from each employer.</li>
<li><strong>Students and people without income</strong> file a nil return. It takes minutes, but skipping it still attracts a penalty.</li>
<li><strong>Freelancers, landlords and sole traders</strong> declare their business or rental income alongside any employment income.</li>
</ul>
<h2>What happens if you file late</h2>
<p>KRA charges individuals a late filing penalty of 5% of the tax due or KES 2,000, whichever is higher. A nil return filed late still attracts the KES 2,000 minimum. Unpaid tax also gathers interest of 1% per month. Check exactly what you owe with our free <a href="/tools/kra-penalty-calculator">KRA penalty calculator</a>, which also shows what the 2026 tax amnesty can wipe off.</p>
<h2>Why people use a filing service</h2>
<p>Most mistakes we fix come from the same places: a P9 that does not match what the employer declared, a second job left out, reliefs claimed twice, or an iTax account locked to an old email address. A wrong return can leave you with a tax demand months later. We check your figures before submitting, so the return you file is the return you meant to file.</p>
<h2>Returns we handle</h2>
<ul>
<li>Employment income returns (ITR for individuals) using your P9</li>
<li>Nil returns for students, the unemployed and dormant PINs</li>
<li>Returns with more than one employer, pension or rental income</li>
<li>Late and backlog returns for previous years</li>
<li>Amended returns when an earlier one was filed wrongly</li>
</ul>
<p>Prefer to do it yourself? Our step-by-step guide on <a href="/guides/how-to-file-nil-returns-on-itax">how to file nil returns on iTax</a> walks you through it.</p>
<h2>Your details stay private</h2>
<p>We use your PIN, password and documents only to file your return. We recommend changing your iTax password after we finish, and we never keep it.</p>
<p><em>AlbaTech Solutions is an independent service provider, not KRA. We prepare and submit returns on your behalf through iTax. Any tax due is paid directly to KRA.</em></p>
HTML,
    ],

    'kra-pin-registration' => [
        'h1' => 'KRA PIN Registration Online: Get Your KRA PIN Certificate Today',
        'meta_title' => 'KRA PIN Registration Online in Kenya: Same Day Help',
        'meta_description' => 'KRA PIN registration for individuals and businesses in Kenya, plus lost PIN certificates and iTax password resets. Send your ID details on WhatsApp, same day.',
        'steps' => "Send your details: Share your ID number, date of birth, email and phone number on WhatsApp.\nWe fill the iTax form: We register you with the right tax obligations, so you do not file for taxes you do not owe.\nPay a fixed fee: Pay our service fee by M-Pesa. KRA itself does not charge for a PIN.\nReceive your certificate: Your KRA PIN certificate is emailed by iTax and we send you a copy on WhatsApp.",
        'requirements' => "Kenyan national ID (or alien ID for foreign residents)\nAn email address you can open, since iTax sends the certificate and password there\nYour phone number\nIf employed: your employer's KRA PIN\nFor a company or partnership PIN: the registration certificate and the owners' or directors' PINs",
        'body' => <<<'HTML'
<p>Need a KRA PIN for a job, a bank account, a SIM upgrade, a car logbook or a tender? Our <strong>KRA PIN registration</strong> service completes the iTax application for you. Send your ID details on WhatsApp and get your KRA PIN certificate, usually the same day, wherever you are in Kenya.</p>
<h2>What a KRA PIN is used for</h2>
<p>The KRA PIN is your Personal Identification Number with the Kenya Revenue Authority. You need one to be employed, open most bank accounts, register a business, transfer land or a vehicle, apply for HELB and other government services, and to file your annual tax return.</p>
<h2>KRA PIN registration services we offer</h2>
<ul>
<li><strong>New individual KRA PIN</strong> for Kenyan citizens and foreign residents</li>
<li><strong>KRA PIN for a company or partnership</strong>, including the right tax obligations (VAT, turnover tax, PAYE). A sole proprietor uses their own personal PIN, so we add the business obligations to it instead</li>
<li><strong>Lost KRA PIN certificate</strong>: we retrieve and reprint it</li>
<li><strong>iTax password reset</strong> and updating the email address on your account</li>
<li><strong>KRA PIN checker</strong>: confirm a PIN belongs to the right person before you sign a contract</li>
</ul>
<h2>Why registering correctly matters</h2>
<p>When you register, iTax asks which tax obligations to add. Picking the wrong ones, for example VAT or turnover tax when you are only employed, means KRA expects returns for taxes you do not owe, and penalties follow when they are not filed. We register you with only the obligations that fit your situation.</p>
<h2>Is KRA PIN registration free?</h2>
<p>Yes. KRA does not charge for a PIN and you can apply yourself on iTax. Our fee is for doing it for you: no cyber queue, no locked account from a wrong email, and someone to call if anything goes wrong. Residents get their PIN certificate as soon as the online form is approved.</p>
<h2>After you get your PIN</h2>
<p>Every PIN holder must file a return by 30 June each year, even with no income. When the time comes, our <a href="/services/kra-returns-filing">KRA returns filing</a> service does it for you. Starting a business? See our <a href="/services/business-name-registration-kenya">business name registration</a> service.</p>
<p><em>AlbaTech Solutions is an independent service provider, not KRA.</em></p>
HTML,
    ],

    'etims-registration' => [
        'h1' => 'eTIMS Registration in Kenya: Onboarded and Invoicing in 1 to 3 Days',
        'meta_title' => 'eTIMS Registration in Kenya: Setup and Training, KES 2,500',
        'meta_description' => 'eTIMS registration for Kenyan businesses, VAT and non-VAT. We onboard you on KRA eTIMS, pick the right option and train you to issue valid tax invoices.',
        'steps' => "Tell us how you sell: Goods or services, VAT or not, and how many invoices you issue in a month.\nWe pick the right eTIMS option: eTIMS Lite, the online portal, eTIMS Client or a system integration.\nWe onboard you: We complete the eTIMS registration on your KRA account and set up your items and customers.\nFirst invoices together: We issue your first invoices with you and train you or your staff.",
        'requirements' => "Your business KRA PIN and iTax password\nYour business name or company registration details\nA list of the main products or services you sell, with prices\nThe phone or computer you will invoice from\nFor integration: access to your POS, billing or accounting system",
        'body' => <<<'HTML'
<p>KRA requires every business to issue electronic tax invoices through the Electronic Tax Invoice Management System. Our <strong>eTIMS registration</strong> service onboards your business, picks the eTIMS option that fits how you sell, and trains you to issue valid invoices, usually within one to three days.</p>
<h2>Who needs eTIMS</h2>
<p>All businesses, including those not registered for VAT, must issue electronic tax invoices under Section 23A of the Tax Procedures Act. This covers shops, contractors, consultants, landlords, transporters and suppliers of every size.</p>
<h2>Why buyers keep asking for eTIMS invoices</h2>
<p>A business can only claim an expense against its tax when it is supported by a valid electronic tax invoice. That is why companies, NGOs and government offices now ask suppliers for eTIMS invoices before paying. Without eTIMS, you risk losing those customers or waiting longer to be paid.</p>
<h2>Which eTIMS option is right for you</h2>
<ul>
<li><strong>eTIMS Lite</strong> on eCitizen, the USSD code *222# or the mobile app: for individuals and small non-VAT businesses with few invoices</li>
<li><strong>eTIMS Online Portal</strong>: for businesses that supply services</li>
<li><strong>eTIMS Client</strong>: for traders selling goods, and it keeps invoicing even when the internet drops</li>
<li><strong>System integration (OSCU or VSCU)</strong>: for businesses that already invoice from a POS, ERP or billing system</li>
</ul>
<p>Choosing wrongly means extra work every day, or a setup you outgrow in a month. We look at how you sell and recommend the simplest option that will still work as you grow.</p>
<h2>What our eTIMS setup includes</h2>
<ul>
<li>eTIMS onboarding on your KRA account</li>
<li>Setting up your items, prices and regular customers</li>
<li>Issuing your first invoices together</li>
<li>Training for you or your staff, plus a short how-to on WhatsApp</li>
<li>Connecting eTIMS to your POS or billing system where needed</li>
</ul>
<p>Want the details first? Read our <a href="/guides/etims-registration-kenya-guide">eTIMS registration guide</a>, or work out VAT and withholding on an invoice with the free <a href="/tools/vat-calculator">VAT calculator</a>. Businesses using our <a href="/services/pos-system-kenya">POS system</a> can have eTIMS built into every receipt.</p>
<p><em>AlbaTech Solutions is an independent service provider, not KRA.</em></p>
HTML,
    ],

    // -------------------------------------------------------------- Systems
    'pos-system-kenya' => [
        'h1' => 'POS System in Kenya with M-Pesa, Stock Control and eTIMS',
        'meta_title' => 'POS System in Kenya with M-Pesa: Shops, Restaurants, Hotels',
        'meta_description' => 'POS system in Kenya for shops, restaurants and hotels: cash and M-Pesa split payments, staff PINs, shift reports, stock control and eTIMS-ready receipts.',
        'steps' => "Book a demo: See a working POS with your own products or menu, on WhatsApp video or at your premises in Nairobi.\nWe set it up: We load your products, prices, staff and payment methods, and connect your receipt printer.\nTrain your team: Cashiers, waiters and managers each learn their part in a short session.\nGo live with support: We are on hand for the first days of trading and after.",
        'requirements' => "Your product list or menu with prices (a spreadsheet or photos is fine)\nYour staff names and who can give discounts or voids\nYour M-Pesa till or paybill number\nA computer, tablet or Android phone to run the POS\nA thermal receipt printer (we can advise on one)",
        'body' => <<<'HTML'
<p>A <strong>POS system in Kenya</strong> has to handle how customers really pay, part cash, part M-Pesa, sometimes card, and still balance at the end of every shift. Ours is built by people who have run hotel IT in Nairobi, so shift reports, voids and night audit work the way managers need them to.</p>
<h2>Who our POS is for</h2>
<ul>
<li><strong>Retail shops and minimarts</strong> that need fast checkout and accurate stock</li>
<li><strong>Restaurants, cafes and bars</strong> with tables, kitchen and bar tickets, and waiter accounts</li>
<li><strong>Hotels</strong> with several outlets, room charges and a night audit</li>
<li><strong>Distributors and wholesalers</strong> selling on credit to regular customers</li>
</ul>
<h2>Control every shilling</h2>
<ul>
<li>Each staff member logs in with a PIN, so every sale, discount and void is traceable</li>
<li>Shift close shows expected against actual cash and M-Pesa for every cashier</li>
<li>Managers approve discounts and voids, and see who asked for them</li>
<li>Daily, weekly and monthly sales reports by product, staff member and payment type</li>
</ul>
<h2>M-Pesa payments that match up</h2>
<p>Customers can pay part in cash and part by M-Pesa on one bill. Every payment is recorded against the sale and the shift, so the end-of-day count is a check, not an investigation.</p>
<h2>Stock that stays accurate</h2>
<p>Every sale deducts stock automatically. Receive deliveries, transfer between stores and get alerts before you run out. Restaurants can track ingredients against recipes, so you see what each plate really costs.</p>
<h2>Works on the devices you already have</h2>
<p>The POS runs in the browser on a computer, tablet or Android phone, so you do not need to buy a special terminal to start. Add a thermal receipt printer, and a barcode scanner or cash drawer if you want them. We advise on what to buy, set it all up and make sure receipts print correctly before your first customer.</p>
<h2>eTIMS ready</h2>
<p>Receipts are structured for KRA eTIMS and reports export cleanly for your accountant. Not on eTIMS yet? Our <a href="/services/etims-registration">eTIMS registration</a> service sets it up.</p>
<h2>POS system price in Kenya</h2>
<p>Setup starts at KES 60,000, depending on the number of outlets, staff and the hardware you already have. You get a fixed quote in writing before we begin, and most businesses go live in two to three weeks, including training.</p>
HTML,
    ],

    'booking-system-kenya' => [
        'h1' => 'Online Booking System in Kenya with M-Pesa Deposits',
        'meta_title' => 'Online Booking System in Kenya with M-Pesa Deposits',
        'meta_description' => 'Online booking system for Kenyan businesses: live availability, M-Pesa deposits, WhatsApp and SMS reminders, staff calendars. Car hire, salons, clinics, stays.',
        'steps' => "See a demo: We show you a working booking system on a short WhatsApp video call.\nAgree your rules: Services, prices, staff or vehicles, deposit amounts and cancellation policy.\nWe build and test it: You approve everything on a preview link before customers see it.\nLaunch and share: Your booking link goes on your website, Google profile, Instagram and WhatsApp.",
        'requirements' => "Your services, vehicles or rooms, with prices and durations\nYour opening hours and staff schedule\nYour M-Pesa till or paybill number for deposits\nYour logo and a few good photos\nYour cancellation and refund rules",
        'body' => <<<'HTML'
<p>A <strong>booking system in Kenya</strong> should work the way your customers already do: on their phone, paying with M-Pesa, confirmed on WhatsApp. Ours lets customers pick a service, vehicle or room, see real availability, pay a deposit and get an instant confirmation, while you see the whole day in one dashboard.</p>
<h2>Who it is for</h2>
<ul>
<li>Car hire companies managing a fleet and pick-up locations</li>
<li>Salons, barbers and spas with several staff</li>
<li>Clinics, dentists and therapists with appointment slots</li>
<li>Guest houses, Airbnbs, campsites and tour operators</li>
<li>Studios, gyms, event venues and driving schools</li>
</ul>
<h2>Why M-Pesa deposits matter</h2>
<p>No-shows cost Kenyan service businesses real money. Taking a small M-Pesa deposit at booking, plus an automatic reminder the day before, cuts empty slots sharply. The payment is confirmed automatically through STK Push, so nobody has to scroll through M-Pesa messages to check who paid.</p>
<h2>What the booking system includes</h2>
<ul>
<li>Live availability, so two customers can never book the same slot or car</li>
<li>Deposits or full payment by M-Pesa, with card payments for diaspora and tourists</li>
<li>Confirmations and reminders by WhatsApp or SMS</li>
<li>Calendars for each staff member, room or vehicle</li>
<li>A dashboard for today's bookings, plus reports on revenue and no-shows</li>
</ul>
<h2>Your own booking page, not a marketplace</h2>
<p>Customers book on a page with your name, your prices and your photos, not on a directory that lists your competitors next to you. Share the link on Instagram, WhatsApp and your Google Business Profile, or add it to your existing website. You keep every customer's details for repeat bookings and offers.</p>
<h2>Built on real projects</h2>
<p>We built the booking platform behind <a href="/work/big-kahuna-car-hire">Big Kahuna Car Hire</a> in Nairobi, with fleet browsing, online booking, M-Pesa and card payments and an operations admin. Your system is configured around your own services, prices and rules.</p>
<h2>Booking system price and timeline</h2>
<p>Booking systems start at KES 80,000 and most go live in two to four weeks. Request a demo on WhatsApp, agree what your business needs, and get a fixed quote before any work begins.</p>
HTML,
    ],

    // ------------------------------------------------------------- Websites
    'website-design-kenya' => [
        'h1' => 'Website Design in Kenya for Small Businesses, Live in 7 to 10 Days',
        'meta_title' => 'Website Design in Kenya: Business Websites from KES 35,000',
        'meta_description' => 'Website design in Kenya for SMEs by a Nairobi web design company: fast, mobile-first, found on Google, WhatsApp built in. Live in 7–10 days from KES 35,000.',
        'steps' => "Free consultation: Tell us about your business on WhatsApp and get a fixed quote, usually the same day.\nContent and design: We plan your pages around what customers search for and design them mobile-first.\nPreview and approve: You review the site on a private link and request changes before launch.\nLaunch and get found: We connect your domain, set up Google Search Console and hand over all logins.",
        'requirements' => "Your logo (or we can recommend a designer)\nPhotos of your work, products or premises\nA short description of your services and prices\nYour domain name, or we register a .co.ke for you\nYour WhatsApp business number",
        'body' => <<<'HTML'
<p>Good <strong>website design in Kenya</strong> is not about fancy animations. It is about a site that loads quickly on a phone, shows up when people search for what you do, and makes it effortless to call or WhatsApp you. We are a Nairobi web design company building exactly that for small businesses across Kenya.</p>
<h2>Built for how Kenyans actually browse</h2>
<p>Most of your visitors arrive on a mobile phone, often on limited data. We design mobile-first, compress every image to the modern WebP format and keep pages light, so they open in about two seconds on Safaricom or Airtel data. Every page has a WhatsApp button, because that is where Kenyan customers prefer to talk.</p>
<h2>Found on Google</h2>
<p>Each site ships with the SEO basics done properly: one clear search phrase per page, unique page titles and descriptions, clean URLs, an XML sitemap, structured data that tells Google your business name, location and services, and fast Core Web Vitals. We can also set up your Google Business Profile so you appear on Google Maps when people search near you.</p>
<h2>What is included</h2>
<ul>
<li>Up to six pages written around the searches your customers make</li>
<li>WhatsApp click-to-chat on every page</li>
<li>A contact form that lands in your email and your admin inbox</li>
<li>An easy admin area to update text, prices and photos yourself</li>
<li>SSL certificate, sitemap and Google Search Console setup</li>
<li>30 days of free fixes after launch</li>
</ul>
<h2>How much does website design cost in Kenya?</h2>
<p>Our business websites start at KES 35,000, landing pages at KES 15,000 and online shops with M-Pesa checkout at KES 65,000. Hosting and a .co.ke domain are a separate yearly cost. For an instant estimate based on what you need, try our free <a href="/tools/website-cost-calculator">website cost calculator</a>, or read our guide to <a href="/guides/cost-of-a-website-in-kenya">the cost of a website in Kenya</a>.</p>
<h2>How long it takes</h2>
<p>Most business websites go live in 7 to 10 working days after we receive your content. You see a private preview link as we build, approve each stage, and pay in milestones by M-Pesa or bank transfer. After launch you own your domain, your content and every login.</p>
<h2>Need more than a website?</h2>
<p>Sell online with an <a href="/services/ecommerce-website-kenya">ecommerce website with M-Pesa</a>, or take appointments and deposits with a <a href="/services/booking-system-kenya">booking system</a>.</p>
HTML,
    ],

    // ------------------------------------------------- Batch 2 (migration 000011)
    'rental-management-system-kenya' => [
        'h1' => 'Rental Management System in Kenya: M-Pesa Rent Matched to Every Unit',
        'steps' => "Book a demo: See the system running with sample properties on a short WhatsApp video call.\nSend your records: Your properties, units, tenants, rents and current balances, in a spreadsheet or even a notebook photo.\nWe load and connect: We import everything, connect your M-Pesa Paybill and set up receipts and reminders.\nCollect from day one: Tenants pay with their unit number and you see who has paid in real time.",
        'requirements' => "A list of your properties and units with monthly rent\nTenant names and phone numbers\nOpening balances: arrears, deposits and any prepaid rent\nYour M-Pesa Paybill number (or we help you apply for one)\nWater rates per unit, if you bill water",
        'body' => <<<'HTML'
<p>Our <strong>rental management system in Kenya</strong> ends the month-end chase. Tenants pay rent to your M-Pesa Paybill using their unit number as the account number. The system matches each payment to the right unit, sends the tenant a receipt, and shows you exactly who has paid, who has paid part, and who has not paid at all.</p>
<h2>The problems it solves</h2>
<ul>
<li>Matching dozens of M-Pesa messages to tenants by hand every month</li>
<li>Losing track of who owes what after partial payments</li>
<li>Water bills worked out on paper and disputed later</li>
<li>Tenants insisting they paid when they did not, with no record to check</li>
<li>Caretakers collecting cash that never makes it to the books</li>
</ul>
<h2>How M-Pesa rent matching works</h2>
<p>Each unit has a short code, for example <em>A4</em> or <em>BLK2-7</em>. Tenants enter it as the account number when paying to your Paybill. The payment lands in the system within seconds, is allocated to that unit, and the tenant gets a receipt by SMS or WhatsApp. Wrong or missing account numbers are flagged so you can allocate them in one click.</p>
<h2>Everything in one dashboard</h2>
<ul>
<li>Collections, arrears and occupancy for every property at a glance</li>
<li>A full ledger per tenant: rent, water, service charge, deposits and payments</li>
<li>Water meter readings turned into bills automatically</li>
<li>Reminders before the due date and polite follow-ups when rent is late</li>
<li>Move-in and move-out with deposit refunds and deductions recorded</li>
<li>Monthly statements for property owners, exported in one click</li>
</ul>
<h2>Ready for your rental income tax</h2>
<p>Resident landlords earning between KES 288,000 and KES 15 million a year from residential property pay Monthly Rental Income tax of 7.5% on gross rent, filed by the 20th of the following month. Because every shilling of rent is already recorded per month, the figure you declare to KRA is ready when you need it.</p>
<h2>Who it is for</h2>
<p>Landlords, property agents and caretakers managing anywhere from 5 to 500 units, from a single block in Kasarani to several estates across Nairobi, Kiambu and beyond. Agents can manage many owners and send each one their own statement.</p>
<h2>Simple monthly pricing</h2>
<p>Plans start at KES 2,500 per month depending on the number of units, with setup and data import included. Most landlords are running within a week, starting with accurate balances on day one.</p>
HTML,
    ],

    'business-name-registration-kenya' => [
        'h1' => 'Business Name Registration in Kenya, Done Online in 2 to 5 Days',
        'meta_title' => 'Business Name Registration in Kenya: Done Online for You',
        'meta_description' => 'Business name registration in Kenya through BRS on eCitizen: name checks, application and certificate. Fixed service fee, KES 950 government fee at cost.',
        'features' => "Name checks before we apply\nBRS application on eCitizen\nCertificate of registration sent to you\nKRA tax obligations added to your PIN\nAdvice on permits and eTIMS",
        'steps' => "Send your details: Your ID, KRA PIN, a passport photo and three to five name ideas on WhatsApp.\nWe check the names: We screen your ideas against existing names and words BRS restricts, so the application is not rejected.\nWe apply on eCitizen: We complete the BRS application and you pay the government fee at cost.\nReceive your certificate: Your certificate of registration is sent to you by email and WhatsApp.",
        'requirements' => "National ID or passport of each owner\nKRA PIN of each owner\nA passport-size photo of each owner (a clear phone photo works)\nThree to five possible business names\nWhat the business does and where it operates (county, town, building)",
        'body' => <<<'HTML'
<p>Our <strong>business name registration in Kenya</strong> service handles the Business Registration Service (BRS) application on eCitizen from start to finish, so you do not have to visit Huduma Centre or a cyber. Send your details on WhatsApp and receive your certificate of registration, usually within two to five working days.</p>
<h2>What business name registration gives you</h2>
<p>A registered business name lets you trade under a name other than your own, open a business bank account or M-Pesa till, apply for a county permit, supply companies and government, and look established to customers. It suits sole traders and small partnerships starting out.</p>
<h2>How it works with BRS today</h2>
<p>Registration is fully online through BRS on eCitizen. You propose your preferred names in the application itself and BRS approves one. The government fee on the BRS schedule is KES 950 to register a business name, paid at cost. The most common reasons applications come back are names too close to an existing business, restricted words such as "Kenya", "Bank" or "Trust", and typing errors in ID numbers. We check all three before submitting.</p>
<h2>Business name or limited company?</h2>
<ul>
<li><strong>Business name</strong>: cheaper and simpler. The owner and the business are legally the same, so you are personally responsible for its debts.</li>
<li><strong>Private limited company</strong>: a separate legal person that protects your personal assets, takes investors more easily and looks stronger in tenders, but costs more and needs annual returns.</li>
</ul>
<p>Many Kenyan businesses start as a business name and become a limited company later. Not sure which fits? Ask us and we will explain plainly.</p>
<h2>After registration</h2>
<ul>
<li><strong>KRA PIN</strong>: a sole proprietor uses their own personal PIN, and the business tax obligations are added to it. Partnerships register their own PIN. See our <a href="/services/kra-pin-registration">KRA PIN registration</a> service.</li>
<li><strong>eTIMS</strong>: every business must issue electronic tax invoices. Our <a href="/services/etims-registration">eTIMS registration</a> service sets it up.</li>
<li><strong>County permit</strong>: most physical businesses need a Single Business Permit from their county.</li>
<li><strong>Get found online</strong>: a simple website and a Google Business Profile, or everything at once with our <a href="/services/start-a-business-in-kenya">Launch Kit</a>.</li>
</ul>
<p>Prefer to do it yourself? Follow our step-by-step guide on <a href="/guides/how-to-register-a-business-name-in-kenya">how to register a business name in Kenya</a>.</p>
<p><em>Our service fee is fixed and government fees are charged at cost. AlbaTech Solutions is an independent service provider, not BRS.</em></p>
HTML,
    ],

    'ecitizen-services' => [
        'h1' => 'eCitizen Services Help: Good Conduct, SHA, NTSA and More, Done for You',
        'steps' => "Tell us the service: Send the application you need and your details on WhatsApp.\nWe confirm the cost: Our small service fee plus any government fee, shown before you pay.\nWe apply for you: We complete the application on eCitizen or the right portal, correctly the first time.\nGet your confirmation: We send the receipt, certificate or next steps, such as where to give fingerprints.",
        'requirements' => "Your national ID number and date of birth\nAccess to the phone number and email on your eCitizen account\nThe documents the service asks for (we tell you exactly which)\nFor good conduct: time to visit a DCI office or Huduma Centre for fingerprints",
        'body' => <<<'HTML'
<p>Our <strong>eCitizen services</strong> help covers the government applications people most often get stuck on. Send your details on WhatsApp, pay a small fee by M-Pesa, and we complete the application on eCitizen and send you the confirmation, usually the same day. We are based in Nairobi and help clients across Kenya and in the diaspora.</p>
<h2>Applications we handle</h2>
<ul>
<li><strong>Certificate of good conduct</strong> (police clearance certificate) from the DCI</li>
<li><strong>SHA registration</strong>, adding dependants and updating your details</li>
<li><strong>NTSA services</strong>: driving licence renewal, logbook transfer and vehicle searches</li>
<li><strong>HELB</strong> applications and loan statements</li>
<li><strong>eCitizen account problems</strong>: locked accounts, lost passwords and changed phone numbers</li>
</ul>
<h2>Certificate of good conduct</h2>
<p>The application and payment happen on eCitizen. The government fee shown on eCitizen is KES 1,050. After paying, you still visit a DCI office or Huduma Centre in person to have your fingerprints taken, because nobody can do that part for you. We fill the application correctly, print your form and tell you where to go.</p>
<h2>Help for Kenyans abroad</h2>
<p>Many eCitizen services can be done from outside Kenya. For a certificate of good conduct, the DCI lets Kenyans in the diaspora apply on eCitizen and have their fingerprints taken abroad, which are then sent to Kenya through official channels. We handle the online part, tell you exactly what to take to the embassy or police station, and follow up until the certificate is ready to download.</p>
<h2>Why people ask for help</h2>
<p>eCitizen is quick when everything goes right. When it does not, a payment that does not reflect, an account tied to an old phone number or a form rejected for a small mistake can cost days. We know where these applications go wrong and fix them before they do.</p>
<h2>Your details stay private</h2>
<p>We use your details only for the application you asked for. We recommend changing your eCitizen password once we finish.</p>
<p>Need a KRA service instead? See <a href="/services/kra-pin-registration">KRA PIN registration</a> and <a href="/services/kra-returns-filing">KRA returns filing</a>.</p>
<p><em>Government fees, where they apply, are paid at cost. AlbaTech Solutions is an independent service provider, not a government office.</em></p>
HTML,
    ],

    'ecommerce-website-kenya' => [
        'h1' => 'Ecommerce Website in Kenya with M-Pesa Checkout',
        'meta_description' => 'Ecommerce website in Kenya with M-Pesa STK Push checkout, card payments, delivery fees and WhatsApp order alerts. Shops live in 2–3 weeks from KES 65,000.',
        'steps' => "Plan your shop: Tell us what you sell, how you deliver and how customers pay.\nWe build and load: We design the shop, load your products and connect M-Pesa checkout.\nTest real orders: We place test orders with you, from checkout to the WhatsApp alert.\nLaunch and train: We hand over and show you how to add products and manage orders.",
        'requirements' => "Your product list with prices (a spreadsheet is ideal)\nGood product photos\nYour M-Pesa Till or Paybill number\nYour delivery areas and fees\nYour logo and a domain, or we register a .co.ke for you",
        'body' => <<<'HTML'
<p>An <strong>ecommerce website in Kenya</strong> only works if paying is as easy as sending money to a friend. Our online shops use M-Pesa STK Push: the customer enters their phone number, gets a prompt on their phone, types their PIN, and the order is confirmed automatically, with an alert sent straight to your WhatsApp.</p>
<h2>Stop taking orders in your DMs</h2>
<p>Selling only through Instagram, TikTok and WhatsApp means answering "how much?" all day, chasing M-Pesa screenshots and losing track of stock. A proper shop lists every product with prices and photos, collects delivery details, confirms payment, and sends you the complete order.</p>
<h2>Features that matter for Kenyan sellers</h2>
<ul>
<li>M-Pesa Till or Paybill checkout with automatic payment confirmation</li>
<li>Optional card payments for diaspora and international customers</li>
<li>Delivery zones with different fees for Nairobi, upcountry and pick-up points</li>
<li>Stock tracking with low-stock alerts</li>
<li>Discount codes, sales reports and customer lists for repeat orders</li>
<li>Order alerts on WhatsApp and email, plus an order dashboard on your phone</li>
</ul>
<h2>Product pages that rank on Google</h2>
<p>Each product gets its own search-friendly page with structured data, so Google can show your price and availability in results. Images are compressed automatically when you upload them, keeping the shop fast even with hundreds of products on mobile data.</p>
<h2>Your own shop, not a marketplace</h2>
<p>On a marketplace your product sits next to a competitor's, and the platform owns the customer. On your own shop you set the prices, keep the customer details and the whole sale, and build a brand people come back to.</p>
<h2>Ecommerce website price in Kenya</h2>
<p>Online shops start at KES 65,000 and most launch in two to three weeks, depending on how many products need loading. Get an instant estimate with our free <a href="/tools/website-cost-calculator">website cost calculator</a>, or check what your customers pay to send money with the <a href="/tools/mpesa-charges">M-Pesa charges calculator</a>. Only need a brochure site? See <a href="/services/website-design-kenya">website design in Kenya</a>.</p>
HTML,
    ],

    // ------------------------------------------------- Batch 3 (migration 000012)
    'landing-page-design-kenya' => [
        'h1' => 'Landing Page Design in Kenya That Turns Ad Clicks Into WhatsApp Leads',
        'steps' => "Share your offer: Tell us what you are promoting, who it is for and where the traffic will come from.\nWe write and design: A clear headline, proof and one call to action, designed mobile-first.\nConnect tracking: WhatsApp click-to-chat, a short lead form and the Meta Pixel or Google tag.\nLaunch and measure: The page goes live and you see which ads bring real enquiries.",
        'requirements' => "What you are promoting and the price or offer\nYour logo and a few good photos or a short video\nYour WhatsApp business number\nAccess to your Facebook or Google Ads account, if you run ads\nA domain or subdomain, or we set one up",
        'body' => <<<'HTML'
<p>Our <strong>landing page design in Kenya</strong> service gives you one sharp page with one job: turning visitors from your ads, posters and social posts into WhatsApp chats and calls. No menus to get lost in and no slow sliders, just a clear offer, proof that you deliver, and a button.</p>
<h2>When a landing page beats a full website</h2>
<p>If you are running Facebook, Instagram, TikTok or Google ads, sending that traffic to a busy homepage wastes money. Visitors land, look around and leave. A landing page keeps attention on a single offer, so more of the people you paid to reach actually get in touch.</p>
<ul>
<li>Launching a new product or service</li>
<li>Promoting an event, open day, intake or seasonal offer</li>
<li>Running paid ads and wanting to know which ones work</li>
<li>Testing a business idea before investing in a full website</li>
</ul>
<h2>What makes a landing page convert</h2>
<ul>
<li><strong>One message</strong>: a headline that says what you offer and who it is for in a few seconds</li>
<li><strong>Proof</strong>: photos of real work, client reviews, numbers that matter</li>
<li><strong>One action</strong>: a WhatsApp button and a short form, repeated down the page</li>
<li><strong>Speed</strong>: built to load in about two seconds on Safaricom and Airtel data, because a slow page loses most visitors before it appears</li>
</ul>
<h2>What you get</h2>
<p>We write the headline and structure with you, design the page mobile-first, connect WhatsApp click-to-chat and a lead form that lands in your email and admin inbox, and set up the Meta Pixel and Google tag so you can see which ads bring enquiries. Need more pages later? A landing page can grow into a full <a href="/services/website-design-kenya">business website</a>.</p>
<h2>Timeline and price</h2>
<p>Most landing pages go live in 3 to 5 working days once we have your logo, photos and offer. Prices start at KES 15,000 and are confirmed in writing before we begin. Get an instant estimate with the free <a href="/tools/website-cost-calculator">website cost calculator</a>.</p>
HTML,
    ],

    'website-redesign-kenya' => [
        'h1' => 'Website Redesign in Kenya: Faster, Found on Google, Bringing Enquiries',
        'steps' => "Send your link: Share your website address on WhatsApp.\nFree audit: Within a day you get the top problems with speed, Google visibility and enquiries, plus a fixed quote.\nRedesign on a preview: We rebuild the site on a private link, keeping your best content, and you approve it.\nSwitch over safely: Old links are redirected, the new sitemap goes to Google and your email keeps working.",
        'requirements' => "Your current website address\nLogin details for your hosting or domain (or we help you find them)\nAny new photos, prices or services you want added\nAccess to Google Search Console, if you have it",
        'body' => <<<'HTML'
<p>A <strong>website redesign in Kenya</strong> starts with one question: why is your current site not bringing enquiries? We run a free audit covering speed on mobile data, Google visibility and how easy it is to contact you, then fix what actually matters rather than just changing the colours.</p>
<h2>Signs your website needs a redesign</h2>
<ul>
<li>Pages take 8 to 10 seconds to load on a phone</li>
<li>It looks broken or tiny on mobile</li>
<li>Google shows a "Not secure" warning</li>
<li>An old WordPress theme full of plugins you are afraid to update</li>
<li>No WhatsApp button, or a contact form that never delivers</li>
<li>You do not appear on Google even when people search your business name</li>
</ul>
<h2>Keep your Google rankings</h2>
<p>Redesigns hurt rankings when old links break. We map every old URL to its new page with permanent redirects, keep your domain and email working, and submit the new sitemap to Google Search Console. Pages that already rank keep their content and their address wherever possible.</p>
<h2>What changes</h2>
<ul>
<li>Mobile-first design that loads in about two seconds</li>
<li>Images converted to WebP and pages kept under 1 MB</li>
<li>Proper page titles, descriptions and structured data for Google</li>
<li>WhatsApp click-to-chat and enquiry forms that reach you</li>
<li>An easy admin so you can update text and prices yourself</li>
</ul>
<h2>Who we redesign for</h2>
<p>Schools, clinics, hotels, NGOs, contractors and shops whose website was built years ago and quietly stopped working for them. Often the business has grown and the website still shows old prices, old photos and a phone number nobody answers. We bring it back in line with how you work today.</p>
<h2>Price and timeline</h2>
<p>Redesigns start at KES 25,000 depending on the number of pages and what needs fixing. Most take one to two weeks, and you approve everything on a preview link before it goes live. Send the link on WhatsApp for the free audit first. Starting fresh instead? See <a href="/services/website-design-kenya">website design in Kenya</a>.</p>
HTML,
    ],

    'custom-software-kenya' => [
        'h1' => 'Custom Software in Kenya, Built Around How Your Business Works',
        'steps' => "Map the process: On a call or at your office, we walk through how the work flows today and where time is lost.\nAgree stage one: We pick the one process that wastes the most time and send a fixed quote for it.\nBuild and test: You see progress on a preview link every week and your team tries it early.\nGo live and grow: Your team uses stage one within weeks, and more modules follow only if they pay off.",
        'requirements' => "The spreadsheets, forms or notebooks you use today\nWho does each step and who approves what\nThe reports you wish you had\nAny systems it must connect to: M-Pesa, eTIMS, SMS, email\nOne person on your side who can answer questions",
        'body' => <<<'HTML'
<p>Sometimes no ready-made app fits. Our <strong>custom software in Kenya</strong> service turns the spreadsheets, notebooks and WhatsApp groups your team juggles into one simple web system that works on any phone or computer, with M-Pesa, WhatsApp and reports built in.</p>
<h2>Typical projects</h2>
<ul>
<li>Order, dispatch and delivery tracking for distributors</li>
<li>Member contributions, loans and statements for chamas and SACCOs</li>
<li>Approval workflows for purchases, leave and expenses</li>
<li>Client, job and technician tracking for service teams</li>
<li>Gate passes, visitor logs and asset registers for hotels and offices</li>
<li>Student, fee and timetable systems for schools</li>
</ul>
<h2>Why custom instead of off the shelf</h2>
<p>Foreign software often assumes card payments, US tax rules and a desk-bound team. Kenyan businesses run on M-Pesa, eTIMS, WhatsApp and staff in the field on mobile data. A system built around your own process means your team stops working around the software and starts saving time.</p>
<h2>How we keep it affordable</h2>
<p>We do not quote for a giant system up front. We start with the one process that wastes the most time, build that first, and get your team using it within weeks. Further modules are added in stages, so you only pay for what proves useful, and you own the code and the data.</p>
<h2>Built to last</h2>
<p>Every system has staff logins with roles and permissions, an audit trail of who changed what, daily backups and exports to Excel. We have built multi-branch systems for hotels, schools, landlords and car hire firms, so we plan for growth from day one.</p>
<h2>Integrations that matter in Kenya</h2>
<p>We connect your system to M-Pesa STK Push and Paybill confirmations, KRA eTIMS for compliant invoices, bulk SMS and WhatsApp for alerts and reminders, and email for statements. Data can be exported to Excel or your accountant's software whenever you need it.</p>
<h2>Start with a conversation</h2>
<p>Describe how the work flows today on WhatsApp or a short call. We will map it, suggest what to automate first and send a fixed quote for stage one. Already know you need a standard system? See our <a href="/services/pos-system-kenya">POS</a>, <a href="/services/booking-system-kenya">booking</a> and <a href="/services/rental-management-system-kenya">rental management</a> systems.</p>
HTML,
    ],

    'company-annual-returns-kenya' => [
        'h1' => 'Company Annual Returns in Kenya: Filed on Time, Backlogs Cleared',
        'steps' => "Send your company details: Company name or registration number and access to its eCitizen account.\nWe check the record: We confirm which years are due and that directors and shareholders are up to date.\nWe file on eCitizen: Annual returns are filed with BRS and government fees are paid at cost.\nGet your confirmation: You receive the filed returns and, if needed, an updated CR12.",
        'requirements' => "Company name or registration number\nAccess to the company's BRS account on eCitizen, or we help you link it\nCurrent list of directors and shareholders with their shareholdings\nThe registered office address\nDetails of any changes since the last return",
        'body' => <<<'HTML'
<p>Every private limited company in Kenya must file an annual return with the Business Registration Service. Our <strong>company annual returns Kenya</strong> service files them on time, clears any backlog from previous years, and keeps your company in good standing for tenders, bank accounts and contracts.</p>
<h2>When annual returns are due</h2>
<p>Under the Companies Act, 2015, a company's annual return is made up to the anniversary of its incorporation, or of the date of its last return, and must be lodged within 28 days of that date. It lists the company's directors, shareholders and their shares as at that date.</p>
<h2>What happens if you do not file</h2>
<ul>
<li>Penalties for the company and its officers</li>
<li>No CR12, which banks, landlords and procurement teams ask for</li>
<li>Delays when you try to change directors, open accounts or bid for tenders</li>
<li>Companies that stay non-compliant for years can be struck off the register</li>
</ul>
<p>Many owners only discover the problem when a client or bank asks for documents. Clearing it early is cheaper and faster than clearing it under pressure.</p>
<h2>What we handle</h2>
<ul>
<li>Current-year annual returns</li>
<li>Backlog returns for previous years</li>
<li>CR12 requests</li>
<li>Updating directors, shareholders and the registered office</li>
<li>Linking an older company to the BRS system on eCitizen</li>
</ul>
<h2>Beneficial ownership</h2>
<p>Companies must also keep their beneficial ownership information filed with BRS, showing the people who ultimately own or control the company. Missing or outdated details hold up other filings, so we check this is in place whenever we file your annual returns and update it if your shareholding has changed.</p>
<h2>Annual returns and KRA are different</h2>
<p>BRS annual returns are not your company tax return. Companies also file income tax returns with KRA and, where they apply, VAT and PAYE returns. Behind with KRA as well? Check what you owe with our free <a href="/tools/kra-penalty-calculator">KRA penalty calculator</a>.</p>
<p><em>Fixed service fee from KES 3,500; government fees at cost. AlbaTech Solutions is an independent service provider, not BRS.</em></p>
HTML,
    ],

    'cv-writing' => [
        'h1' => 'CV Writing Services in Kenya: ATS-Friendly CVs That Get Interviews',
        'steps' => "Send your details: Your current CV or work history and the job advert or role you are aiming for.\nWe rewrite it: Results, not duties, in a clean format that hiring software can read.\nReview and adjust: You check the draft and get one round of changes.\nReady to apply: Your CV and cover letter arrive in Word and PDF, usually within one to two days.",
        'requirements' => "Your current CV, or your work history and education\nThe job advert or the type of role you want\nKey achievements: numbers, projects, awards\nYour contact details and LinkedIn profile, if you have one",
        'body' => <<<'HTML'
<p>Our <strong>CV writing services in Kenya</strong> turn your experience into a clear one- or two-page CV that passes applicant tracking systems and gets read by recruiters. Send your current CV or details on WhatsApp, tell us the job you are aiming for, and get a rewritten CV and cover letter within one to two working days.</p>
<h2>What you get</h2>
<ul>
<li>A rewritten CV focused on results, not a list of duties</li>
<li>A matching cover letter you can adapt for each application</li>
<li>Word and PDF versions, plus one round of changes</li>
<li>Tips on tailoring it for each job you apply for</li>
</ul>
<h2>Why ATS-friendly matters</h2>
<p>Many employers in Kenya now screen applications with software before a person sees them. Columns, images, tables and text boxes can make a CV unreadable to these systems, so a strong candidate gets filtered out. We use clean formatting and the keywords from the roles you are targeting, so your CV gets through and reads well once it does.</p>
<h2>Common CV mistakes we fix</h2>
<ul>
<li>Four or five pages when two would do</li>
<li>Duties copied from a job description instead of achievements</li>
<li>Personal details recruiters do not need, such as ID number and religion</li>
<li>An objective statement that says nothing specific</li>
<li>The same CV sent to every job</li>
</ul>
<h2>How long it takes</h2>
<p>Most CVs are delivered within one to two working days. Applying to a deadline? Tell us the closing date when you send your details and we will prioritise it. Once you have your CV, we can tailor a version for each new role you apply for at a small fee.</p>
<h2>Who it is for</h2>
<p>Fresh graduates writing their first CV, professionals moving up or changing industries, and anyone applying abroad who needs a CV in the format international recruiters expect. Many roles also ask for a certificate of good conduct, which our <a href="/services/ecitizen-services">eCitizen services</a> team can apply for. Starting a side business instead? See our <a href="/services/start-a-business-in-kenya">Launch Kit</a>.</p>
HTML,
    ],

    'start-a-business-in-kenya' => [
        'h1' => 'Start a Business in Kenya: Registered, Compliant and Online in 2 Weeks',
        'features' => "Business name registration with BRS\nKRA PIN and business tax obligations\neTIMS setup\nOne-page website + .co.ke domain (1 year)\nGoogle Business Profile\nWhatsApp Business setup",
        'steps' => "Tell us your idea: Your name ideas, what the business does and where it operates.\nWe register it: Business name registration with BRS, then your KRA tax obligations and eTIMS.\nWe put you online: A one-page website on your .co.ke domain, Google Business Profile and WhatsApp Business.\nYou start trading: Certificate, compliance and online presence handed over in about two weeks.",
        'requirements' => "National ID and KRA PIN of each owner\nA passport-size photo of each owner\nThree to five business name ideas\nWhat the business does and where it is located\nYour logo, or we suggest a simple one\nA few photos of your products or work",
        'body' => <<<'HTML'
<p>Want to <strong>start a business in Kenya</strong> without running between a cyber, a web designer and KRA? The Launch Kit does everything in the right order, so you go from an idea to a registered, compliant business that customers can find online in about two weeks.</p>
<h2>What is included</h2>
<ul>
<li>Business name registration with the Business Registration Service on eCitizen</li>
<li>KRA set up correctly: a sole proprietor's business tax obligations are added to their own KRA PIN, and partnerships get their own PIN</li>
<li>eTIMS onboarding so you can issue valid tax invoices from day one</li>
<li>A one-page website on your own .co.ke domain for a year</li>
<li>Google Business Profile so you appear on Google Maps</li>
<li>WhatsApp Business set up with your catalogue and greeting message</li>
</ul>
<h2>Who the Launch Kit is for</h2>
<p>First-time founders, side hustles going official, and anyone who has been trading informally and now needs invoices, a business bank account or supplier contracts. If you are already registered and only need part of this, each step is also available on its own.</p>
<h2>Why the order matters</h2>
<p>Your tax setup depends on your registration, eTIMS depends on your KRA obligations, and your website and Google profile should use your exact registered name. Doing it as one project avoids delays, rejected applications and mismatched details that cause trouble later with banks and clients.</p>
<h2>Business name or limited company?</h2>
<p>The Launch Kit covers a business name, which suits most people starting alone or with a partner. If you need limited liability, investors or large contracts from the start, a private limited company may suit you better. Ask us and we will explain the difference plainly. More detail is on our <a href="/services/business-name-registration-kenya">business name registration</a> page.</p>
<h2>After you launch</h2>
<p>Most physical businesses also need a Single Business Permit from their county, and every business with a KRA PIN files returns each year. We can handle <a href="/services/kra-returns-filing">KRA returns filing</a> for you when the time comes.</p>
<h2>Price</h2>
<p>KES 24,900, compared with KES 31,500 if bought separately. Government fees, such as the KES 950 BRS business name fee, are charged at cost and shown upfront.</p>
HTML,
    ],
];
