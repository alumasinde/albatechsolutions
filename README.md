# AlbaTech Solutions: website + admin

PHP 8.1+ · Twig 3 · MySQL/MariaDB · Tailwind (pre-built) · vanilla JS. Framework-free: PDO singleton, regex front-controller router, `.env`, DB-driven RBAC, CSRF on every POST, soft deletes, Repository → Service → Controller.

## What's inside

| Area | What it does |
|---|---|
| **Public site** | Home, `/services`, `/guides`, keyword landing pages (`/website-design`, `/business-systems`, `/kra-services`), one page per service (`/services/{slug}`), case studies (`/work`), contact form, about/privacy/terms |
| **SEO** | Per-page title/description/canonical/OG, JSON-LD (ProfessionalService, Service + price, FAQPage, BreadcrumbList, WebSite), dynamic `sitemap.xml` + `robots.txt`, clean URLs, 1 focus keyword per page, admin SEO checklist + Google preview |
| **Speed** | ~7 KB CSS (gzipped), ~2 KB JS, system body font + 2 self-hosted Poppins weights, uploads auto-converted to responsive WebP (480/960/1440) with lazy loading, 1-year asset caching, gzip |
| **Unified inbox** | Website enquiries, **email (Gmail or any IMAP mailbox, as many as you like)** and **WhatsApp (Cloud API)** in one inbox. Reply by email or WhatsApp from the dashboard, internal notes, open/pending/closed, unread badge |
| **Admin** | Dashboard (leads by channel/topic, 14-day chart, first-reply time, setup checklist, SEO health), services, case studies with screenshot upload, FAQs, mailboxes, settings, users & roles |
| **Security** | bcrypt passwords, login rate limiting, CSRF, session hardening + idle timeout, encrypted secrets (mailbox passwords, WhatsApp token) with `APP_KEY`, HTML sanitising, upload re-encoding, no script execution in `/uploads`, signed WhatsApp webhooks, honeypot + time-trap on the contact form |

## Admin login

- URL: **`/admin/login`** (e.g. `https://albatechsolutions.co.ke/admin/login`). It is not linked from the public site and is `noindex`.
- **First admin:** `php bin/create-admin.php "Albert Masinde" you@albatechsolutions.co.ke` (prompts for a password, min 10 characters).
- **More staff:** Admin → Users → *Add user* and pick a role (Administrator, Editor, Support agent).
- **Forgot your password?** Run the same `create-admin.php` command with your email, it resets the password.
- 5 wrong attempts lock that email + IP for 15 minutes. Sessions end after 2 hours idle.

## Install (local or server)

```bash
composer install --no-dev           # Twig is the only dependency
cp .env.example .env                # then edit DB_* and APP_URL
php bin/key.php                     # generates APP_KEY (encrypts stored passwords)
php bin/migrate.php up              # safe to run again any time
php bin/seed.php                    # roles, settings, services, FAQs, Big Kahuna case study (safe to rerun)
php bin/create-admin.php "Albert Masinde" you@albatechsolutions.co.ke
composer serve                      # http://127.0.0.1:8000  → /admin/login
```

### Migrations (safe to rerun)

```bash
php bin/migrate.php up              # run pending (re-running does nothing)
php bin/migrate.php down            # roll back the last batch
php bin/migrate.php down --steps=1  # roll back the newest migration
php bin/migrate.php down --all      # roll back everything
php bin/migrate.php fresh           # drop + migrate (asks first; --force to skip)
php bin/migrate.php status
```
Every migration uses `CREATE TABLE IF NOT EXISTS` / `DROP TABLE IF EXISTS` (plus `addColumn()`/`dropColumn()` helpers that check first), so running `up` or `down` twice never errors. The seeder only inserts what's missing and never overwrites your edits.

## Test locally first (Windows / Laragon / XAMPP)

