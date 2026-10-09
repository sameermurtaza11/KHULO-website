<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Supplier;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PricingEngine;
use Illuminate\Database\Seeder;

/** Demo customers, orders and quotes so the admin dashboard has something to show. Local only. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'ops@khulo.pk'], ['name' => 'Ops Demo', 'password' => 'password', 'role' => 'ops']);
        User::firstOrCreate(['email' => 'sales@khulo.pk'], ['name' => 'Sales Demo', 'password' => 'password', 'role' => 'sales']);

        $suppliers = [
            ['Gujranwala Corrugators', 'Mr. Tariq', '0300-1111111', 'Gujranwala', 'Mailer & pizza boxes', 5],
            ['Lahore Poly Works', 'Ms. Sana', '0300-2222222', 'Lahore', 'Courier bags', 4],
            ['Pindi Press', 'Mr. Faisal', '0300-3333333', 'Rawalpindi', 'Stickers, cards, paper bags', 3],
        ];
        foreach ($suppliers as [$n, $c, $ph, $city, $spec, $lead]) {
            Supplier::firstOrCreate(['name' => $n], ['contact_name' => $c, 'phone' => $ph, 'city' => $city, 'specialties' => $spec, 'lead_time_days' => $lead]);
        }

        $engine = app(PricingEngine::class);
        $people = [
            ['Ayesha Khan', '03001230001', 'islamabad', ['instagram']],
            ['Bilal Ahmed', '03001230002', 'rawalpindi', ['brand']],
            ['Pindi Pizza House', '03001230003', 'rawalpindi', ['restaurant']],
            ['Sweet Crumbs Bakery', '03001230004', 'islamabad', ['bakery']],
            ['Zara Boutique', '03001230005', 'lahore', ['brand']],
        ];
        $statuses = ['delivered', 'delivered', 'in_production', 'proof_sent', 'received'];
        $slugs = ['mailer-boxes', 'custom-courier-bags', 'pizza-cake-boxes', 'paper-bags', 'mailer-boxes'];

        foreach ($people as $i => [$name, $phone, $city, $tags]) {
            $customer = Customer::firstOrCreate(['phone' => $phone], ['name' => $name, 'city' => ucfirst($city), 'tags' => $tags, 'email' => null]);
            if ($customer->orders()->exists()) {
                continue;
            }
            $product = Product::where('slug', $slugs[$i])->first();
            $q = $engine->quote($product, ['qty' => [100, 250, 500, 250, 100][$i], 'city' => $city]);
            $total = $q['total'];
            $pct = 50;
            $order = Order::create([
                'customer_id' => $customer->id, 'status' => 'received', 'name' => $name, 'phone' => $phone, 'city' => ucfirst($city),
                'address' => 'House 12, Street 4, Demo Town', 'payment_method' => 'bank',
                'items_total' => $q['items_total'], 'die_total' => $q['die_charge'], 'addons_total' => $q['addons_total'], 'delivery_fee' => $q['delivery_fee'],
                'total' => $total, 'advance_percent' => $pct, 'advance_required' => ceil($total * $pct / 100 / 5) * 5, 'cost_total' => $q['internal']['cost_total'],
                'utm' => ['utm_source' => ['instagram', 'google', 'whatsapp', 'instagram', 'facebook'][$i]], 'created_at' => now()->subDays(30 - $i * 5),
            ]);
            $order->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name, 'config' => $q['config'], 'qty' => $q['qty'], 'unit_price' => $q['unit_price'],
                'line_total' => $q['items_total'], 'die_charge' => $q['die_charge'], 'addons_total' => $q['addons_total'], 'cost_total' => $q['internal']['cost_total'], 'is_printed' => true,
            ]);
            $order->payments()->create(['type' => 'advance', 'method' => 'bank', 'amount' => $order->advance_required, 'status' => 'verified', 'paid_at' => $order->created_at, 'txn_id' => 'DEMO'.$i]);
            if ($statuses[$i] === 'delivered') {
                $order->payments()->create(['type' => 'balance', 'method' => 'cod', 'amount' => $total - $order->advance_required, 'status' => 'verified', 'paid_at' => $order->created_at->addDays(8)]);
            }
            Order::withoutEvents(fn () => $order->forceFill(['status' => $statuses[$i], 'delivered_at' => $statuses[$i] === 'delivered' ? $order->created_at->addDays(8) : null])->saveQuietly());
            $order->history()->create(['status' => $statuses[$i], 'note' => 'Demo data']);
        }

        $product = Product::where('slug', 'mailer-boxes')->first();
        $q = $engine->quote($product, ['qty' => 500]);
        Quote::firstOrCreate(['phone' => '03001230099', 'source' => 'rfq'], [
            'status' => 'new', 'name' => 'Demo Restaurant', 'city' => 'Rawalpindi', 'product_label' => 'Pizza boxes + paper bags', 'quantity' => 2000,
            'notes' => 'Need monthly supply, logo attached later.', 'deadline' => now()->addDays(14),
        ]);
        Quote::firstOrCreate(['phone' => '03001230098', 'source' => 'configurator'], [
            'status' => 'draft', 'name' => null, 'product_id' => $product->id, 'config' => $q['config'], 'pricing' => $this->publicPricing($q, $engine), 'quantity' => 500,
            'valid_until' => now()->addDays(7),
        ]);

        Expense::firstOrCreate(['description' => 'Meta ads (demo)'], ['spent_on' => now()->subDays(10), 'category' => 'ads', 'amount' => 12000]);
        Expense::firstOrCreate(['description' => 'Rider fuel (demo)'], ['spent_on' => now()->subDays(5), 'category' => 'delivery', 'amount' => 3500]);
    }

    private function publicPricing(array $q, PricingEngine $engine): array
    {
        return $engine->publicView($q);
    }
}
