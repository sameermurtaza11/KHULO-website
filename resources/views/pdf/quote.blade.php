<!doctype html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,Arial,sans-serif;color:#1B1713;font-size:12px}
h1{font-size:22px;margin:0}h2{font-size:14px;margin:18px 0 6px}
.head{border-bottom:3px solid #F25C2A;padding-bottom:10px;margin-bottom:14px}
.brand{font-size:26px;font-weight:bold}.muted{color:#4A4036}
table{width:100%;border-collapse:collapse}th{background:#F3E5D3;text-align:left;padding:7px;font-size:11px}td{padding:7px;border-bottom:1px solid #E8CDA9}
.r{text-align:right}.total td{font-weight:bold;font-size:14px;border-top:2px solid #1B1713}
.note{margin-top:16px;padding:10px;background:#FAF6F0;font-size:11px}
</style></head><body>
@php $p = $quote->pricing; $c = $quote->config; @endphp
<div class="head"><span class="brand">khulo</span> <span class="muted">· {{ setting('phone') }} · {{ setting('email') }}</span><br><span class="muted">{{ setting('address') }}</span></div>
<h1>Quotation {{ $quote->reference }}</h1>
<p class="muted">Date: {{ $quote->created_at->format('j M Y') }} · <strong>Valid until: {{ ($quote->valid_until ?? $quote->created_at->addDays((int) setting('quote_validity_days', 7)))->format('j M Y') }}</strong>@if($quote->name)<br>Prepared for: {{ $quote->name }} {{ $quote->phone }}@endif</p>

@if($quote->source === 'configurator' && $p)
<h2>{{ $quote->product_label }}</h2>
<p>{{ $c['size_label'] ?? '' }} · {{ $c['material_label'] ?? '' }} · {{ $c['print_label'] ?? '' }}@if(($c['finish'] ?? 'none') !== 'none') · {{ $c['finish_label'] }}@endif · Qty {{ number_format($c['qty']) }}</p>
<table>
<tr><th>Description</th><th class="r">Amount</th></tr>
<tr><td>Printing &amp; materials ({{ number_format($c['qty']) }} pcs × Rs {{ $p['unit_price'] }})</td><td class="r">{{ rs($p['items_total']) }}</td></tr>
@if(($p['die_charge'] ?? 0) > 0)<tr><td>One-time die / plate charge</td><td class="r">{{ rs($p['die_charge']) }}</td></tr>@endif
@foreach($p['addons'] ?? [] as $a)<tr><td>{{ $a['name'] }}</td><td class="r">{{ rs($a['total']) }}</td></tr>@endforeach
@if(isset($p['delivery_fee']))<tr><td>Delivery ({{ $p['delivery_city'] }})</td><td class="r">{{ $p['delivery_fee'] == 0 ? 'Free' : rs($p['delivery_fee']) }}</td></tr>@endif
@if(($p['tax'] ?? 0) > 0)<tr><td>Sales tax</td><td class="r">{{ rs($p['tax']) }}</td></tr>@endif
<tr class="total"><td>Estimated total</td><td class="r">{{ rs($p['total']) }}</td></tr>
</table>
@else
<h2>{{ $quote->product_label }}</h2>
<table><tr><th>Item</th><th>Qty</th><th class="r">Amount</th></tr>
@foreach($quote->quote_lines ?? [] as $l)<tr><td>{{ $l['description'] }}</td><td>{{ $l['qty'] ?? '' }}</td><td class="r">{{ rs($l['total'] ?? 0) }}</td></tr>@endforeach
<tr class="total"><td colspan="2">Total</td><td class="r">{{ rs($quote->quoted_total) }}</td></tr></table>
@if($quote->admin_notes)<p class="note">{{ $quote->admin_notes }}</p>@endif
@endif
<p class="note">Estimated price — final confirmation after artwork check. Prices are valid for the period above because paper rates change. Custom printed orders require {{ setting('advance_percent') }}% advance. Production {{ setting('production_days_min') }}–{{ setting('production_days_max') }} working days after proof approval.<br>View online: {{ $quote->url() }}</p>
</body></html>
