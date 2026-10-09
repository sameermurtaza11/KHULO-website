<!doctype html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,Arial,sans-serif;color:#1B1713;font-size:12px}
h1{font-size:22px;margin:0}.head{border-bottom:3px solid #F25C2A;padding-bottom:10px;margin-bottom:14px}.brand{font-size:26px;font-weight:bold}.muted{color:#4A4036}
table{width:100%;border-collapse:collapse;margin-top:10px}th{background:#F3E5D3;text-align:left;padding:7px;font-size:11px}td{padding:7px;border-bottom:1px solid #E8CDA9}.r{text-align:right}
.tot td{border:0;padding:3px 7px}.grand td{font-weight:bold;font-size:14px;border-top:2px solid #1B1713}
</style></head><body>
<div class="head"><span class="brand">khulo</span> <span class="muted">· {{ setting('phone') }} · {{ setting('email') }}</span><br><span class="muted">{{ setting('address') }}</span>
@if(setting('tax_ntn'))<br><span class="muted">NTN/STRN: {{ setting('tax_ntn') }}</span>@else<br><span class="muted">NTN/STRN: ______________ (not registered for sales tax)</span>@endif</div>
<h1>Invoice {{ $order->number }}</h1>
<p class="muted">Date: {{ $order->created_at->format('j M Y') }} · Status: {{ $order->status->label() }}<br>
Billed to: {{ $order->name }}, {{ $order->phone }}<br>{{ $order->address }}, {{ $order->city }}</p>
<table><tr><th>Item</th><th>Qty</th><th class="r">Unit</th><th class="r">Amount</th></tr>
@foreach($order->items as $i)
<tr><td><strong>{{ $i->product_name }}</strong><br><span class="muted">{{ $i->summary() }}</span></td><td>{{ number_format($i->qty) }}</td><td class="r">{{ rs($i->unit_price, $i->unit_price < 20 ? 1 : 0) }}</td><td class="r">{{ rs($i->line_total) }}</td></tr>
@if($i->die_charge > 0)<tr><td colspan="3" class="muted">One-time die / plate charge</td><td class="r">{{ rs($i->die_charge) }}</td></tr>@endif
@if($i->addons_total > 0)<tr><td colspan="3" class="muted">Add-ons</td><td class="r">{{ rs($i->addons_total) }}</td></tr>@endif
@endforeach</table>
<table class="tot" style="width:55%;margin-left:45%">
@if($order->discount_total > 0)<tr><td>Discount</td><td class="r">- {{ rs($order->discount_total) }}</td></tr>@endif
<tr><td>Delivery</td><td class="r">{{ $order->delivery_fee == 0 ? 'Free' : rs($order->delivery_fee) }}</td></tr>
<tr><td>Sales tax @if(! \App\Services\Settings::bool('tax_enabled'))(n/a)@endif</td><td class="r">{{ rs($order->tax_total) }}</td></tr>
<tr class="grand"><td>Total</td><td class="r">{{ rs($order->total) }}</td></tr>
<tr><td>Paid</td><td class="r">{{ rs($order->paid_total) }}</td></tr>
<tr><td><strong>Balance due</strong></td><td class="r"><strong>{{ rs($order->balanceDue()) }}</strong></td></tr></table>
@if($order->advance_required > 0 && ! $order->advancePaid())
<p style="margin-top:20px;padding:10px;background:#FAF6F0"><strong>Advance due: {{ rs($order->advance_required - $order->paid_total) }}</strong> — pay to {{ setting('bank_name') }} / {{ setting('bank_title') }} / IBAN {{ setting('bank_iban') }} (or JazzCash {{ setting('jazzcash_number') }}, Easypaisa {{ setting('easypaisa_number') }}), reference {{ $order->number }}.</p>
@endif
</body></html>
