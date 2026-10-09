@extends('layouts.app')
@php
  $rates = $cities->mapWithKeys(fn($c) => [$c->slug => ['fee' => (float) $c->fee, 'free_over' => $c->free_over ? (float) $c->free_over : null, 'city' => $c->city]]);
  $taxPct = \App\Services\Settings::bool('tax_enabled') ? (float) setting('tax_percent') : 0;
@endphp
@section('content')
<section class="section"><div class="container-x">
  <h1 class="text-3xl sm:text-4xl">{{ __('Checkout') }}</h1>
  <p class="mt-2 text-ink-soft">{{ __('Guest checkout — no account needed.') }}</p>

  <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-8 lg:grid-cols-[1.4fr_1fr]" novalidate
        x-data="{ city: '{{ old('city', $raw['city'] ?? '') }}', method: '{{ old('payment_method', array_key_first($totals['payment_options'])) }}', rates: @js($rates), goods: {{ $totals['goods_total'] - $totals['discount'] }}, tax: {{ $taxPct }}, options: @js($totals['payment_options']), total0: {{ $totals['total'] - ($totals['delivery_fee'] ?? 0) - $totals['tax'] }},
          get fee() { const r = this.rates[this.city]; if (!r) return null; return (r.free_over && this.goods >= r.free_over) ? 0 : r.fee; },
          get total() { const f = this.fee ?? 0; const base = this.goods + f; return Math.round(base + base * this.tax / 100); },
          get advance() { const o = this.options[this.method]; if (!o || !o.advance_percent) return 0; return o.advance_percent >= 100 ? this.total : Math.ceil(this.total * o.advance_percent / 100 / 5) * 5; },
          fmt(n) { return 'Rs ' + new Intl.NumberFormat('en-PK').format(n); } }">
    @csrf
    <x-antispam />
    <div class="space-y-6">
      <fieldset class="card space-y-4 p-5 sm:p-6">
        <legend class="sr-only">{{ __('Your details') }}</legend>
        <h2 class="text-xl">1. {{ __('Your details') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label class="label" for="name">{{ __('Full name') }} *</label><input id="name" name="name" value="{{ old('name', $customer?->name) }}" class="input @error('name') input-error @enderror" autocomplete="name" required>@error('name')<p class="error-text">{{ $message }}</p>@enderror</div>
          <div><label class="label" for="phone">{{ __('Mobile (WhatsApp)') }} *</label><input id="phone" name="phone" value="{{ old('phone', $customer?->phone) }}" class="input @error('phone') input-error @enderror" inputmode="tel" autocomplete="tel" placeholder="03XX-XXXXXXX" required>@error('phone')<p class="error-text">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label" for="email">Email <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label><input id="email" name="email" type="email" value="{{ old('email', $customer?->email) }}" class="input" autocomplete="email">@error('email')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="city">{{ __('City') }} *</label>
          <select id="city" name="city" class="input @error('city') input-error @enderror" x-model="city" required><option value="">{{ __('Choose city…') }}</option>@foreach($cities as $c)<option value="{{ $c->slug }}">{{ $c->city }}</option>@endforeach</select>@error('city')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="address">{{ __('Full delivery address') }} *</label>
          @if($customer && $customer->addresses()->exists())<select class="input mb-2" onchange="if(this.value){document.getElementById('address').value=this.value}"><option value="">{{ __('Use a saved address…') }}</option>@foreach($customer->addresses()->get() as $a)<option value="{{ $a->address }}">{{ $a->label ?: $a->city }} — {{ \Illuminate\Support\Str::limit($a->address, 40) }}</option>@endforeach</select>@endif
          <textarea id="address" name="address" rows="3" class="input @error('address') input-error @enderror" autocomplete="street-address" required>{{ old('address') }}</textarea>@error('address')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="notes">{{ __('Notes') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label><textarea id="notes" name="notes" rows="2" class="input">{{ old('notes') }}</textarea></div>
      </fieldset>

      <fieldset class="card space-y-3 p-5 sm:p-6">
        <legend class="sr-only">{{ __('Payment') }}</legend>
        <h2 class="text-xl">2. {{ __('Payment method') }}</h2>
        @foreach($totals['payment_options'] as $key => $opt)
          <label class="flex min-h-[56px] cursor-pointer items-start gap-3 rounded-xl border-2 p-4" :class="method === '{{ $key }}' ? 'border-ink bg-kraft-100' : 'border-kraft-200'">
            <input type="radio" name="payment_method" value="{{ $key }}" x-model="method" class="mt-1 h-5 w-5 border-ink text-ink focus:ring-ink">
            <span><span class="block font-semibold">{{ $opt['label'] }}</span><span class="block text-sm text-ink-soft">{{ $opt['note'] }}</span></span>
          </label>
        @endforeach
        @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror
        @error('coupon')<p class="error-text">{{ $message }}</p>@enderror
        @if(! isset($totals['payment_options']['cod']))<p class="text-sm text-ink-soft">{{ __('Cash on delivery is available for small stock orders (up to :limit) only. Custom printed orders need an advance.', ['limit' => rs(setting('cod_limit'))]) }}</p>@endif
        <p class="text-sm text-ink-soft" x-show="advance > 0" x-cloak>{{ __('You will see our account details on the next page and can upload your payment screenshot there.') }}</p>
      </fieldset>
    </div>

    <aside class="lg:sticky lg:top-20 lg:self-start">
      <div class="card p-5 sm:p-6">
        <h2 class="text-xl">{{ __('Order summary') }}</h2>
        <ul class="mt-3 divide-y divide-kraft-200">
          @foreach($lines as $l)<li class="flex justify-between gap-3 py-3 text-sm"><span><strong>{{ $l['name'] }}</strong> × {{ number_format($l['qty']) }}<br><span class="text-ink-soft">{{ $l['summary'] }}</span>@if($l['artwork'])<br><span class="text-green-800">✅ {{ __('artwork attached') }}</span>@endif</span><span class="shrink-0 font-semibold">{{ rs($l['line_total'] + $l['die_charge'] + $l['addons_total']) }}</span></li>@endforeach
        </ul>
        <dl class="mt-3 space-y-2 border-t border-kraft-200 pt-3">
          @if($totals['discount'] > 0)<div class="flex justify-between text-green-800"><dt>{{ __('Discount') }} ({{ $totals['coupon_label'] }})</dt><dd>− {{ rs($totals['discount']) }}</dd></div>@endif
          <div class="flex justify-between"><dt>{{ __('Delivery') }}</dt><dd><span x-show="fee === null" class="text-ink-soft">{{ __('Choose city') }}</span><span x-show="fee === 0" x-cloak><strong>{{ __('Free') }}</strong></span><span x-show="fee > 0" x-cloak x-text="fmt(fee)"></span></dd></div>
          @if($taxPct > 0)<div class="flex justify-between"><dt>{{ __('Sales tax') }}</dt><dd>{{ $taxPct }}%</dd></div>@endif
          <div class="flex justify-between text-xl font-bold"><dt>{{ __('Total') }}</dt><dd x-text="fmt(total)"></dd></div>
          <div class="flex justify-between rounded-xl bg-kraft-100 p-3 text-sm font-semibold" x-show="advance > 0" x-cloak><dt>{{ __('Advance to pay now') }}</dt><dd x-text="fmt(advance)"></dd></div>
        </dl>
        <p class="mt-3 text-xs text-ink-soft">{{ __('No hidden charges — the amount above is what you pay.') }}</p>
        <button type="submit" class="btn-primary mt-5 w-full" data-track="place_order_click">{{ __('Place order') }}</button>
        <p class="mt-3 text-center text-xs text-ink-soft">{{ __('By ordering you agree to our') }} <a class="underline" href="{{ url('/terms-and-conditions') }}">{{ __('Terms') }}</a> & <a class="underline" href="{{ url('/returns-and-reprint-policy') }}">{{ __('reprint policy') }}</a>.</p>
      </div>
    </aside>
  </form>
</div></section>
@endsection
