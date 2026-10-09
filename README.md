# KHULO — custom packaging ordering site

Traffic → **instant price** → artwork → advance payment / order → tracking → reorder.
Built to the *KHULO Website Brief* (Laravel + Tailwind + Alpine + MySQL, Filament admin).

> Stack note: the brief says Laravel 11. Laravel 11 has open security advisories (fixed only in 12.x), so this is
> **Laravel 12** with the same architecture (server-rendered Blade, Tailwind, Alpine.js, Filament 3).

## What's inside

| Area | What it does |
|---|---|
| **Storefront** | Home, 6 product pages with live configurator, price-break table, sample kit, pricing & MOQ, industries, city landing pages (`/mailer-boxes-islamabad`), gallery, blog, FAQ, contact, policies |
| **Pricing engine** | `app/Services/PricingEngine.php` — `(base + print + finish) × qty + die + add-ons + delivery (+ tax)`, qty tiers, custom-size area brackets, manual-quote flag, rush, rounding Rs 1/5, 7-day validity. Cost prices never leave the server |
| **Cart / checkout** | Guest checkout, 03XX validation, city dropdown, delivery fee shown before paying, COD only for small unprinted orders, 50 % advance for printed (all configurable), coupons / sample credit / referral codes |
| **Payments (phase 1)** | COD, bank, Raast, JazzCash, Easypaisa → customer uploads screenshot + txn ID, admin verifies in the payment ledger |
| **Artwork & proofs** | PDF/AI/PNG/JPG/SVG ≤ 25 MB with extension + MIME sniff + content checks + SVG sanitising + optional ClamAV; private storage, signed URLs; proof upload → customer approves / requests change via link (no login), full approval log |
| **Quotes** | Short RFQ form, admin quote builder, PDF quote, customer accepts online → order + advance invoice; calculator quotes can be saved / shared / PDF'd / sent on WhatsApp |
| **Tracking & accounts** | Order number + phone timeline; magic-link / order-number sign-in, reorder, saved addresses & artwork, invoices (PDF) |
| **Notifications** | Email (queued) + WhatsApp `wa.me` links (phase 1) from editable templates; reorder reminder 3–4 weeks after delivery |
| **Admin (`/admin`)** | Dashboard, orders, payments, proofs, quotes, customers, price tables (inline edit, **CSV import/export, bulk % change, margin warnings**), suppliers & POs, expenses, **reports (margin, P&L, cash-flow, top customers, reorder-due, UTM sources)**, content, message templates, **roles (owner / ops / sales), audit log, TOTP 2FA** |
| **SEO / analytics** | Server-rendered, canonical, OG, Product/Offer, LocalBusiness, FAQPage, BreadcrumbList JSON-LD, XML sitemap, robots; GA4, Meta Pixel + Conversions API, Clarity; all 11 events from the brief; UTM stored on orders |
| **Bilingual-ready** | EN ↔ Roman Urdu microcopy toggle (`lang/ur.json`); RTL/Nastaliq is phase 2 |

## Quick start (local)

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # catalog, price tables, templates, content, demo data (local only)
php artisan storage:link
php artisan serve                   # http://localhost:8000
```

Admin: `http://localhost:8000/admin` — `admin@khulo.pk` / `ChangeMe!12345` (change it!). The first sign-in forces
authenticator-app 2FA setup (set `ADMIN_2FA_REQUIRED=false` in `.env` only for local dev).
Demo staff: `ops@khulo.pk` / `sales@khulo.pk`, password `password` (local seed only).

Production first-time setup: `php artisan khulo:install --email=you@khulo.pk` (migrates, seeds catalog/content, creates the owner).

```bash
php artisan test        # 75 tests: pricing, checkout, uploads, proofs, quotes, admin, 2FA
```

## Everything you must replace before launch
All prices, costs, bank / Raast / JazzCash / Easypaisa details, phone, WhatsApp number and address are **placeholders**.
Edit them in **Admin → Site settings** and **Admin → Catalog & prices**. See `docs/LAUNCH_CHECKLIST.md`.

## Docs
- `docs/ADMIN_GUIDE.md` — day-to-day guide for the team
- `docs/LAUNCH_CHECKLIST.md` — brand checks, content to prepare, go-live steps
- `docs/DEPLOY.md` — VPS + Cloudflare, queue worker, cron, backups, restore test
- `docs/ACCEPTANCE.md` — Phase-1 acceptance criteria mapped to proof

## Not included (needs the client / later phases)
Figma files, real product photography, real supplier rates, and phase 2/3 items (courier APIs, online payment gateway,
WhatsApp Business API bot, SMS OTP provider, box designer, Nastaliq Urdu, dealer portal). Hooks exist:
`SmsGateway`, `NotificationService::toCustomer()` (swap the WhatsApp link for the API), cart/order services.
