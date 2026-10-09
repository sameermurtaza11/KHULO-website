@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x">
  <h1 class="text-3xl sm:text-4xl">{{ __('Pricing & MOQ') }}</h1>
  <p class="mt-3 max-w-2xl text-lg text-ink-soft">{{ __('Transparent ranges so you can plan your budget. Your exact price takes 60 seconds in the calculator — no signup.') }}</p>

  <div class="mt-8 overflow-x-auto rounded-2xl bg-white shadow-card">
    <table class="w-full min-w-[640px] text-left">
      <thead class="bg-kraft-100 text-xs uppercase tracking-wide"><tr><th class="px-4 py-3">{{ __('Product') }}</th><th class="px-4 py-3">MOQ</th><th class="px-4 py-3">{{ __('Plain price range / piece') }}</th><th class="px-4 py-3">{{ __('Die / plate (one-time)') }}</th><th class="px-4 py-3"></th></tr></thead>
      <tbody>
        @foreach($rows as $r)
          <tr class="border-t border-kraft-200">
            <th scope="row" class="px-4 py-4 font-semibold">{{ $r['product']->name }}</th>
            <td class="px-4 py-4">{{ $r['product']->moq }} pcs</td>
            <td class="px-4 py-4">{{ rs($r['from'], $r['from'] < 20 ? 1 : 0) }} – {{ rs($r['to'], $r['to'] < 20 ? 1 : 0) }}</td>
            <td class="px-4 py-4">{{ $r['die_from'] > 0 ? __('from :a', ['a' => rs($r['die_from'])]) : __('None') }}</td>
            <td class="px-4 py-4 text-right"><a class="btn-primary btn-sm" href="{{ $r['product']->url() }}">{{ __('Exact price') }}</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <p class="mt-2 text-sm text-ink-soft">{{ __('Ranges are for plain (unprinted) items at the smallest and largest preset sizes. Printing, lamination and add-ons are added in the calculator. Prices valid :d days.', ['d' => setting('quote_validity_days')]) }}</p>

  <div class="mt-10 grid gap-6 md:grid-cols-3">
    <div class="card p-6"><h2 class="text-xl">{{ __('Turnaround') }}</h2><p class="mt-2 text-ink-soft">{{ __('Production :a–:b working days after proof approval and advance. Rush: :r days (+:p%).', ['a' => setting('production_days_min'), 'b' => setting('production_days_max'), 'r' => setting('rush_days'), 'p' => setting('rush_percent')]) }}</p></div>
    <div class="card p-6"><h2 class="text-xl">{{ __('Payment') }}</h2><p class="mt-2 text-ink-soft">{{ __('Custom printed orders: :p% advance by bank/Raast/JazzCash/Easypaisa, balance before dispatch. Small stock orders can be COD.', ['p' => setting('advance_percent')]) }}</p></div>
    <div class="card p-6"><h2 class="text-xl">{{ __('Sample kit') }}</h2><p class="mt-2 text-ink-soft">{{ __('Try our materials for :a — fully credited on your next order.', ['a' => rs(setting('sample_kit_price'))]) }}</p><a class="btn-secondary btn-sm mt-3" href="{{ route('sample-kit') }}">{{ __('See the kit') }}</a></div>
  </div>

  <h2 class="mt-12 text-2xl">{{ __('Delivery charges') }}</h2>
  <div class="mt-4 overflow-x-auto rounded-2xl bg-white shadow-card">
    <table class="w-full min-w-[480px] text-left"><thead class="bg-kraft-100 text-xs uppercase tracking-wide"><tr><th class="px-4 py-3">{{ __('City') }}</th><th class="px-4 py-3">{{ __('Fee') }}</th><th class="px-4 py-3">{{ __('Free over') }}</th><th class="px-4 py-3">{{ __('After dispatch') }}</th></tr></thead>
      <tbody>@foreach($cities as $c)<tr class="border-t border-kraft-200"><th scope="row" class="px-4 py-3 font-semibold">{{ $c->city }}</th><td class="px-4 py-3">{{ rs($c->fee) }}</td><td class="px-4 py-3">{{ $c->free_over ? rs($c->free_over) : '—' }}</td><td class="px-4 py-3">{{ $c->same_day ? __('Same day') : $c->eta_min.'–'.$c->eta_max.' '.__('days') }}</td></tr>@endforeach</tbody></table>
  </div>

  <h2 class="mt-12 text-2xl">{{ __('Pricing FAQ') }}</h2>
  <div class="mt-4 max-w-3xl"><x-faq :items="$faqs" /></div>

  <div class="mt-10 flex flex-wrap gap-3"><a href="{{ route('products') }}" class="btn-primary">{{ __('Get my exact price') }}</a><a href="{{ route('quote.create') }}" class="btn-secondary">{{ __('Need 5,000+ pcs? Get a quote') }}</a></div>
</div></section>
@endsection
