@extends('layouts.app')
@php
  $m = $order->payment_method->value;
  $accounts = [
    'bank' => [[__('Bank'), setting('bank_name')], [__('Account title'), setting('bank_title')], [__('Account no.'), setting('bank_account')], ['IBAN', setting('bank_iban')]],
    'raast' => [[__('Raast ID'), setting('raast_id')], [__('Account title'), setting('bank_title')], ['IBAN', setting('bank_iban')]],
    'jazzcash' => [[__('JazzCash number'), setting('jazzcash_number')], [__('Account title'), setting('jazzcash_title')]],
    'easypaisa' => [[__('Easypaisa number'), setting('easypaisa_number')], [__('Account title'), setting('easypaisa_title')]],
  ];
  $needsPayment = $order->advance_required > 0 && ! $order->advancePaid();
@endphp
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  <div class="text-center">
    <p class="text-5xl" aria-hidden="true">🎉</p>
    <h1 class="mt-3 text-3xl sm:text-4xl">{{ __('Order received — shukriya, :name!', ['name' => \Illuminate\Support\Str::before($order->name, ' ')]) }}</h1>
    <p class="mt-2 text-lg text-ink-soft">{{ __('Your order number') }}</p>
    <p class="font-display text-3xl font-bold tracking-wide">{{ $order->number }}</p>
    <p class="mt-1 text-sm text-ink-soft">{{ __('Save this number — you need it with your phone to track your order.') }}</p>
  </div>

  @if($needsPayment)
  <div class="card mt-8 border-2 border-spark p-6">
    <h2 class="text-xl">{{ __('Next step: pay :amount advance', ['amount' => rs($order->advance_required)]) }}</h2>
    <p class="mt-1 text-ink-soft">{{ __('Production starts after your payment is verified. Total order: :total · Balance: :balance', ['total' => rs($order->total), 'balance' => rs($order->total - $order->advance_required)]) }}</p>
    <dl class="mt-4 divide-y divide-kraft-200 rounded-xl bg-kraft-100">
      @foreach($accounts[$m] ?? [] as [$k, $v])<div class="flex justify-between gap-4 px-4 py-3"><dt class="text-ink-soft">{{ $k }}</dt><dd class="select-all font-semibold">{{ $v }}</dd></div>@endforeach
      <div class="flex justify-between gap-4 px-4 py-3"><dt class="text-ink-soft">{{ __('Reference') }}</dt><dd class="select-all font-semibold">{{ $order->number }}</dd></div>
    </dl>
    <form method="POST" action="{{ route('order.payment', $order->token) }}" enctype="multipart/form-data" class="mt-5 space-y-4">
      @csrf
      <div><label class="label" for="screenshot">{{ __('Payment screenshot') }}</label><input id="screenshot" type="file" name="screenshot" accept=".png,.jpg,.jpeg,.webp,.pdf" class="input !p-2">@error('screenshot')<p class="error-text">{{ $message }}</p>@enderror</div>
      <div><label class="label" for="txn">{{ __('Transaction ID') }}</label><input id="txn" name="txn_id" class="input" maxlength="60" value="{{ old('txn_id', $payment?->txn_id) }}"></div>
      <button class="btn-primary w-full sm:w-auto" type="submit">{{ __('Submit payment details') }}</button>
      @if($payment && ($payment->screenshot_path || $payment->txn_id))<p class="text-sm font-semibold text-green-800">✅ {{ __('We received your payment details and will verify them shortly.') }}</p>@endif
    </form>
  </div>
  @elseif($m === 'cod')
  <div class="card mt-8 p-6"><h2 class="text-xl">{{ __('Cash on delivery') }}</h2><p class="mt-1 text-ink-soft">{{ __('Please keep :amount ready for our rider.', ['amount' => rs($order->total)]) }}</p></div>
  @endif

  <div class="card mt-6 p-6">
    <h2 class="text-xl">{{ __('Your design') }}</h2>
    @foreach($order->items->where('is_printed', true) as $item)
      @php($art = $order->artworks->where('order_item_id', $item->id)->where('kind', 'customer')->where('status', '!=', 'superseded')->first())
      <div class="mt-3 rounded-xl bg-kraft-100 p-4">
        <p class="font-semibold">{{ $item->product_name }} × {{ number_format($item->qty) }}</p>
        @if($art)<p class="mt-1 text-sm">✅ {{ $art->original_name }} — {{ __('we will send a proof within 24 hours.') }}</p>
        @else<p class="mt-1 text-sm">{{ __('No artwork yet.') }} {{ __('Upload below or send it on WhatsApp:') }}</p>@endif
        <form method="POST" action="{{ route('order.artwork', $order->token) }}" enctype="multipart/form-data" class="mt-2 flex flex-col gap-2 sm:flex-row">@csrf<input type="hidden" name="item" value="{{ $item->id }}"><input type="file" name="artwork" accept=".pdf,.ai,.png,.jpg,.jpeg,.svg" class="input !p-2 text-sm" aria-label="{{ __('Artwork file') }}" required><button class="btn-dark btn-sm shrink-0" type="submit">{{ $art ? __('Replace file') : __('Upload') }}</button></form>
        @error('artwork')<p class="error-text">{{ $message }}</p>@enderror
      </div>
    @endforeach
    @if(! $order->items->where('is_printed', true)->count())<p class="text-ink-soft">{{ __('Nothing to design — this order contains ready items only.') }}</p>@endif
  </div>

  <div class="card mt-6 p-6">
    <h2 class="text-xl">{{ __('Order details') }}</h2>
    <ul class="mt-3 divide-y divide-kraft-200">@foreach($order->items as $i)<li class="flex justify-between gap-3 py-3"><span><strong>{{ $i->product_name }}</strong> × {{ number_format($i->qty) }}<br><span class="text-sm text-ink-soft">{{ $i->summary() }}</span></span><span class="font-semibold">{{ rs($i->total()) }}</span></li>@endforeach</ul>
    <dl class="mt-3 space-y-1 border-t border-kraft-200 pt-3">
      @if($order->discount_total > 0)<div class="flex justify-between"><dt>{{ __('Discount') }}</dt><dd>− {{ rs($order->discount_total) }}</dd></div>@endif
      <div class="flex justify-between"><dt>{{ __('Delivery') }}</dt><dd>{{ $order->delivery_fee == 0 ? __('Free') : rs($order->delivery_fee) }}</dd></div>
      @if($order->tax_total > 0)<div class="flex justify-between"><dt>{{ __('Sales tax') }}</dt><dd>{{ rs($order->tax_total) }}</dd></div>@endif
      <div class="flex justify-between text-lg font-bold"><dt>{{ __('Total') }}</dt><dd>{{ rs($order->total) }}</dd></div>
    </dl>
    <p class="mt-3 text-sm text-ink-soft">{{ $order->name }} · {{ $order->phone }} · {{ $order->city }}</p>
  </div>

  <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
    <a class="btn-primary" href="{{ $order->trackUrl() }}">{{ __('Track my order') }}</a>
    <a class="btn-wa" href="{{ wa_link(__('Salam KHULO! My order is :n.', ['n' => $order->number])) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"order_success"}'>@include('partials.icon-wa') {{ __('Message us on WhatsApp') }}</a>
  </div>
  <p class="mt-4 text-center text-sm text-ink-soft">{{ __('Bookmark this page or save the link from your WhatsApp / email confirmation.') }}</p>
</div></section>
@endsection
