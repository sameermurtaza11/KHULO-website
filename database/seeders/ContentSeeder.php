<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\ContentPage;
use App\Models\Faq;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->industries();
        $this->policies();
        $this->faqs();
        $this->blog();
    }

    private function industries(): void
    {
        $rows = [
            ['instagram-sellers', 'Packaging for Instagram sellers', 'mailer-boxes',
                'Look like a real brand from your very first parcel',
                'Your customers judge you the second the parcel arrives. Start with just 50 printed mailer boxes — no big stock risk.',
                '<p>Most Instagram sellers start by reusing plain brown boxes and plastic bags. It works — until a customer posts an unboxing video. A printed mailer with your logo, a sticker seal and a thank-you card turns every delivery into free content.</p><h2>What most Instagram sellers order first</h2><ul><li><strong>Mailer boxes (Medium)</strong> — fit a dress or a skincare set, ship flat.</li><li><strong>Sticker seals</strong> — the cheapest way to brand a plain box.</li><li><strong>Thank-you cards</strong> with your Instagram handle and a discount code for the next order.</li></ul><p>Start small: <strong>MOQ is only 50 boxes</strong>. When a product takes off, reorder in one click with your saved artwork.</p>',
                [['How many boxes should I order first?', 'Start with 100 so the print cost per box drops, or 50 if you are still testing. You can reorder in one click.'], ['I do not have a designer — can you help?', 'Upload your logo and we do a free design check and send a proof within 24 hours.']]],
            ['daraz-sellers', 'Packaging for Daraz sellers', 'custom-courier-bags',
                'Cut returns and damaged parcels on Daraz',
                'Right-sized, tamper-evident packaging reduces damage claims and keeps shipping weight low.',
                '<p>On Daraz and other marketplaces, damaged or tampered parcels become returns — and returns eat your margin. The fix is usually simple: pack to the right size and seal it so it cannot be opened without showing it.</p><h2>What works for marketplace sellers</h2><ul><li><strong>Courier / flyer bags</strong> for clothing, scarves and light accessories — very light, so shipping cost stays low.</li><li><strong>Mailer boxes</strong> for fragile or gift items.</li><li><strong>Printed tape</strong> as a tamper-evident seal.</li></ul><p>Use the size guide on each product page and always add 10–15 mm of room around the product.</p>',
                [['Which bag size fits a kurta?', 'A folded kurta usually fits the Large courier bag (300×380 mm). Use “custom size” if you need exact dimensions.']]],
            ['bakeries', 'Packaging for bakeries & cake shops', 'pizza-cake-boxes',
                'Cake boxes that look as good as the cake',
                'Printed cake and pastry boxes and paper bags for bakeries in Islamabad and Rawalpindi.',
                '<p>A cake travels from your counter to a birthday table, and the box is the first thing guests see. Printed cake boxes with your logo advertise your bakery at every celebration.</p><h2>Popular choices</h2><ul><li><strong>Cake boxes (1 lb, 2 lb)</strong> in kraft or white.</li><li><strong>Paper bags</strong> for pastries and cookies.</li><li><strong>Sticker seals</strong> to close the box.</li></ul><p><strong>Food safety note:</strong> our boxes are outer packaging — use a grease-proof liner or paper inside. Need food-grade coated boxes? Ask for a custom quote.</p>',
                [['Are the boxes food-safe?', 'They are outer packaging. Use a grease-proof liner or butter paper for direct food contact. For food-grade coated boxes, request a custom quote.']]],
            ['restaurants', 'Packaging for restaurants & cloud kitchens', 'pizza-cake-boxes',
                'Takeaway packaging that keeps your brand on every table',
                'Printed pizza boxes and paper bags in bulk with repeat-order pricing for restaurants.',
                '<p>For takeaway and delivery, packaging is your only marketing at the customer\'s door. Pizza boxes, burger boxes and paper bags with a simple one-colour logo keep costs low while keeping your brand visible.</p><h2>How restaurants order</h2><ul><li>Start with a sample order of 250–500 boxes.</li><li>Use <strong>Get a quote</strong> for regular monthly volumes — we offer a standing price for repeat orders.</li><li>Set a reminder: we message you 3–4 weeks after delivery so you never run out.</li></ul>',
                [['Can I get monthly supply?', 'Yes. Send a quote request with your monthly quantity and we will agree a repeat-order price and schedule.']]],
            ['skincare-brands', 'Packaging for skincare & beauty brands', 'mailer-boxes',
                'An unboxing experience that matches your price tag',
                'Premium mailer boxes with inside print, tissue and thank-you cards for skincare brands.',
                '<p>Skincare is bought on trust. A well-made box with printed inside, a tissue wrap and a care card tells the customer the product inside is worth its price.</p><h2>Our suggested starter setup</h2><ul><li>White or kraft <strong>mailer box</strong> with full-colour print and optional <strong>inside print</strong>.</li><li><strong>Matt lamination</strong> for a soft, premium feel.</li><li><strong>Thank-you / care card</strong> explaining how to use the product.</li></ul>',
                [['Can I print on the inside of the box?', 'Yes — choose “Full-colour + inside print” in the configurator.']]],
            ['clothing-brands', 'Packaging for clothing brands', 'custom-courier-bags',
                'Poly mailers and paper bags that carry your label',
                'Courier bags, paper bags and mailers for clothing brands — from first drop to full season.',
                '<p>Clothing brands ship two ways: in poly courier bags for speed and low cost, and in premium paper bags or boxes for gifting and stores. Matching your packaging colours to your label makes the brand feel consistent everywhere.</p><h2>A simple packaging stack</h2><ul><li><strong>Courier bags</strong> for everyday orders.</li><li><strong>Paper bags</strong> for in-store and exhibition sales.</li><li><strong>Mailer boxes</strong> for premium or gift orders.</li></ul>',
                [['Which size courier bag for a t-shirt?', 'Medium (250×300 mm) fits a folded t-shirt comfortably.']]],
        ];
        foreach ($rows as $i => [$slug, $title, $product, $hero, $sub, $body, $faqs]) {
            ContentPage::updateOrCreate(['slug' => 'for-'.$slug], [
                'type' => 'industry', 'title' => $title, 'hero_heading' => $hero, 'hero_sub' => $sub, 'body' => $body, 'product_slug' => $product,
                'meta_title' => $title.' | KHULO', 'meta_description' => $sub, 'sort' => $i, 'is_active' => true,
                'faqs' => array_map(fn ($f) => ['q' => $f[0], 'a' => $f[1]], $faqs),
            ]);
        }
    }

    private function policies(): void
    {
        $rows = [
            ['shipping-policy', 'policy', 'Shipping & delivery policy', '<h2>Production time</h2><p>Standard production takes <strong>5–7 working days</strong> after your artwork proof is approved and the advance payment is verified. Rush production (3 working days) is available on most products for an extra charge shown in the price calculator.</p><h2>Delivery</h2><ul><li><strong>Islamabad & Rawalpindi:</strong> same-day delivery by our rider once your order is ready.</li><li><strong>Other cities:</strong> dispatched by courier (Leopards / TCS / PostEx) — usually 2–5 days.</li></ul><p>The delivery fee is always shown before you place your order. There are no hidden charges.</p><h2>Tracking</h2><p>Use the <a href="/track">Track order</a> page with your order number and phone number.</p>'],
            ['returns-and-reprint-policy', 'policy', 'Returns & reprint policy', '<h2>Our reprint promise</h2><p>If your order arrives with a <strong>printing mistake that does not match the approved proof</strong>, a wrong size, or damaged goods, we will reprint or replace it at our cost. Send photos within <strong>3 days of delivery</strong> on WhatsApp.</p><h2>What is not covered</h2><ul><li>Mistakes that were in the artwork you approved (spelling, wrong phone number, low-resolution images).</li><li>Small natural variation in colour between screen and print.</li><li>Custom-printed items cannot be returned for change of mind.</li></ul><p>Always check your proof carefully — production starts only after you approve.</p>'],
            ['privacy-policy', 'policy', 'Privacy policy', '<p>We collect only what we need to make and deliver your order: your name, phone number, city, delivery address, optional email and the artwork you upload.</p><h2>How we use it</h2><ul><li>To process your order and send updates by WhatsApp / email.</li><li>To improve the website using analytics (Google Analytics, Meta Pixel, Microsoft Clarity).</li></ul><h2>Your artwork</h2><p>Artwork files are stored privately and are only accessible to our team and our printing partners for your job.</p><h2>Your rights</h2><p>Ask us on WhatsApp or by email and we will delete your account data.</p>'],
            ['terms-and-conditions', 'policy', 'Terms & conditions', '<h2>Prices</h2><p>Prices shown are estimates and are confirmed after our artwork check. Quotes are valid for 7 days because paper rates change.</p><h2>Payment</h2><p>Custom printed orders need a minimum 50% advance. Production starts after the advance is verified and the proof is approved.</p><h2>Artwork</h2><p>You confirm that you own the rights to the artwork you upload.</p><h2>Delivery</h2><p>Delivery times are estimates and may change due to courier delays.</p>'],
            ['about', 'page', 'About KHULO', '<p>KHULO (کھولو — “open”) is a custom packaging brand based in Islamabad and Rawalpindi. We help e-commerce sellers, D2C brands, bakeries and restaurants get beautiful, branded packaging <strong>without the 5,000-piece minimum</strong> that traditional printers demand.</p><h2>How we work</h2><p>We work with trusted production partners in Lahore, Gujranwala and Pindi. You get an instant online price, a free artwork check and a proof within 24 hours — and our team in Islamabad stays on WhatsApp from order to delivery.</p><h2>Why “KHULO”?</h2><p>Because the unboxing moment is when your customer opens your brand. We want that moment to be great.</p>'],
        ];
        foreach ($rows as $i => [$slug, $type, $title, $body]) {
            ContentPage::updateOrCreate(['slug' => $slug], ['type' => $type, 'title' => $title, 'body' => $body, 'meta_title' => $title.' | KHULO', 'meta_description' => strip_tags(substr($body, 0, 150)), 'sort' => $i, 'is_active' => true]);
        }
    }

    private function faqs(): void
    {
        $rows = [
            ['home', 'What is the minimum order quantity?', 'Most products start at 50–100 pieces, so you can test your packaging without a big stock risk.'],
            ['home', 'How long does production take?', 'Standard production is 5–7 working days after you approve the proof and the advance is verified. Rush (3 days) is available for most products.'],
            ['home', 'Do I need a designer?', 'No. Upload your logo or send a rough idea — we do a free design check and send a proof within 24 hours. You approve before we print.'],
            ['home', 'How do I pay?', 'Pay by bank transfer / Raast, JazzCash or Easypaisa. Custom printed orders need a 50% advance; small stock orders can be cash on delivery.'],
            ['home', 'What if the print is wrong?', 'If your order does not match the approved proof, we reprint it at our cost. See our reprint policy.'],
            ['faq', 'Can I get a sample before ordering?', 'Yes — order the sample kit. Its price is credited against your next order.'],
            ['faq', 'Can I order a custom size?', 'Yes. Choose “custom size” in the calculator and enter the dimensions in mm. We price it in the nearest size bracket and confirm after the artwork check.'],
            ['faq', 'How does the price estimate work?', 'It comes from our live price list: material × size × print × quantity, plus a one-time die / plate charge and delivery. It is confirmed after our artwork check.'],
            ['faq', 'Do you deliver outside Islamabad and Rawalpindi?', 'Yes — nationwide by courier. The delivery fee and estimated date are shown before you pay.'],
            ['faq', 'How do I track my order?', 'Use the Track order page with your order number and phone number.'],
            ['faq', 'Can I reorder?', 'Yes. We save your order and your artwork, so you can reorder in one click from the link in your delivery message.'],
            ['pricing', 'Why is there a die / plate charge?', 'A die (for cutting) or printing plate is made once for your size and design. It is a one-time charge and is not repeated on reorders of the same size.'],
            ['pricing', 'Are the prices final?', 'Prices are estimates valid for 7 days. We confirm them after checking your artwork.'],
            ['pricing', 'Why does the price per piece drop with quantity?', 'Setup costs are shared over more pieces — see the price-break table on each product page.'],
        ];
        foreach ($rows as $i => [$page, $q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['page' => $page, 'answer' => $a, 'sort' => $i, 'is_active' => true]);
        }
    }

    private function blog(): void
    {
        $posts = [
            ['box-size-guide-for-daraz-sellers', 'Box size guide for Daraz sellers', 'How to pick the right box size so your parcels arrive safe — and cheap to ship.',
                '<p>Choosing the wrong box size is the most common (and most expensive) packaging mistake. Too big and you pay for empty air and extra filler; too small and the product gets crushed.</p><h2>Step 1: measure the product, not the old box</h2><p>Measure length, width and height of your <em>packed</em> product in millimetres. Add <strong>10–15 mm</strong> on every side for padding.</p><h2>Step 2: pick a style</h2><ul><li><strong>Mailer box</strong> for fragile or gift items.</li><li><strong>Courier bag</strong> for soft goods like clothes.</li></ul><h2>Step 3: check weight</h2><p>Courier charges are based on the higher of actual and volumetric weight. A smaller box can save you Rs 50–100 on every parcel.</p><p>Not sure? Use the custom-size option in our calculator, or send us your product on WhatsApp.</p>'],
            ['how-to-design-unboxing-for-skincare-brands', 'How to design an unboxing experience for skincare brands', 'A simple 4-layer unboxing that makes a Rs 1,500 serum feel like a Rs 5,000 gift.',
                '<p>Skincare customers buy on trust, and the box is your first proof of quality. You do not need a big budget — you need a plan.</p><h2>Layer 1: the outer mailer</h2><p>A sturdy mailer with your logo and a bold colour.</p><h2>Layer 2: the inside print</h2><p>A short message or pattern inside the lid is the "wow" moment customers film.</p><h2>Layer 3: tissue and filler</h2><p>Branded tissue paper protects bottles and looks premium.</p><h2>Layer 4: the thank-you card</h2><p>Add usage instructions and your Instagram handle. A discount code for the next order boosts repeat sales.</p>'],
            ['kraft-vs-white-mailer-boxes', 'Kraft vs white mailer boxes: which should you choose?', 'Both are strong. Here is how the look, print result and price differ.',
                '<p><strong>Kraft brown</strong> looks natural, hides scuffs and is slightly cheaper. It suits earthy, minimal and eco-friendly brands. Bright colours print duller on kraft, so 1-colour logos in black or white look best.</p><p><strong>White</strong> shows colours exactly as designed, which makes it better for full-colour artwork, but it scuffs and shows dirt more easily.</p><h2>Rule of thumb</h2><ul><li>Logo only? Kraft.</li><li>Photos or bright gradients? White.</li></ul>'],
            ['courier-bag-thickness-guide', 'Courier bag thickness guide', 'What “60 micron” means and how thick your courier bag should be.',
                '<p>Courier bag thickness is measured in microns (one micron is a thousandth of a millimetre).</p><ul><li><strong>40–50 micron:</strong> very light items like scarves.</li><li><strong>60 micron:</strong> the standard for clothing and accessories.</li><li><strong>70+ micron:</strong> heavier or sharper items like shoes.</li></ul><p>Thicker is not always better: it costs more and adds weight. A good seal strip matters more than thickness for tamper protection.</p>'],
            ['packaging-cost-calculator-for-your-first-100-orders', 'Packaging cost calculator for your first 100 orders', 'How to work out your packaging cost per order before you invest.',
                '<p>Packaging is part of your cost of goods. Here is a simple way to budget your first 100 orders.</p><h2>The formula</h2><p><code>Cost per order = box + sticker + card + filler + delivery share</code></p><h2>Example</h2><ul><li>Printed mailer box (100 pcs): around Rs 100</li><li>Sticker seal: Rs 4</li><li>Thank-you card: Rs 8</li></ul><p>That is about Rs 112 per order — plus a one-time die charge. Use our online calculator to get your exact numbers in under a minute, with no signup.</p>'],
        ];
        foreach ($posts as $i => [$slug, $title, $excerpt, $body]) {
            BlogPost::updateOrCreate(['slug' => $slug], ['title' => $title, 'excerpt' => $excerpt, 'body' => $body, 'meta_title' => $title.' | KHULO', 'meta_description' => $excerpt, 'published_at' => now()->subDays(($i + 1) * 6)]);
        }
    }
}
