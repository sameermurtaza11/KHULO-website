@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  @if(! $order)
    <h1 class="text-3xl sm:text-4xl">{{ __('Track your order') }}</h1>
    <p class="mt-2 text-lg text-ink-soft">{{ __('Enter your order number and the phone number you ordered with.') }}</p>
    <form method="POST" action="{{ route('track.lookup') }}" class="card mt-6 space-y-4 p-5 sm:p-8">
      @csrf
      <div><label class="label" for="number">{{ __('Order number') }}</label><input id="number" name="number" value="{{ old('number', $prefill) }}" class="input uppercase @error('number') input-error @enderror" placeholder="KH-2610-0001" required>@error('number')<p class="error-text">{{ $message }}</p>@enderror</div>
      <div><label class="label" for="phone">{{ __('Phone number') }}</label><input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" class="input @error('phone') input-error @enderror" placeholder="03XX-XXXXXXX" required>@error('phone')<p class="error-text">{{ $message }}</p>@enderror</div>
      <button class="btn-primary w-full sm:w-auto" type="submit">{{ __('Show my order') }}</button>
    </form>
  @else
    @php $steps = \App\Enums\OrderStatus::timeline(); $cur = $order->status->step(); @endphp
    <p class="badge">{{ $order->number }}</p>
    <h1 class="mt-3 text-3xl sm:text-4xl">@if($order->status->value === 'cancelled'){{ __('Order cancelled') }}@else{{ $order->status->label() }}@endif</h1>
    <p class="mt-1 text-ink-soft">{{ $order->name }} · {{ $order->city }} · {{ __('placed') }} {{ $order->created_at->format('j M Y') }}</p>

    @if($order->status->value !== 'cancelled')
    <ol class="card mt-6 divide-y divide-kraft-200" aria-label="{{ __('Order progress') }}">
      @foreach($steps as $i => $st)
        @php $done = $i < $cur || ($i === $cur && $order->status->value === 'delivered'); $now = $i === $cur && ! $done; @endphp
        @php($hist = $order->history->firstWhere('status', $st))
        <li class="flex items-center gap-4 p-4 {{ $now ? 'bg-spark/10' : '' }}" @if($now) aria-current="step" @endif>
          <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-bold {{ $done ? 'bg-ink text-paper' : ($now ? 'bg-spark text-ink' : 'bg-kraft-100 text-ink-soft') }}">{{ $done ? '✓' : $i + 1 }}</span>
          <div class="flex-1"><p class="font-semibold {{ $done || $now ? '' : 'text-ink-soft' }}">{{ __($st->label()) }}</p>
            @if($hist)<p class="text-xs text-ink-soft">{{ $hist->created_at->format('j M, g:i a') }}</p>@endif
            @if($st->value === 'proof_sent' && $now)<a class="btn-primary btn-sm mt-2" href="{{ $order->proofUrl() }}">{{ __('Review & approve your proof') }}</a>@endif
            @if($st->value === 'dispatched' && ($done || $now) && $order->tracking_no)<p class="text-sm">{{ $order->courier }} · <strong>{{ $order->tracking_no }}</strong> @if($order->tracking_url)<a class="underline" href="{{ $order->tracking_url }}" target="_blank" rel="noopener">{{ __('Courier tracking') }}</a>@endif</p>@endif
          </div>
        </li>
      @endforeach
    </ol>
    @endif

    @if($order->advance_required > 0 && ! $order->advancePaid() && $order->status->value !== 'cancelled')
      <div class="card mt-4 border-2 border-spark p-4"><p class="font-semibold">{{ __('Advance payment pending: :amount', ['amount' => rs($order->advance_required - $order->paid_total)]) }}</p><a class="btn-primary btn-sm mt-2" href="{{ $order->paymentUrl() }}">{{ __('Pay & upload screenshot') }}</a></div>
    @endif

    <div class="card mt-6 p-6">
      <h2 class="text-xl">{{ __('Your items') }}</h2>
      <ul class="mt-3 divide-y divide-kraft-200">@foreach($order->items as $i)<li class="py-3"><strong>{{ $i->product_name }}</strong> × {{ number_format($i->qty) }}<br><span class="text-sm text-ink-soft">{{ $i->summary() }}</span></li>@endforeach</ul>
      <p class="mt-3 flex justify-between text-lg font-bold"><span>{{ __('Total') }}</span><span>{{ rs($order->total) }}</span></p>
      <p class="text-sm text-ink-soft">{{ __('Paid') }}: {{ rs($order->paid_total) }} · {{ __('Balance') }}: {{ rs($order->balanceDue()) }}</p>
    </div>

    <div class="mt-6 flex flex-wrap gap-3">
      <a class="btn-wa btn-sm" href="{{ wa_link(__('Salam KHULO! Order :n status please.', ['n' => $order->number])) }}" target="_blank" rel="noopener">@include('partials.icon-wa') {{ __('Ask on WhatsApp') }}</a>
      <a class="btn-secondary btn-sm" href="{{ $order->invoiceUrl() }}">⬇ {{ __('Invoice (PDF)') }}</a>
      <a class="btn-secondary btn-sm" href="{{ route('reorder', $order->token) }}">🔁 {{ __('Reorder') }}</a>
    </div>

    @if($order->status->value === 'delivered' && ! $order->reviews()->exists())
      <form method="POST" action="{{ route('order.review', $order->token) }}" class="card mt-8 space-y-4 p-6" x-data="{ r: 5 }">
        @csrf <x-antispam />
        <h2 class="text-xl">{{ __('How was your order?') }}</h2>
        <div role="radiogroup" aria-label="{{ __('Rating') }}" class="flex gap-1">
          <template x-for="n in 5"><button type="button" class="h-11 w-11 text-3xl" :class="n <= r ? 'text-spark' : 'text-kraft-200'" @click="r = n" :aria-label="n + ' stars'">★</button></template>
        </div>
        <input type="hidden" name="rating" :value="r">
        <div><label class="label" for="rt">{{ __('Title') }}</label><input id="rt" name="title" class="input" maxlength="120"></div>
        <div><label class="label" for="rb">{{ __('Your review') }}</label><textarea id="rb" name="body" rows="3" class="input" required></textarea>@error('body')<p class="error-text">{{ $message }}</p>@enderror</div>
        <button class="btn-primary" type="submit">{{ __('Submit review') }}</button>
      </form>
    @endif
  @endif
</div></section>
@endsection
