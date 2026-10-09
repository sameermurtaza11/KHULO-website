# KHULO Admin Guide

Sign in at **/admin** with your email + password, then your authenticator-app code. Lost your phone? Use a recovery code, or ask the owner to *Team & roles → Reset 2FA*.

Roles: **Owner** everything · **Operations** orders, quotes, customers, catalog, suppliers · **Sales** quotes, customers, read-only orders.

---
## 1. Daily routine (Dashboard)
The dashboard shows today's orders and new quotes, **pending advances**, **proofs pending**, **due deliveries** and (owner) 30-day revenue and gross margin. The bell (top right) tells you about new orders, quotes, payment proofs and proof approvals.

Morning: open **Orders → "New / artwork"** tab → verify payments → send proofs. Then **Quotes → Inbox** → answer new requests.

## 2. Orders
**Sales → Orders.** Tabs: New/artwork · Awaiting proof approval · In production · Dispatched · Delivered.
Open an order:
- **Status** — change it and save; the customer gets the matching message (proof ready, in production, dispatched, delivered) and every change is written to the history.
- **Payment ledger** — a customer's uploaded screenshot appears as *Pending*. Check it against your bank/JazzCash app, press **Verify**. Only verified rows count as paid. Use *Record payment* for balances and COD collected.
- **Artwork & proofs** — view the customer's files; **Upload proof for customer** sends the proof link (status → Proof sent). The customer approves or requests changes from the link; you see the approval log with time and IP. Upload a new version if they ask for changes.
- **Supplier POs** — create a purchase order per job with supplier and cost (used for margin when the order was hand-quoted).
- **Dispatch** — fill courier + tracking no. (+ link), set status *Dispatched*; the customer receives it.
- **Send message** — pick any template; email is queued and you get an **Open WhatsApp** button with the message filled in.
- **Invoice PDF** and **Customer links** (tracking / proof / payment pages) are in the header.

## 3. Quotes (RFQ)
**Sales → Quotes.** *Inbox* = new + quoted. Open a request → add **line items** (description, qty, amount) → **Send quote**. The customer gets a link + PDF, valid for the number of days in Settings. When they **Accept** online an order with an advance invoice is created automatically; or press **Convert to order** yourself. *Saved from calculator* tab shows quotes customers created themselves (good leads to follow up).

## 4. Prices (owner)
**Catalog & prices:**
- **Base prices** — one row per product × size × material × quantity tier. Edit *Sell* and *Cost* inline. A red margin badge means margin is below your target (Settings). Filters: product, tier, "below target margin".
- **Bulk % change** — paper rate hike? Choose % (and sell/cost) and optionally one product.
- **Export / Import CSV** — export, edit in Excel/Sheets, import (columns: product_slug, size_label, material_name, qty_min, price, cost). Bad rows are listed and skipped.
- **Print add-ons, Finishes, Die/plate charges, Add-ons, Delivery & city pages** — same idea. Delivery rows control fee, free-over amount and ETA; tick *City pages* to generate SEO landing pages (write unique local info).
- **Products** — sizes (mm), materials, MOQ, quantity chips, custom-size limits, specs (add tooltips for jargon like GSM/ply), photos, SEO.
The calculator, product pages, quotes and cart all read these tables live; prices already in carts are re-priced when the customer checks out. Customers never see cost prices.

## 5. Settings, content & reports
- **Site settings** — contact details, advance %, COD limit, quote validity, rounding, tax toggle, rush %, production days, sample kit price/credit, payment account details, analytics IDs.
- **Content** — pages (industries, policies), blog, FAQs, testimonials (only shown with permission ticked), gallery, **message templates** (placeholders listed on the edit form; untick *auto-send* to make a template manual-only).
- **Customers** — history, lifetime value, repeat flag, tags, credit status.
- **Operations** — suppliers (lead time, quality notes), purchase orders, expenses.
- **Reports** (owner) — monthly P&L and cash-flow, margin per product and per order, top customers, UTM sources, **reorder-due list** (with WhatsApp links; reminders also go out automatically 3–4 weeks after delivery).
- **Audit log** (owner) — who changed what and when. **Team & roles** — add staff, reset 2FA.
