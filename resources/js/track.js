// Thin wrapper that fans an event out to GA4, Meta Pixel and the dataLayer.
export function track(event, params = {}) {
    try {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ event, ...params });
        if (typeof window.gtag === 'function') window.gtag('event', event, params);
        if (typeof window.fbq === 'function') {
            const map = {
                add_to_cart: 'AddToCart', checkout_started: 'InitiateCheckout', order_placed: 'Purchase',
                rfq_submitted: 'Lead', whatsapp_click: 'Contact', sample_requested: 'Lead', quote_saved: 'AddToWishlist',
            };
            if (map[event]) window.fbq('track', map[event], params.value ? { value: params.value, currency: 'PKR' } : {});
            else window.fbq('trackCustom', event, params);
        }
    } catch (e) { /* tracking must never break the page */ }
}