1. **PHP extensions**: `php -m` must list `pdo_mysql gd curl sodium mbstring openssl`. In XAMPP/Laragon enable them in `php.ini` (`extension=gd`, `extension=sodium`, …) if missing. `composer install` will tell you which are missing.
2. **Local database**: in HeidiSQL/phpMyAdmin create an empty database `albatech_v2` (utf8mb4).
3. **Local `.env`** (copy your production one, then change these):
   ```
   APP_URL=http://127.0.0.1:8000
   APP_DEBUG=true
   APP_NOINDEX=true
   DB_HOST=127.0.0.1
   DB_DATABASE=albatech_v2
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   `SESSION_SECURE_COOKIE=true` can stay: secure cookies are only used on HTTPS, so http://127.0.0.1 logins work.
4. In the project folder:
   ```
   composer install
   php bin/key.php
   php bin/migrate.php up
   php bin/seed.php
   php bin/create-admin.php "Albert Masinde" albert@albatechsolutions.co.ke
   composer serve
   ```
5. Open **http://127.0.0.1:8000** (site) and **http://127.0.0.1:8000/portal-access** (admin).

Locally: email fetching works (it connects out to your mail server), WhatsApp **sending** works, but WhatsApp **incoming** messages can't reach your PC, because Meta needs a public HTTPS URL. Test incoming on the live site, or with a tunnel such as `ngrok http 8000`. Use a separate local `.env`; never upload it over the production one.

## Deploy on cPanel

The project's web folder is already called **`public_html`**, matching cPanel. Pick one layout:

**Option A (simplest): project files straight into your home folder**
```
/home/USER/
├── .env  bin/  config/  database/  src/  templates/  storage/  vendor/ ...
└── public_html/        ← the web root (already in the project)
```

**Option B: keep the project in its own folder**
```
/home/USER/
├── albertmasinde/      ← the project, minus public_html
└── public_html/        ← copy albertmasinde/public_html/* here
```
`index.php` finds the app either way (one level up, or in `../albertmasinde`).

1. **Back up the old site**: download `public_html` and export the old database, then move the old files out of `public_html` (e.g. into `~/old_site_backup/`).
2. Upload using option A or B (include the hidden `public_html/.htaccess`).
3. In cPanel → MySQL Databases, create a **new** database (e.g. `albatech_v2`), add your existing user to it with all privileges, and fill `.env` (see "Moving your old .env across").
4. cPanel Terminal, in the project folder:
   ```bash
   composer install --no-dev
   php bin/key.php
   php bin/migrate.php up
   php bin/seed.php
   php bin/create-admin.php "Albert Masinde" albert@albatechsolutions.co.ke
   ```
5. **Cron** (every 5 minutes) to pull email (adjust the path for option B):
   ```
   */5 * * * * /usr/local/bin/php /home/USER/bin/fetch-mail.php >/dev/null 2>&1
   ```
6. Permissions: `storage/` and `public_html/uploads/` writable (755 or 775).
7. Open `https://albatechsolutions.co.ke/portal-access` (your `LOGIN_PATH`) and sign in.

PHP extensions needed: `pdo_mysql gd curl sodium mbstring openssl` (intl optional). PHP 8.1-8.4.

## Connect Gmail (receive + reply)

1. Google account → Security → turn on **2-Step Verification**.
2. Go to <https://myaccount.google.com/apppasswords>, create an App Password ("Website inbox"), copy the 16 characters.
3. Admin → **Mailboxes → + Add Gmail** → your Gmail as email + username, paste the App Password → *Save & test*.
4. Repeat for any other address (business email via cPanel, Zoho, Outlook presets included).

Notes: first connect imports the last 7 days; newsletters/no-reply/auto-replies are skipped; replies are threaded (`In-Reply-To`/`References`) and appear in Gmail's Sent folder. Tick **Default sender** on the mailbox used for website-enquiry replies and new-lead alerts (Settings → Notifications).

