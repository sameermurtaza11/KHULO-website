<x-filament-panels::page>
@php($d = $this->getData())
@php($target = (float) setting('margin_target', 20))
<style>.rt{width:100%;font-size:.875rem}.rt th{text-align:left;padding:.5rem .75rem;font-weight:600;border-bottom:1px solid rgba(120,113,108,.3)}.rt td{padding:.5rem .75rem;border-bottom:1px solid rgba(120,113,108,.15)}.rt .r{text-align:right}.bad{color:#b91c1c;font-weight:600}</style>

<x-filament::section heading="Monthly P&L and cash-flow (last 6 months)" description="Revenue excludes tax and delivery. Cost = checkout cost price, or supplier POs for hand-quoted jobs.">
  <div class="overflow-x-auto"><table class="rt"><thead><tr><th>Month</th><th class="r">Orders</th><th class="r">Revenue</th><th class="r">Cost of goods</th><th class="r">Gross profit</th><th class="r">Expenses</th><th class="r">Net profit</th><th class="r">Cash in</th><th class="r">Cash out</th><th class="r">Net cash</th></tr></thead><tbody>
  @foreach($d['pnl'] as $m)<tr><td>{{ $m['month'] }}</td><td class="r">{{ $m['orders'] }}</td><td class="r">{{ rs($m['revenue']) }}</td><td class="r">{{ rs($m['cogs']) }}</td><td class="r">{{ rs($m['gross']) }}</td><td class="r">{{ rs($m['expenses']) }}</td><td class="r {{ $m['net'] < 0 ? 'bad' : '' }}">{{ rs($m['net']) }}</td><td class="r">{{ rs($m['cash_in']) }}</td><td class="r">{{ rs($m['cash_out']) }}</td><td class="r {{ $m['cash_net'] < 0 ? 'bad' : '' }}">{{ rs($m['cash_net']) }}</td></tr>@endforeach
  </tbody></table></div>
</x-filament::section>

<x-filament::section heading="Margin per product">
  <div class="overflow-x-auto"><table class="rt"><thead><tr><th>Product</th><th class="r">Units</th><th class="r">Revenue</th><th class="r">Cost</th><th class="r">Margin</th><th class="r">%</th></tr></thead><tbody>
  @forelse($d['products'] as $p)<tr><td>{{ $p['name'] }}</td><td class="r">{{ number_format($p['qty']) }}</td><td class="r">{{ rs($p['revenue']) }}</td><td class="r">{{ rs($p['cost']) }}</td><td class="r">{{ rs($p['margin']) }}</td><td class="r {{ ($p['pct'] ?? 100) < $target ? 'bad' : '' }}">{{ $p['pct'] ?? '—' }}%</td></tr>@empty<tr><td colspan="6">No orders yet.</td></tr>@endforelse
  </tbody></table></div>
</x-filament::section>

<x-filament::section heading="Margin per order (latest 25)">
  <div class="overflow-x-auto"><table class="rt"><thead><tr><th>Order</th><th>Customer</th><th class="r">Revenue</th><th class="r">Cost</th><th class="r">Margin</th><th class="r">%</th></tr></thead><tbody>
  @foreach($d['recent'] as $o)<tr><td>{{ $o['number'] }}</td><td>{{ $o['name'] }}</td><td class="r">{{ rs($o['revenue']) }}</td><td class="r">{{ rs($o['cost']) }}</td><td class="r">{{ rs($o['margin']) }}</td><td class="r {{ ($o['pct'] ?? 100) < $target ? 'bad' : '' }}">{{ $o['pct'] ?? '—' }}%</td></tr>@endforeach
  </tbody></table></div>
</x-filament::section>

<div class="grid gap-6 lg:grid-cols-2">
<x-filament::section heading="Top customers">
  <table class="rt"><thead><tr><th>Customer</th><th class="r">Orders</th><th class="r">Lifetime value</th></tr></thead><tbody>
  @forelse($d['top'] as $c)<tr><td>{{ $c->name }} <span class="text-gray-500">{{ $c->phone }}</span></td><td class="r">{{ $c->orders_count }}</td><td class="r">{{ rs($c->lifetime) }}</td></tr>@empty<tr><td colspan="3">No customers yet.</td></tr>@endforelse
  </tbody></table>
</x-filament::section>
<x-filament::section heading="Where orders come from (UTM source)">
  <table class="rt"><thead><tr><th>Source</th><th class="r">Orders</th><th class="r">Revenue</th></tr></thead><tbody>
  @forelse($d['sources'] as $s)<tr><td>{{ $s['source'] }}</td><td class="r">{{ $s['orders'] }}</td><td class="r">{{ rs($s['revenue']) }}</td></tr>@empty<tr><td colspan="3">No data yet.</td></tr>@endforelse
  </tbody></table>
</x-filament::section>
</div>

<x-filament::section heading="Reorder due" description="Delivered 3–6 weeks ago with no newer order. The reminder is sent automatically each morning; you can also nudge them on WhatsApp.">
  <table class="rt"><thead><tr><th>Order</th><th>Customer</th><th>Delivered</th><th></th></tr></thead><tbody>
  @forelse($d['due'] as $o)<tr><td>{{ $o->number }}</td><td>{{ $o->name }}</td><td>{{ $o->delivered_at->format('j M') }}</td><td class="r"><a class="underline" target="_blank" href="https://wa.me/92{{ ltrim($o->phone, '0') }}?text={{ rawurlencode('Salam '.$o->name.'! Packaging khatam hone wali hai? Reorder in one click: '.route('reorder', $o->token)) }}">WhatsApp</a></td></tr>@empty<tr><td colspan="4">Nobody is due right now.</td></tr>@endforelse
  </tbody></table>
</x-filament::section>
</x-filament-panels::page>
