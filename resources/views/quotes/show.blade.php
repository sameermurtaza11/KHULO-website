@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  <p class="badge">{{ $quote->reference }} · {{ \App\Models\Quote::STATUSES[$quote->status] ?? $quote->status }}</p>
  <h1 class="mt-3 text-3xl sm:text-4xl">{{ $quote->source === 'rfq' ? __('Your quote request') : __('Your saved quote') }}</h1>

  @if($quote->source === 'configurator')
    @php $p = $quote->pricing; $c = $quote->config; @endphp
    <div class="card mt-6 p-6">
      <h2 class="text-xl">{{ $quote->product_label }}</h2>
      <p class="mt-1 text-ink-soft">{{ $c['size_label'] ?? '' }} · {{ $c['material_label'] ?? '' }} · {{ $c['print_label'] ?? '' }}@if(($c['finish'] ?? 'none') !== 'none') · {{ $c['finish_label'] }}@endif · {{ $c['qty'] }} pcs</p>
      <dl class="mt-4 space-y-1">
        <div class="flex justify-between"><dt>{{ __('Printing & materials') }}</dt><dd>{{ rs($p['items_total']) }}</dd></div>
        @if(($p['die_charge'] ?? 0) > 0)<div class="flex justify-between"><dt>{{ __('One-time die / plate charge') }}</dt><dd>{{ rs($p['die_charge']) }}</dd></div>@endif
        @foreach($p['addons'] ?? [] as $a)<div class="flex justify-between"><dt>{{ $a['name'] }}</dt><dd>{{ rs($a['total']) }}</dd></div>@endforeach
        @if(isset($p['delivery_fee']))<div class="flex justify-between"><dt>{{ __('Delivery') }} ({{ $p['delivery_city'] }})</dt><dd>{{ $p['delivery_fee'] == 0 ? __('Free') : rs($p['delivery_fee']) }}</dd></div>@endif
        <div class="flex justify-between border-t border-kraft-200 pt-2 text-lg font-bold"><dt>{{ __('Estimated total') }}</dt><dd>{{ rs($p['total']) }}</dd></div>
      </dl>
      <p class="mt-3 text-sm {{ $expired ? 'font-semibold text-red-700' : 'text-ink-soft' }}">
        @if($expired){{ __('This quote expired on :date. Prices may have changed — re-check your price below.', ['date' => $quote->valid_until->format('j M Y')]) }}@else{{ __('Valid until :date.', ['date' => $quote->valid_until->format('j M Y')]) }} {{ __('Estimated price. Final confirm after artwork check.') }}@endif
      </p>
    </div>
    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
      @if($quote->product)
        <form method="POST" action="{{ route('quote.cart', $quote->token) }}">@csrf<button class="btn-primary w-full" type="submit">{{ $expired ? __('Re-price & add to cart') : __('Add to cart') }}</button></form>
        <a class="btn-secondary" href="{{ $quote->product->url() }}?quote={{ $quote->token }}">{{ __('Change options') }}</a>
      @endif
      <a class="btn-secondary" href="{{ route('quote.pdf', $quote->token) }}">⬇ {{ __('PDF quote') }}</a>
    </div>
  @else
    <div class="card mt-6 p-6">
      <dl class="grid gap-3 sm:grid-cols-2">
        <div><dt class="text-sm text-ink-soft">{{ __('Product') }}</dt><dd class="font-semibold">{{ $quote->product_label }}</dd></div>
        <div><dt class="text-sm text-ink-soft">{{ __('Quantity') }}</dt><dd class="font-semibold">{{ number_format($quote->quantity) }}</dd></div>
        <div><dt class="text-sm text-ink-soft">{{ __('City') }}</dt><dd class="font-semibold">{{ $quote->city }}</dd></div>
        @if($quote->deadline)<div><dt class="text-sm text-ink-soft">{{ __('Deadline') }}</dt><dd class="font-semibold">{{ $quote->deadline->format('j M Y') }}</dd></div>@endif
      </dl>
    </div>

    @if(in_array($quote->status, ['quoted', 'accepted'], true) && $quote->quoted_total)
      <div class="card mt-6 p-6">
        <h2 class="text-xl">{{ __('Our quote') }}</h2>
        @if($quote->quote_lines)
          <table class="mt-3 w-full text-left text-sm sm:text-base"><thead class="text-xs uppercase text-ink-soft"><tr><th class="py-2">{{ __('Item') }}</th><th>{{ __('Qty') }}</th><th class="text-right">{{ __('Amount') }}</th></tr></thead><tbody>
            @foreach($quote->quote_lines as $l)<tr class="border-t border-kraft-200"><td class="py-2">{{ $l['description'] }}</td><td>{{ $l['qty'] ?? '' }}</td><td class="text-right">{{ rs($l['total'] ?? 0) }}</td></tr>@endforeach
          </tbody></table>
        @endif
        <p class="mt-4 flex justify-between text-xl font-bold"><span>{{ __('Total') }}</span><span>{{ rs($quote->quoted_total) }}</span></p>
        <p class="mt-2 text-sm {{ $expired ? 'font-semibold text-red-700' : 'text-ink-soft' }}">{{ $quote->valid_until ? ($expired ? __('This quote expired on :date. Message us to refresh the price.', ['date' => $quote->valid_until->format('j M Y')]) : __('Valid until :date.', ['date' => $quote->valid_until->format('j M Y')])) : '' }}</p>
        @if($quote->admin_notes)<p class="mt-3 rounded-xl bg-kraft-100 p-3 text-sm">{{ $quote->admin_notes }}</p>@endif
      </div>
      <div class="mt-4"><a class="btn-secondary" href="{{ route('quote.pdf', $quote->token) }}">⬇ {{ __('PDF quote') }}</a></div>

      @if($quote->status === 'quoted' && ! $expired)
        <form method="POST" action="{{ route('quote.accept', $quote->token) }}" class="card mt-6 space-y-4 p-6">
          @csrf
          <h2 class="text-xl">{{ __('Accept this quote') }}</h2>
          <p class="text-ink-soft">{{ __('Tell us where to deliver and how you will pay the :pct% advance. You will get the payment details next.', ['pct' => setting('advance_percent')]) }}</p>
          <div><label class="label" for="city">{{ __('City') }}</label><select id="city" name="city" class="input" required>@foreach($cities as $c)<option value="{{ $c->slug }}" @selected($c->city === $quote->city)>{{ $c->city }}</option>@endforeach</select></div>
          <div><label class="label" for="address">{{ __('Delivery address') }}</label><textarea id="address" name="address" rows="3" class="input" required>{{ old('address') }}</textarea>@error('address')<p class="error-text">{{ $message }}</p>@enderror</div>
          <div><label class="label" for="pm">{{ __('Pay advance by') }}</label><select id="pm" name="payment_method" class="input">@foreach(['bank' => 'Bank transfer', 'raast' => 'Raast', 'jazzcash' => 'JazzCash', 'easypaisa' => 'Easypaisa'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
          <button class="btn-primary w-full sm:w-auto" type="submit">{{ __('Accept & get payment details') }}</button>
        </form>
      @elseif($quote->status === 'accepted' && $quote->order)
        <a class="btn-primary mt-6" href="{{ route('order.success', $quote->order->token) }}">{{ __('Go to my order') }}</a>
      @endif
    @else
      <div class="card mt-6 p-6"><p class="font-semibold">{{ __('We are preparing your quote.') }}</p><p class="mt-1 text-ink-soft">{{ __('You will get it on WhatsApp / email. Need it faster?') }}</p>
        <a class="btn-wa mt-4" href="{{ wa_link(__('Salam KHULO! Quote :ref status please.', ['ref' => $quote->reference])) }}" target="_blank" rel="noopener">@include('partials.icon-wa') WhatsApp</a></div>
    @endif
  @endif
</div></section>
@endsection
