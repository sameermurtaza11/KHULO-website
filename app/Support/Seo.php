<?php

namespace App\Support;

use App\Models\Product;
use App\Services\Settings;

/** Builders for the Schema.org JSON-LD blocks (Product/Offer, LocalBusiness, FAQPage, BreadcrumbList). */
class Seo
{
    public static function localBusiness(): array
    {
        $same = array_values(array_filter([Settings::get('instagram'), Settings::get('facebook'), Settings::get('google_business_url')]));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#business',
            'name' => Settings::get('site_name', 'KHULO'),
            'description' => 'Custom packaging with low MOQ — mailer boxes, courier bags, paper bags and more. Islamabad & Rawalpindi.',
            'url' => url('/'),
            'telephone' => Settings::get('phone'),
            'email' => Settings::get('email'),
            'image' => asset('images/og-default.png'),
            'priceRange' => 'Rs',
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Islamabad', 'addressCountry' => 'PK', 'streetAddress' => Settings::get('address')],
            'areaServed' => ['Islamabad', 'Rawalpindi', 'Pakistan'],
            'openingHours' => Settings::get('hours'),
            'sameAs' => $same ?: null,
        ]);
    }

    public static function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1],
            ])->all(),
        ];
    }

    public static function faq(iterable $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($items)->map(fn ($f) => [
                '@type' => 'Question',
                'name' => is_array($f) ? ($f['q'] ?? $f['question']) : $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => is_array($f) ? ($f['a'] ?? $f['answer']) : $f->answer],
            ])->values()->all(),
        ];
    }

    public static function product(Product $p, ?array $quote = null): array
    {
        $reviews = $p->reviews()->get();
        $low = (float) ($p->from_price ?? 0);
        $high = $quote['breaks'][0]['unit'] ?? $low;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $p->name,
            'description' => $p->short_description,
            'image' => $p->image ? Img::url($p->image) : asset('images/og-default.png'),
            'brand' => ['@type' => 'Brand', 'name' => Settings::get('site_name', 'KHULO')],
            'offers' => [
                '@type' => 'AggregateOffer', 'priceCurrency' => 'PKR', 'lowPrice' => $low, 'highPrice' => max($low, (float) $high),
                'offerCount' => $p->basePrices()->count(), 'availability' => 'https://schema.org/InStock', 'url' => $p->url(),
                'priceValidUntil' => now()->addDays(Settings::int('quote_validity_days', 7))->toDateString(),
            ],
            'aggregateRating' => $reviews->count() ? ['@type' => 'AggregateRating', 'ratingValue' => round($reviews->avg('rating'), 1), 'reviewCount' => $reviews->count()] : null,
        ]);
    }
}