## Connect WhatsApp (receive + reply in the inbox)

The WhatsApp buttons on the site (click-to-chat) work immediately with your number in **Settings**. To also see and answer WhatsApp messages inside the admin:

1. <https://developers.facebook.com> → create an app (type *Business*) → add **WhatsApp**. Add and verify your business number.
2. Business Settings → System users → create one, assign the app, generate a **permanent token** (expiry: *Never*) with `whatsapp_business_messaging` + `whatsapp_business_management`. The temporary token on the API Setup page dies after 24 hours and WhatsApp silently stops working.
3. Admin → Settings → WhatsApp: paste **Phone number ID**, **WhatsApp Business Account ID** (for templates), **access token**, **App secret** (App settings → Basic) and make up a **verify token**. All of these can come from `.env` instead (`WHATSAPP_*`).
4. Meta → WhatsApp → Configuration → Webhook: callback URL `https://albatechsolutions.co.ke/webhooks/whatsapp`, same verify token, subscribe to **messages**.
5. Send your business number a WhatsApp. Settings → WhatsApp then shows **Last event from Meta: just now**. If it ever says more than a week ago, check the webhook and the token.

**The 24-hour rule.** You can type replies freely for 24 hours after the customer's last WhatsApp message to you; the conversation shows how long is left. Website-form and email contacts have never messaged your number, so the WhatsApp option is switched off for them and you start the chat with a **template** instead.

**Templates** (Admin → WhatsApp templates). Create them in WhatsApp Manager → Message templates (category *Utility* for enquiry replies, text only, variables like `{{1}}` are fine), wait for approval, then click **Sync from Meta**. In a conversation, pick the template, check the filled-in fields (first name, topic) and send. Meta bills each template message; ordinary replies inside the 24 hours are free. A template sent from a website enquiry goes into the customer's WhatsApp chat, so their reply lands in the same thread.

**Photos, voice notes and documents** customers send are downloaded automatically and shown in the conversation (play voice notes, open PDFs, download Word files). They're kept in `storage/media`, outside the website, and only logged-in staff can open them. Files over 25 MB are skipped with a note.

**Saved replies** (Admin → Saved replies). Payment details, document checklists and follow-ups, inserted with one click from the reply box. `{first_name}`, `{topic}`, `{business}`, `{hours}` and `{phone}` are filled in for you. The seed adds starters; replace the `[square bracket]` parts with your own details (Paybill etc.).

**Out-of-hours auto-reply** (Settings → Opening hours & WhatsApp auto-reply). Pick your days and hours and switch it on. Customers who message outside those hours get your message straight away, at most once every 12 hours each. It's free because they messaged first.

**Blue ticks.** Opening a WhatsApp conversation marks the customer's message as read on their phone.

> **Your number is on the Cloud API, so the admin inbox *is* your WhatsApp for it.** The site's WhatsApp buttons still open a chat with 0792 159 806; those messages land in Admin → Inbox and you reply there.
> - Set **Settings → Notifications** to your Gmail: every new WhatsApp chat emails you a link straight to the conversation.
> - On your phone, open `/admin/inbox` and choose **Add to Home screen**: it opens like an app.
> - Want the WhatsApp Business app on that number again? Delete it from the Cloud API in WhatsApp Manager, register it in the app, then reconnect it to the API through Meta's **coexistence** onboarding (via a provider that supports it). A number that is already API-only can't be switched to coexistence directly.

## Moving your old .env across

