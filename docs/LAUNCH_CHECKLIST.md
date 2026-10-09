# Launch checklist

## Brand checks (not verified in the brief)
- [ ] Domain: khulo.pk / getkhulo.com / khulo.store
- [ ] Instagram + Facebook handle, SECP name availability, IPO-Pakistan trademark search, Google "Khulo packaging"
- Alternates if taken: Dabba Lab, Pindi Pack (rename in Admin → Settings → brand name; logo files are in `public/brand`)

## Content to prepare (client)
- [ ] Real product photos on kraft/neutral backgrounds → Admin → Products (main + gallery; auto-converted to WebP)
- [ ] 6–9 real orders → Admin → Gallery; 5–10 real testimonials with permission → Admin → Testimonials (hidden until permission is ticked)
- [ ] Supplier price sheets → import in Admin → Base prices (CSV) and set cost prices
- [ ] Supplier lead times → Admin → Suppliers; production days in Settings
- [ ] Policies, FAQ answers, real address / phone / WhatsApp → Settings
- [ ] Bank / Raast / JazzCash / Easypaisa details → Settings

## Go-live
- [ ] Change owner password, enrol 2FA for everyone, create ops/sales users
- [ ] GA4, Meta Pixel (+ Conversions API token), Clarity IDs in Settings; verify events in GA4 DebugView
- [ ] Search Console verification + submit `/sitemap.xml`; link Google Business Profile
- [ ] SEO: unique meta per page (Admin → Pages / Products), city pages enabled only with real local info
- [ ] Backup + restore test, Sentry DSN, uptime monitor
- [ ] Place a test order on a phone, verify payment, send proof, approve, dispatch
