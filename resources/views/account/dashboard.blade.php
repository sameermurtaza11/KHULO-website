@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x">
  <div class="flex flex-wrap items-start justify-between gap-4">
    <div><h1 class="text-3xl sm:text-4xl">{{ __('Salam, :name', ['name' => \Illuminate\Support\Str::before($customer->name, ' ')]) }}</h1><p class="text-ink-soft">{{ $customer->phone }}@if($customer->email) · {{ $customer->email }}@endif</p></div>
    <form method="POST" action="{{ route('account.logout') }}">@csrf<button class="btn-secondary btn-sm" type="submit" data-no-lock>{{ __('Sign out') }}</button></form>
  </div>

  <div class="mt-8 grid gap-8 lg:grid-cols-[1.6fr_1fr]">
    <div>
      <h2 class="text-xl">{{ __('My orders') }}</h2>
      <div class="mt-4 space-y-4">
        @forelse($orders as $o)
          <article class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2"><p class="font-display text-lg font-bold">{{ $o->number }}</p><span class="badge">{{ $o->status->label() }}</span></div>
            <p class="text-sm text-ink-soft">{{ $o->created_at->format('j M Y') }} · {{ rs($o->total) }}</p>
            <ul class="mt-2 text-sm">@foreach($o->items as $i)<li>{{ $i->product_name }} × {{ number_format($i->qty) }}</li>@endforeach</ul>
            <div class="mt-3 flex flex-wrap gap-2">
              <a class="btn-secondary btn-sm" href="{{ $o->trackUrl() }}">{{ __('Track') }}</a>
              <a class="btn-primary btn-sm" href="{{ route('reorder', $o->token) }}">🔁 {{ __('Reorder') }}</a>
              <a class="btn-secondary btn-sm" href="{{ $o->invoiceUrl() }}">⬇ {{ __('Invoice') }}</a>
            </div>
          </article>
        @empty<div class="card p-6 text-ink-soft">{{ __('No orders yet.') }} <a class="underline" href="{{ route('products') }}">{{ __('Browse products') }}</a></div>@endforelse
      </div>
    </div>
    <aside class="space-y-6">
      <div class="card p-5"><h2 class="text-lg">{{ __('Referral code') }}</h2><p class="mt-1 font-display text-2xl font-bold tracking-widest">{{ $customer->referral_code }}</p><p class="text-sm text-ink-soft">{{ __('Friends get :a off their first order; you get :b credit when they receive it.', ['a' => rs(setting('referral_discount')), 'b' => rs(setting('referral_reward'))]) }}</p></div>
      @if($coupons->isNotEmpty())<div class="card p-5"><h2 class="text-lg">{{ __('My credit codes') }}</h2><ul class="mt-2 space-y-2">@foreach($coupons as $c)<li class="rounded-xl bg-kraft-100 p-3"><strong class="select-all">{{ $c->code }}</strong> — {{ rs($c->value) }} <span class="block text-xs text-ink-soft">{{ __('Min order') }} {{ rs($c->min_order) }}@if($c->expires_at) · {{ __('valid till') }} {{ $c->expires_at->format('j M Y') }}@endif</span></li>@endforeach</ul></div>@endif
      <div class="card p-5"><h2 class="text-lg">{{ __('Saved addresses') }}</h2>
        <ul class="mt-2 space-y-2">@foreach($addresses as $a)<li class="flex items-start justify-between gap-2 text-sm"><span><strong>{{ $a->label ?: $a->city }}</strong><br>{{ $a->address }}</span><form method="POST" action="{{ route('account.address.delete', $a->id) }}">@csrf @method('DELETE')<button class="min-h-[44px] px-2 underline" data-no-lock>✕</button></form></li>@endforeach</ul>
        <form method="POST" action="{{ route('account.address.add') }}" class="mt-3 space-y-2">@csrf
          <input name="label" class="input" placeholder="{{ __('Label (Home, Shop…)') }}" aria-label="{{ __('Label') }}">
          <input name="city" class="input" placeholder="{{ __('City') }}" aria-label="{{ __('City') }}" required>
          <textarea name="address" rows="2" class="input" placeholder="{{ __('Full address') }}" aria-label="{{ __('Full address') }}" required></textarea>
          @if($errors->any())<p class="error-text">{{ $errors->first() }}</p>@endif
          <button class="btn-secondary btn-sm" type="submit">{{ __('Save address') }}</button>
        </form></div>
      <div class="card p-5"><h2 class="text-lg">{{ __('Saved artwork') }}</h2><p class="text-sm text-ink-soft">{{ __('Your uploaded artwork is attached automatically when you reorder.') }}</p>
        <ul class="mt-2 space-y-1 text-sm">@forelse($artworks as $a)<li>📎 {{ $a->original_name }} <span class="text-ink-soft">({{ $a->created_at->format('j M Y') }})</span></li>@empty<li class="text-ink-soft">{{ __('Nothing saved yet.') }}</li>@endforelse</ul></div>
    </aside>
  </div>
</div></section>
@endsection