| Old variable | In the new site |
|---|---|
| `APP_URL`, `APP_DEBUG` | Same |
| `APP_KEY` | **Generate a new one** with `php bin/key.php` (different format) |
| `DB_*` | Same host/user, but point `DB_DATABASE` at a **new empty database**. The old DB has tables with the same names (`users`, `services`, `settings`, `migrations`) in a different shape |
| `SESSION_NAME`, `SESSION_IDLE_TIMEOUT`, `SESSION_ABSOLUTE_TIMEOUT`, `SESSION_SECURE_COOKIE` | Same, supported |
| `LOGIN_PATH=/portal-access` | Supported. The login page moves there and `/admin/login` returns 404. `ADMIN_PATH` stays `/admin` |
| `MAIL_*` | Creates your first inbox mailbox on `php bin/seed.php` (IMAP on the same host, port 993) |
| `WHATSAPP_ACCESS_TOKEN`, `_PHONE_NUMBER_ID`, `_GRAPH_VERSION`, `_VERIFY_TOKEN`, `_APP_SECRET`, `_ENABLED` | Read directly. Admin → Settings shows "Using values from .env" |
| `WHATSAPP_ALLOW_UNSIGNED` | **Ignored on purpose.** Webhooks are always verified with the App Secret |
| `WHATSAPP_TEMPLATE_LANGUAGE`, `_BUSINESS_ACCOUNT_ID`, `SMS_*`, `NOTIFICATION_*`, `RATE_LIMIT_*`, `GOOGLE_*`, `MPESA_*` | Not used (no template sending, SMS or Google sign-in in this build) |

**WhatsApp webhook:** in Meta → WhatsApp → Configuration, change the callback URL to `https://albatechsolutions.co.ke/webhooks/whatsapp` (keep the same verify token) when you switch over. Until then Meta keeps sending messages to the old site.

## Moving from the old site (keep your rankings)

- **Redirects:** every URL from the old sitemap is mapped to its new page with a permanent 301 (`database/seeds/redirects.php`, manage in Admin → **Redirects**). Changing a slug in the admin adds a redirect automatically; chains and loops are collapsed.
- **Guides:** the old site's 9 guides temporarily redirect to the matching service. Re-publish each in Admin → **Guides** with the **exact same slug** (Redirects page has a *Re-publish guide* button) and the live guide replaces the redirect instantly. Copy the text from the old site's admin/database.
- **`/data-deletion`** page kept (Meta requires it for the WhatsApp app). **`/services/cv-writing`** kept with the same URL.
- **Google Search Console:** same domain, so the property and its history stay. If it was verified by **DNS** (Domain property) nothing changes. If it used an **HTML tag**, paste the same code in Admin → Settings → SEO. Then: *Sitemaps* → submit `https://albatechsolutions.co.ke/sitemap.xml` (remove the old one if it differs), and check *Pages → Not found (404)* over the following 2-3 weeks; add a redirect for anything listed.
- **Google Analytics 4:** paste your existing Measurement ID (GA → Admin → Data streams → your web stream → `G-XXXXXXXXXX`) in Settings → SEO. Same ID = your history continues in the same property. Every WhatsApp/call/form click is sent as a `generate_lead` event (mark it as a Key event in GA).

## Prices or quotes

Admin → Settings → Business → untick **Show prices on the website** to switch everything to "Get a free quote" (text editable). Prices stay saved and return when re-ticked. To hide the price on just one service, tick **Quote only** on that service. When prices are hidden, they're also removed from Google's structured data. Note: some seeded meta descriptions and FAQ answers mention prices, edit those if you go quote-only.

## SEO: getting to the top

The code handles the technical side. Rankings then come from content, links and reviews:

1. **Google Search Console**: verify (paste the tag in Settings → SEO), submit `/sitemap.xml`.
2. **Google Business Profile**: create/verify "AlbaTech Solutions", category *Website designer*, add services, ask every client for a review. This drives "near me" and Maps results.
3. **One keyword per page** (already seeded):

