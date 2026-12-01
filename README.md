# Caretaker Go

<img src="assets/img/logo-wordmark-light.png" alt="Caretaker Go — a property management software" width="420">

**A property management software by Battle Cloud.** (Formerly *Nyatta Ploti*.)


Freemium rent management for family-owned rental blocks (one owner, a family member, a caretaker).
Free for one building, forever. Premium is **KSh 100 per let house per month**: only houses with a tenant that month are billed. You can change the price in Azania.

| Area | URL | Who uses it |
|---|---|---|
| Public site | `/` (`signup.php`, `login.php`) | Landlords find you and sign up |
| Account app | `/app/` | Landlords, family and caretakers. Branded with each account's logo, slogan and colours |
| Tenant portal | `/t/login.php?a=ACCOUNTCODE` | Tenants of each account. They self-register with a phone number and an SMS code, or use an invite link |
| Azania | `/azania/` | You. Manage accounts, trials, gifts, suspensions, Premium invoices and payments, tickets, announcements, pricing, your team and the audit trail |

## What Free vs Premium does

**Free (does the full job end to end):**

- register one building and all its houses
- tenants, move-in and move-out (with deposit and prorated first bill)
- monthly billing for everyone in one tap
- record cash, bank and M-Pesa payments
- receipts, printable or shareable bills, WhatsApp links
- arrears
- branding
- owner plus one team member
- a tenant portal where tenants can sign up and see bills and receipts

**Premium:** everything else is visible on Free but stops halfway with an upgrade sheet:

- water meters
- SMS and email reminders
- M-Pesa auto-matching
- tenants paying in the portal
- repairs
- notices
- expenses
- reports
- statements
- late fees
- exports
- more buildings
- a bigger team

New accounts get a **14-day Premium trial**. Change the length in Azania → Pricing & settings, or set 0 for no trial.

**Premium billing:**

- On the 1st, each paying account is invoiced **let houses × price**.
- The month someone upgrades is prorated.
- After the due date the account is *past due*.
- After the grace days it drops to Free. No data is deleted.
- Paying puts Premium straight back on.

## Install on Ubuntu + Apache

```bash
sudo apt install apache2 mysql-server php php-mysql php-mbstring php-curl php-intl php-xml libapache2-mod-php
sudo a2enmod rewrite headers && sudo systemctl restart apache2
cd /var/www && sudo unzip caretaker-go.zip && sudo chown -R www-data:www-data caretaker-go/uploads caretaker-go/storage
```

1. Set `AllowOverride All` for the folder in your vhost so the bundled `.htaccess` files can block `config/`, `core/`, `database/`, `uploads/` and similar folders.
2. `cp config/config.sample.php config/config.php`, then set:
   - `app.url`
   - the database user and password
   - a long random `app.key` (it encrypts saved M-Pesa keys; never change it after go-live)
   - `cron_token`
   - `env => 'production'`
3. Create the tables:
   - `php database/install.php --no-demo --admin-email=you@yourdomain --admin-pass='StrongPass!'`
   - Or leave out `--no-demo` to load three demo accounts.
4. Cron, daily at 06:10:
   `10 6 * * * php /var/www/caretaker-go/cron.php >> /var/www/caretaker-go/storage/logs/cron.log 2>&1`
5. HTTPS: `sudo certbot --apache`.

It works at the domain root or in a sub-folder (e.g. `/caretaker-go`). Routing doesn't need Apache rewrites; `.htaccess` is only used for security. To move to Nginx, Caddy or a container later, deny the same folders listed in `.htaccess` and point PHP-FPM at the folder.

## Going live with SMS and M-Pesa

**SMS:** set `sms.provider = 'africastalking'` with a username, API key and sender ID. Until then, every SMS and email is *simulated* and logged in Azania → SMS & email log. The tenant sign-up code is shown on screen while SMS is simulated.

**Landlord M-Pesa (Premium):**

- Each account enters its paybill or till and its Daraja keys in Settings → M-Pesa.
- Confirmation URL: `https://yourdomain/webhooks/mpesa.php?kind=c2b&a=ACCOUNTCODE`
- Validation URL: `...kind=validate`
- Payments are matched by house number (the account reference), then by phone.

**Your Premium payments:**

- Point your own paybill's confirmation URL to `https://yourdomain/webhooks/mpesa.php?kind=azania&token=CRON_TOKEN`.
- Customers use their account code as the account number.
- Set `azania_mpesa_live = 1` in Azania.

## Demo logins (after a demo install)

| | Login | Password |
|---|---|---|
| Azania owner | owner@caretakergo.co.ke | Azania@2026 |
| Azania support | support@caretakergo.co.ke | Azania@2026 |
| Premium landlord (Mama Njeri Apartments) | njeri@demo.co.ke | Karibu@2026 |
| Caretaker (same account) | peter@demo.co.ke | Karibu@2026 |
| Free landlord (Kamau Flats) | kamau@demo.co.ke | Karibu@2026 |
| Landlord on trial (Baraka Court) | grace@demo.co.ke | Karibu@2026 |
| Tenant, Premium account | `/t/login.php?a=MAMA42` → wanjiku | Tenant@2026 |
| Tenant, Free account | `/t/login.php?a=KAMA17` → otieno | Tenant@2026 |

Change or remove all of these before real customers sign up (`--fresh --no-demo`).

## Stack

PHP 8.1+, MySQL 8 / MariaDB 10.6+, Tailwind (CDN), jQuery, Chart.js, Font Awesome.
There is no build step and no Composer.

## Brand (Battle Cloud)

| Token | Colour | Used for |
|---|---|---|
| Battle blue | `#0D98FF` | Primary accent, buttons, active nav, links (`--ny-accent`) |
| Signal orange | `#FF7606` | Secondary accent, Premium, the signal dot (`--ny-accent2`) |
| Deep black | `#000000` | Navigation, hero and dark surfaces (`--ny-nav`) |

- Fonts: **Exo 2** (headings), **Montserrat** (body), **Orbitron** (wordmark).
- Logos live in `assets/img/`: `logo-mark.png`, `logo-wordmark-dark.png` (for dark backgrounds), `logo-wordmark-light.png` (for light backgrounds), `banner.webp`, plus favicon and PWA icons.
- Styles: `assets/css/caretaker.css`; scripts: `assets/js/caretaker.js`.
- Upgrading a database that was installed as Nyatta Ploti: run `database/rebrand_caretaker_go.sql` once.
