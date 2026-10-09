import { track } from './track';

/**
 * Product configurator. Price maths lives on the server (POST /price) so the browser can
 * never show a price that differs from the one the order will be created with.
 */
export default (cfg) => ({
    o: cfg.options,
    s: cfg.state,
    q: cfg.quote,
    slug: cfg.slug,
    sheet: false,
    loading: false,
    started: false,
    saved: null,
    saving: false,
    customQty: '',
    _t: null,
    _ctl: null,

    init() {
        this.$watch('s', () => { this.markStarted(); this.debounce(); }, { deep: true });
        this.$watch('sheet', (v) => document.body.classList.toggle('overflow-hidden', v && window.innerWidth < 1024));
        track('quote_viewed', { product: this.slug, value: this.q?.total });
    },

    markStarted() {
        if (!this.started) { this.started = true; track('configurator_started', { product: this.slug }); }
        this.saved = null;
    },

    debounce() {
        clearTimeout(this._t);
        this.loading = true;
        this._t = setTimeout(() => this.refresh(), 180);
    },

    async refresh() {
        this._ctl?.abort();
        this._ctl = new AbortController();
        try {
            const r = await fetch(cfg.priceUrl, {
                method: 'POST', signal: this._ctl.signal,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ product: this.slug, ...this.s }),
            });
            this.q = await r.json();
        } catch (e) { if (e.name === 'AbortError') return; }
        this.loading = false;
    },

    get ok() { return this.q && this.q.ok; },
    get isCustomSize() { return this.s.size === 'custom'; },
    get payload() { return JSON.stringify(this.s); },
    fmt(n) { return new Intl.NumberFormat('en-PK').format(Math.round(n * 100) / 100); },
    rs(n) { return n === null || n === undefined ? '—' : 'Rs ' + this.fmt(n); },

    setQty(n) { this.s.qty = n; this.customQty = ''; },
    applyCustomQty() {
        const n = parseInt(this.customQty, 10);
        if (n > 0) this.s.qty = n;
    },
    toggleAddon(slug) {
        const i = this.s.addons.indexOf(slug);
        if (i >= 0) this.s.addons.splice(i, 1); else this.s.addons.push(slug);
    },

    whatsappText() {
        const c = this.q?.config;
        if (!c) return `Salam! I want a price for ${cfg.name}.`;
        const lines = [
            `Salam KHULO! I want to order *${cfg.name}*`,
            `Size: ${c.size_label}`, `Material: ${c.material_label}`, `Print: ${c.print_label}`,
        ];
        if (c.finish && c.finish !== 'none') lines.push(`Finish: ${c.finish_label}`);
        if (c.addon_labels?.length) lines.push(`Add-ons: ${c.addon_labels.join(', ')}`);
        lines.push(`Qty: ${c.qty}`);
        if (this.q.total) lines.push(`Estimate: ${this.rs(this.q.total)}${this.q.delivery_fee === null ? ' + delivery' : ''}`);
        lines.push(this.saved ? this.saved.url : window.location.href);
        return lines.join('\n');
    },

    async whatsapp() {
        track('whatsapp_click', { where: 'configurator', product: this.slug });
        window.open(`${cfg.waBase}?text=${encodeURIComponent(this.whatsappText())}`, '_blank', 'noopener');
    },

    async save() {
        if (this.saved || !this.ok) return this.saved;
        this.saving = true;
        try {
            const r = await fetch(cfg.saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
                body: JSON.stringify({ product: this.slug, ...this.s }),
            });
            if (r.ok) { this.saved = await r.json(); track('quote_saved', { product: this.slug, value: this.q.total }); }
        } catch (e) { /* ignore */ }
        this.saving = false;
        return this.saved;
    },

    async pdf() {
        const s = await this.save();
        if (s) window.location.href = s.pdf_url;
    },

    addToCart(e) {
        track('add_to_cart', { product: this.slug, value: this.q?.total, currency: 'PKR' });
        e.target.closest('form').submit();
    },
});
