import Alpine from 'alpinejs';
import configurator from './configurator';
import { track } from './track';

window.Alpine = Alpine;
window.khuloTrack = track;

Alpine.data('configurator', configurator);

Alpine.data('calculator', (cfg) => ({
    products: cfg.products,
    slug: cfg.products[0].slug,
    sizeId: null,
    qty: 250,
    city: '',
    q: null,
    loading: false,
    started: false,
    get product() { return this.products.find((p) => p.slug === this.slug); },
    init() {
        this.pick();
        this.$watch('slug', () => this.pick());
        this.$watch('sizeId', () => this.calc());
        this.$watch('qty', () => this.calc());
    },
    pick() {
        this.sizeId = this.product.default_size;
        this.qty = this.product.default_qty;
        this.calc();
    },
    async calc() {
        if (!this.started) { this.started = true; track('configurator_started', { product: this.slug, source: 'home_calculator' }); }
        this.loading = true;
        try {
            const r = await fetch(cfg.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ product: this.slug, size: this.sizeId, qty: Number(this.qty), city: this.city || null }),
            });
            this.q = await r.json();
        } catch (e) { this.q = null; }
        this.loading = false;
    },
    fmt(n) { return new Intl.NumberFormat('en-PK').format(Math.round(n)); },
}));

Alpine.data('copyLink', (url) => ({
    copied: false,
    async copy() {
        try { await navigator.clipboard.writeText(url); this.copied = true; setTimeout(() => (this.copied = false), 2000); } catch (e) { window.prompt('Copy link', url); }
    },
}));

Alpine.start();

// Declarative tracking: <a data-track="whatsapp_click" data-track-params='{"where":"hero"}'>
document.addEventListener('click', (e) => {
    const el = e.target.closest('[data-track]');
    if (!el) return;
    let params = {};
    try { params = JSON.parse(el.dataset.trackParams || '{}'); } catch (err) { /* ignore */ }
    track(el.dataset.track, params);
});

// Prevent double submits and give instant feedback on forms
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (!(f instanceof HTMLFormElement) || f.dataset.noLock !== undefined) return;
    const btn = f.querySelector('button[type=submit]:not([data-no-lock])');
    if (btn) { setTimeout(() => { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = '…'; }, 0); }
});
