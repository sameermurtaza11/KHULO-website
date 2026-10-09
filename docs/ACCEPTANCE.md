# Phase-1 acceptance → evidence

| Criterion | Evidence |
|---|---|
| Guest sees a price in 60 s and orders / quotes on mobile | Defaults pre-selected, price shown with 0 interactions; full mobile journey (calculator → configurator → cart → checkout → order) exercised in a real Chromium at 360 px with 0 console errors. `tests/Feature/CheckoutFlowTest.php` |
| Admin changes prices, order status and notifies without a developer | `AdminPanelTest`: price edit changes the live quote; status change emails the customer; template + WhatsApp link; CSV import/export; bulk % |
| Lighthouse mobile ≥ 90, no console errors, forms validated, upload tests | Lighthouse (mobile, throttled, dev server): Performance 93–96, Accessibility 100, Best-practices 100, SEO 100, CLS ≤ 0.006. `UploadSecurityTest` (extension, MIME, PDF scripts, SVG sanitising/XXE, size, signed URLs) |
| Backup/restore + admin 2FA | `deploy/restore-test.sh`, `backup:run` scheduled; `TwoFactorAndAccountTest` (enrol, challenge, recovery codes, rate-limit) |
| Analytics events | `configurator_started, quote_viewed, quote_saved, whatsapp_click, rfq_submitted, sample_requested, add_to_cart, checkout_started, order_placed, artwork_uploaded, proof_approved` fire via `window.khuloTrack` → GA4 / Meta; verify in DebugView after adding IDs |

Re-run Lighthouse on production (Cloudflare + gzip + minified assets) — numbers there will be higher than the local dev server.
