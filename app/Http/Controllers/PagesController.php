<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\ContentPage;
use App\Models\Customer;
use App\Models\DeliveryRate;
use App\Models\Faq;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\CartService;
use App\Services\NotificationService;
use App\Services\PricingEngine;
use App\Support\Antispam;
use App\Support\Seo;
use Illuminate\Http\Request;

class PagesController extends Controller
{
    public function home(PricingEngine $engine)
    {
        $products = Product::active()->where('type', 'custom')->get();
        $calc = $products->map(function ($p) use ($engine) {
            $d = $engine->defaults($p);
            $o = $engine->options($p);

            return ['slug' => $p->slug, 'name' => $p->name, 'moq' => $p->moq, 'default_size' => $d['size'], 'default_qty' => $d['qty'], 'qty_options' => $o['qty_options'],
                'sizes' => collect($o['sizes'])->map(fn ($s) => ['id' => $s['id'], 'label' => $s['label'].' ('.$s['dims'].')'])->all()];
        })->values();
        $faqs = Faq::where('page', 'home')->where('is_active', true)->orderBy('sort')->get();

        return view('home', [
            'products' => $products, 'calc' => $calc, 'faqs' => $faqs,
            'gallery' => GalleryItem::where('is_active', true)->orderBy('sort')->limit(9)->get(),
            'testimonials' => Testimonial::live()->limit(6)->get(),
            'cities' => DeliveryRate::active()->get(['city', 'slug']),
            'seo' => [
                'title' => 'KHULO — Custom Packaging with Low MOQ | Box khulo. Brand dikhao.',
                'description' => 'Instant price for custom mailer boxes, courier bags, paper bags & stickers. MOQ from 50 pcs, free design check, same-day delivery in Islamabad & Rawalpindi.',
                'jsonld' => [Seo::faq($faqs), ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'KHULO', 'url' => url('/')]],
            ],
        ]);
    }

    public function pricing()
    {
        $products = Product::active()->where('type', 'custom')->with(['sizes'])->get();
        $faqs = Faq::where('page', 'pricing')->where('is_active', true)->orderBy('sort')->get();
        $rows = $products->map(function ($p) {
            $min = $p->basePrices()->min('price');
            $max = $p->basePrices()->where('qty_min', $p->moq)->max('price') ?? $p->basePrices()->max('price');

            return ['product' => $p, 'from' => (float) $min, 'to' => (float) $max, 'die_from' => (float) $p->dieCharges()->where('amount', '>', 0)->min('amount')];
        });

        return view('pricing', [
            'rows' => $rows, 'faqs' => $faqs, 'cities' => DeliveryRate::active()->get(),
            'seo' => ['title' => 'Packaging Pricing & MOQ — transparent price ranges', 'description' => 'See MOQ, price ranges, die charges, production time and delivery for every KHULO product. Get your exact price in 60 seconds.', 'jsonld' => [Seo::faq($faqs)]],
        ]);
    }

    public function sampleKit(Request $request)
    {
        $kit = Product::where('type', 'sample_kit')->firstOrFail();

        return view('sample-kit', ['kit' => $kit, 'seo' => ['title' => 'Packaging Sample Kit — price credited on your next order', 'description' => $kit->short_description]]);
    }

    public function addSampleKit(CartService $cart)
    {
        $cart->addSampleKit();
        session()->flash('track_events', [['name' => 'sample_requested', 'params' => ['value' => (float) setting('sample_kit_price')]]]);

        return redirect()->route('cart');
    }

    public function gallery()
    {
        return view('gallery', ['items' => GalleryItem::where('is_active', true)->with('product')->orderBy('sort')->get(), 'testimonials' => Testimonial::live()->get(), 'seo' => ['title' => 'Our Work — real KHULO packaging orders', 'description' => 'See real packaging printed for Pakistani brands: mailer boxes, courier bags, paper bags and more.']]);
    }

    public function blog()
    {
        return view('blog.index', ['posts' => BlogPost::published()->paginate(12), 'seo' => ['title' => 'Packaging Blog — guides for online sellers', 'description' => 'Box size guides, unboxing ideas, material comparisons and packaging cost calculators for Pakistani online sellers.']]);
    }

    public function post(string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();

        return view('blog.show', [
            'post' => $post, 'related' => BlogPost::published()->where('id', '!=', $post->id)->limit(3)->get(),
            'seo' => ['title' => $post->meta_title ?: $post->title, 'description' => $post->meta_description ?: $post->excerpt, 'type' => 'article', 'jsonld' => [
                ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $post->title, 'datePublished' => $post->published_at->toIso8601String(), 'description' => $post->excerpt, 'author' => ['@type' => 'Organization', 'name' => 'KHULO']],
                Seo::breadcrumbs([['Home', url('/')], ['Blog', route('blog')], [$post->title, route('blog.show', $post->slug)]]),
            ]],
        ]);
    }

    public function faq()
    {
        $faqs = Faq::where('page', 'faq')->where('is_active', true)->orderBy('sort')->get();

        return view('faq', ['faqs' => $faqs, 'seo' => ['title' => 'FAQ — custom packaging questions answered', 'description' => 'MOQ, samples, custom sizes, payment, delivery and reprints — answers to common packaging questions.', 'jsonld' => [Seo::faq($faqs)]]]);
    }

    public function contact()
    {
        return view('contact', ['seo' => ['title' => 'Contact KHULO — WhatsApp, phone & address', 'description' => 'Talk to KHULO on WhatsApp, call us or send a message. Islamabad & Rawalpindi.']]);
    }

    public function contactSend(Request $request, NotificationService $notify)
    {
        Antispam::validate($request);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'string', fn ($a, $v, $fail) => Customer::isValidPhone($v) ?: $fail('Enter a valid mobile number like 0300-1234567.')],
            'message' => 'required|string|min:5|max:2000',
        ]);
        $notify->toAdmin('Website message from '.$data['name'], $data['message']."\n\nPhone: ".$data['phone']);

        return back()->with('status', 'Message sent — we will reply on WhatsApp shortly.');
    }

    public function lang(string $locale)
    {
        abort_unless(array_key_exists($locale, config('khulo.locales')), 404);
        session(['locale' => $locale]);

        return back();
    }

    /** Resolves /{slug}: product, industry/policy page, or a product × city landing page. */
    public function resolve(Request $request, string $slug, PricingEngine $engine)
    {
        if ($product = Product::active()->where('type', 'custom')->where('slug', $slug)->first()) {
            return app(ProductController::class)->show($request, $product, $engine);
        }
        if ($page = ContentPage::where('slug', $slug)->where('is_active', true)->first()) {
            return $this->contentPage($page);
        }
        foreach (DeliveryRate::where('has_page', true)->where('is_active', true)->get() as $city) {
            if (str_ends_with($slug, '-'.$city->slug)) {
                $productSlug = substr($slug, 0, -strlen('-'.$city->slug));
                if ($product = Product::active()->where('type', 'custom')->where('slug', $productSlug)->first()) {
                    return app(ProductController::class)->show($request, $product, $engine, $city);
                }
            }
        }
        abort(404);
    }

    private function contentPage(ContentPage $page)
    {
        $product = $page->product_slug ? Product::where('slug', $page->product_slug)->first() : null;
        $faqs = collect($page->faqs ?? []);

        return view($page->type === 'industry' ? 'pages.industry' : 'pages.content', [
            'page' => $page, 'product' => $product, 'faqs' => $faqs,
            'seo' => ['title' => $page->meta_title ?: $page->title, 'description' => $page->meta_description ?: $page->hero_sub, 'jsonld' => array_filter([
                $faqs->isNotEmpty() ? Seo::faq($faqs) : null,
                Seo::breadcrumbs([['Home', url('/')], [$page->title, url('/'.$page->slug)]]),
            ])],
        ]);
    }
}
