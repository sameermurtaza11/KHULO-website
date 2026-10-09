<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\ContentPage;
use App\Models\DeliveryRate;
use App\Models\Product;

class SitemapController extends Controller
{
    public function sitemap()
    {
        $urls = collect([
            [url('/'), now(), '1.0'], [route('products'), now(), '0.8'], [route('pricing'), now(), '0.8'], [route('sample-kit'), now(), '0.7'],
            [route('quote.create'), now(), '0.7'], [route('gallery'), now(), '0.5'], [route('blog'), now(), '0.6'], [route('faq'), now(), '0.5'],
            [route('contact'), now(), '0.5'], [route('track'), now(), '0.3'],
        ]);
        $products = Product::active()->where('type', 'custom')->get();
        foreach ($products as $p) {
            $urls->push([url('/'.$p->slug), $p->updated_at, '0.9']);
        }
        foreach (DeliveryRate::where('has_page', true)->where('is_active', true)->get() as $c) {
            foreach ($products as $p) {
                $urls->push([url('/'.$p->slug.'-'.$c->slug), $c->updated_at, '0.7']);
            }
        }
        foreach (ContentPage::where('is_active', true)->get() as $pg) {
            $urls->push([url('/'.$pg->slug), $pg->updated_at, $pg->type === 'industry' ? '0.7' : '0.4']);
        }
        foreach (BlogPost::published()->get() as $b) {
            $urls->push([route('blog.show', $b->slug), $b->updated_at, '0.6']);
        }

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $txt = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /cart\nDisallow: /checkout\nDisallow: /order/\nDisallow: /track/\nDisallow: /proof/\nDisallow: /quote/\nDisallow: /account\nDisallow: /price\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($txt, 200, ['Content-Type' => 'text/plain']);
    }
}