| Page | Focus keyword |
|---|---|
| `/services/website-design-kenya` | website design Kenya |
| `/services/landing-page-design-kenya` | landing page design Kenya |
| `/services/ecommerce-website-kenya` | ecommerce website Kenya |
| `/services/website-redesign-kenya` | website redesign Kenya |
| `/services/booking-system-kenya` | booking system Kenya |
| `/services/rental-management-system-kenya` | rental management system Kenya |
| `/services/pos-system-kenya` | POS system Kenya |
| `/services/custom-software-kenya` | custom software Kenya |
| `/services/kra-returns-filing` | KRA returns filing |
| `/services/kra-pin-registration` | KRA PIN registration |
| `/services/etims-registration` | eTIMS registration |
| `/services/business-name-registration-kenya` | business name registration Kenya |
| `/services/company-annual-returns-kenya` | company annual returns Kenya |
| `/services/ecitizen-services` | eCitizen services |
| `/services/start-a-business-in-kenya` | start a business in Kenya |

4. Grow each body past **300 words** (the admin SEO checklist shows which pages are short). Long-tail pages (e.g. "school website design Kenya", "salon booking system Nairobi") are the fastest wins, create them as new services.
5. Add a case study for every client (screenshots auto-optimise) and link it to the matching service.
6. Get listed on Clutch, DesignRush, BusinessList.co.ke and Google Business Profile; link your social profiles in Settings.

## Editing styles

Templates use Tailwind classes. The compiled CSS is committed, so you only rebuild when you add new classes:

```bash
npm install
npm run build      # or: npm run dev (watch)
```

## Folder map

```
bin/            migrate, seed, key, create-admin, fetch-mail (CLI, work before composer install)
config/         routes.php
database/       migrations/ (up+down, rerunnable), seeds/ (services + FAQs content)
public_html/    web root: index.php, .htaccess, assets/ (css, js, fonts, brand), uploads/
resources/css/  Tailwind source
src/Core/       Env, Database, Router, Request, Response, View (Twig), Session, Csrf, Auth, Crypto, Validator…
src/Repositories/  all SQL
src/Services/   Inbox, Mail (IMAP/SMTP/MIME), WhatsApp, Image, SEO, Settings, Catalog, Auth
src/Controllers/  Site/ and Admin/
templates/      site/ and admin/ Twig templates
storage/        logs, twig cache, WhatsApp media (not web-accessible)
```

## Security (built in) and go-live checklist

Built in: bcrypt passwords, login rate limiting (5 tries per email+IP, 30 per IP / 15 min), session fixation protection, idle + absolute session timeouts, CSRF on every POST, roles re-checked on every request, encrypted secrets, DOM-based HTML sanitizer for admin content, uploads re-encoded and served image-only, signed WhatsApp webhooks, header-injection-proof email, strict Content-Security-Policy (no inline scripts), `X-Frame-Options: DENY`, COOP/CORP, HSTS, and `APP_DEBUG` is ignored on non-local hosts so stack traces never show on the live site.

Before going live:
- [ ] `.env` permissions: `chmod 600 ~/.env` (or `~/albertmasinde/.env`)
- [ ] `APP_DEBUG=false`, `APP_NOINDEX=false`, correct `APP_URL` (https, no www)
- [ ] After `php bin/seed.php` created the mailbox, delete `MAIL_PASS` from `.env`
- [ ] Strong admin password (12+ characters, not reused); 2-step verification on cPanel, Google and Meta accounts
- [ ] AutoSSL certificate active for `albatechsolutions.co.ke` **and** `www.albatechsolutions.co.ke`
- [ ] cPanel → Backup: daily database backups enabled
- [ ] Old site files moved out of `public_html` and the home folder
- [ ] Meta webhook URL switched to `/webhooks/whatsapp`; `WHATSAPP_APP_SECRET` set
- [ ] Run `composer audit` after `composer install`
- [ ] Test: `https://albatechsolutions.co.ke/.env` and `/uploads/x.php` must return 403

## Roles

| Role | Can |
|---|---|
| Administrator | Everything |
| Editor | Inbox + services, case studies, FAQs |
| Support agent | Inbox only |

Permissions live in the `permissions` / `role_permissions` tables, so you can add roles without code changes.
