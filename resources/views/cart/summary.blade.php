<div class="card p-5 sm:p-6">
  <h2 class="text-xl">{{ __('Order summary') }}</h2>
  <dl class="mt-4 space-y-2 text-sm sm:text-base">
    <div class="flex justify-between"><dt>{{ __('Printing & materials') }}</dt><dd>{{ rs($totals['items_total']) }}</dd></div>
    @if($totals['die_total'] > 0)<div class="flex justify-between"><dt>{{ __('One-time die / plate charges') }}</dt><dd>{{ rs($totals['die_total']) }}</dd></div>@endif
    @if($totals['addons_total'] > 0)<div class="flex justify-between"><dt>{{ __('Add-ons') }}</dt><dd>{{ rs($totals['addons_total']) }}</dd></div>@endif
    @if($totals['discount'] > 0)<div class="flex justify-between text-green-800"><dt>{{ __('Discount') }} ({{ $totals['coupon_label'] }})</dt><dd>− {{ rs($totals['discount']) }}</dd></div>@endif
    <div class="flex justify-between"><dt>{{ __('Delivery') }} @if($totals['city'])({{ $totals['city']->city }})@endif</dt>
      <dd>@if($totals['delivery_fee'] === null)<span class="text-ink-soft">{{ __('Choose city') }}</span>@elseif($totals['delivery_fee'] == 0)<strong>{{ __('Free') }}</strong>@else{{ rs($totals['delivery_fee']) }}@endif</dd></div>
    @if($totals['tax'] > 0)<div class="flex justify-between"><dt>{{ __('Sales tax') }}</dt><dd>{{ rs($totals['tax']) }}</dd></div>@endif
    <div class="flex justify-between border-t border-kraft-200 pt-3 text-lg font-bold"><dt>{{ __('Total') }}</dt><dd>{{ rs($totals['total']) }}@if($totals['delivery_fee'] === null)<span class="block text-xs font-normal text-ink-soft">+ {{ __('delivery') }}</span>@endif</dd></div>
  </dl>
  @if($totals['has_printed'])<p class="mt-3 text-sm text-ink-soft">{{ __('Custom printed: :pct% advance to start production.', ['pct' => setting('advance_percent')]) }}</p>@endif

  @if($editable ?? false)
  <form method="POST" action="{{ route('cart.city') }}" class="mt-4">@csrf
    <label class="label" for="cart-city">{{ __('Delivery city') }}</label>
    <select id="cart-city" name="city" class="input" onchange="this.form.submit()"><option value="">{{ __('Choose city…') }}</option>@foreach($cities as $c)<option value="{{ $c->slug }}" @selected(($raw['city'] ?? null) === $c->slug)>{{ $c->city }}</option>@endforeach</select>
    <noscript><button class="btn-secondary btn-sm mt-2" type="submit">{{ __('Update') }}</button></noscript>
  </form>
  <form method="POST" action="{{ route('cart.coupon') }}" class="mt-4 space-y-2">@csrf
    <label class="label" for="coupon">{{ __('Coupon / sample credit code') }}</label>
    <div class="flex gap-2"><input id="coupon" name="coupon" value="{{ $raw['coupon'] ?? '' }}" class="input uppercase" autocomplete="off"><button class="btn-secondary btn-sm shrink-0" type="submit" data-no-lock>{{ __('Apply') }}</button></div>
    <label class="label" for="referral">{{ __('Referral code (new customers)') }}</label>
    <input id="referral" name="referral" value="{{ $raw['referral'] ?? '' }}" class="input uppercase" autocomplete="off" maxlength="12">
    @error('coupon')<p class="error-text">{{ $message }}</p>@enderror
  </form>
  @endif
</div>
