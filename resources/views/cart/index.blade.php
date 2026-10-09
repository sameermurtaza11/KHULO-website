@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x">
  <h1 class="text-3xl sm:text-4xl">{{ __('Your cart') }}</h1>
  @if(! $lines)
    <div class="card mt-8 p-8 text-center"><p class="text-lg">{{ __('Your cart is empty.') }}</p><div class="mt-5 flex flex-wrap justify-center gap-3"><a href="{{ route('products') }}" class="btn-primary">{{ __('Browse products') }}</a><a href="{{ route('sample-kit') }}" class="btn-secondary">{{ __('Sample kit') }}</a></div></div>
  @else
  <div class="mt-6 grid gap-8 lg:grid-cols-[1.5fr_1fr]">
    <div class="space-y-5">
      @foreach($lines as $l)
        <article class="card p-5 sm:p-6" id="item-{{ $l['id'] }}">
          <div class="flex gap-4">
            <div class="hidden h-24 w-32 shrink-0 overflow-hidden rounded-xl bg-kraft-100 sm:block"><x-illustration :type="$l['product']?->illustration ?? 'mailer'" variant="printed" class="h-full w-full" /></div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-3">
                <div><h2 class="text-lg">{{ $l['name'] }}</h2><p class="text-sm text-ink-soft">{{ $l['summary'] }}</p></div>
                <form method="POST" action="{{ route('cart.remove', $l['id']) }}">@csrf @method('DELETE')<button class="min-h-[44px] px-2 text-sm font-semibold underline" type="submit" data-no-lock>{{ __('Remove') }}</button></form>
              </div>
              <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                @if($l['kind'] === 'custom')
                <form method="POST" action="{{ route('cart.update', $l['id']) }}" class="flex items-end gap-2">@csrf @method('PATCH')
                  <div><label class="label text-xs" for="q{{ $loop->index }}">{{ __('Quantity') }}</label><input id="q{{ $loop->index }}" name="qty" type="number" min="{{ $l['product']->moq }}" value="{{ $l['qty'] }}" class="input !min-h-[44px] w-28"></div>
                  <button class="btn-secondary btn-sm" type="submit">{{ __('Update') }}</button>
                </form>
                @else<p class="text-sm">{{ __('Quantity') }}: 1 {{ __('kit') }}</p>@endif
                <p class="text-right"><span class="block text-sm text-ink-soft">{{ rs($l['unit_price'], $l['unit_price'] < 20 ? 1 : 0) }} / {{ __('piece') }}</span><span class="font-display text-xl font-bold">{{ rs($l['line_total']) }}</span></p>
              </div>
              @if($l['die_charge'] > 0)<p class="mt-1 text-sm text-ink-soft">+ {{ rs($l['die_charge']) }} {{ __('one-time die / plate charge') }}</p>@endif
            </div>
          </div>

          @if($l['is_printed'])
          <div class="mt-5 rounded-xl bg-kraft-100 p-4">
            <p class="font-semibold">{{ __('Your artwork') }}</p>
            @if($l['artwork'])
              <p class="mt-1 text-sm">✅ {{ $l['artwork']['original_name'] }} ({{ number_format($l['artwork']['size'] / 1024) }} KB)</p>
              <form method="POST" action="{{ route('cart.artwork', $l['id']) }}" class="mt-2">@csrf<input type="hidden" name="mode" value="later"><button class="text-sm font-semibold underline" type="submit" data-no-lock>{{ __('Remove file — I will send it later') }}</button></form>
            @else
              <form method="POST" action="{{ route('cart.artwork', $l['id']) }}" enctype="multipart/form-data" class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                @csrf
                <label class="sr-only" for="art{{ $loop->index }}">{{ __('Choose artwork file') }}</label>
                <input id="art{{ $loop->index }}" type="file" name="artwork" accept=".pdf,.ai,.png,.jpg,.jpeg,.svg" class="input !p-2 text-sm">
                <button type="submit" class="btn-dark btn-sm shrink-0">{{ __('Upload') }}</button>
              </form>
              @if(session('artwork_item') === $l['id']) @error('artwork')<p class="error-text">{{ $message }}</p>@enderror @endif
              <p class="mt-2 text-sm text-ink-soft">PDF, AI, PNG, JPG, SVG · max 25 MB ·
                <span class="font-semibold">{{ __('or') }}</span> {{ __('send your design later (WhatsApp / order page)') }}
                @if($l['product'] && ($sz = $l['product']->sizes->firstWhere('id', $l['config']['size_id'] ?? null)))· <a class="underline" href="{{ route('template', [$l['product']->slug, $sz->id]) }}" download>{{ __('Download template') }}</a>@endif</p>
            @endif
          </div>
          @endif
        </article>
      @endforeach
      <div class="flex flex-wrap gap-3"><a href="{{ route('products') }}" class="btn-secondary btn-sm">+ {{ __('Add another product') }}</a>@if(! collect($lines)->contains(fn($l) => $l['kind']==='sample'))<a href="{{ route('sample-kit') }}" class="btn-secondary btn-sm">+ {{ __('Sample kit') }}</a>@endif</div>
    </div>

    <aside class="space-y-5 lg:sticky lg:top-20 lg:self-start">
      @include('cart.summary', ['totals' => $totals, 'raw' => $raw, 'cities' => $cities, 'editable' => true])
      <a href="{{ route('checkout') }}" class="btn-primary w-full">{{ __('Checkout') }} →</a>
      <p class="text-center text-sm text-ink-soft">{{ __('No signup needed. You will see the final amount before paying.') }}</p>
    </aside>
  </div>
  @endif
</div></section>
@endsection
