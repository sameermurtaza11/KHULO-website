@extends('layouts.app')
@php
  $cfg = [
    'slug' => $product->slug, 'name' => $product->name, 'options' => $options, 'state' => $state, 'quote' => $quote,
    'priceUrl' => route('price'), 'saveUrl' => route('quote.save'), 'csrf' => csrf_token(), 'waBase' => wa_link(),
  ];
  $gallery = $product->image ? [['img', \App\Support\Img::url($product->image)]] : [];
  foreach (($product->gallery ?? []) as $g) { $gallery[] = ['img', \App\Support\Img::url($g)]; }
  if (! $gallery) { $gallery = [['svg', 'closed'], ['svg', 'open'], ['svg', 'printed']]; }
@endphp
@section('content')
<div x-data="configurator(@js($cfg))" class="container-x pb-32 pt-4 lg:pb-16">
  <nav class="mb-4 text-sm text-ink-soft" aria-label="Breadcrumb">
    <a href="{{ url('/') }}" class="hover:underline">{{ __('Home') }}</a> / <a href="{{ route('products') }}" class="hover:underline">{{ __('Products') }}</a> / <span class="text-ink">{{ $product->name }}@if($city) · {{ $city->city }}@endif</span>
  </nav>

  <div class="grid gap-8 lg:grid-cols-[1.1fr_1fr] lg:gap-12">
    {{-- LEFT: gallery + details --}}
    <div>
      <h1 class="text-3xl sm:text-4xl">{{ $city ? __(':product in :city', ['product' => $product->name, 'city' => $city->city]) : $product->name }}</h1>
      <p class="mt-2 text-lg text-ink-soft">{{ $product->short_description }}</p>

      <div class="mt-5" x-data="{ i: 0 }">
        <div class="aspect-[4/3] overflow-hidden rounded-3xl bg-kraft-100 shadow-card">
          @foreach($gallery as $n => [$kind, $val])
            <div x-show="i === {{ $n }}" @if($n) x-cloak @endif class="h-full w-full">
              @if($kind === 'img')<img src="{{ $val }}" alt="{{ $product->name }} {{ $n + 1 }}" class="h-full w-full object-cover" @if($n) loading="lazy" @endif width="800" height="600">
              @else<x-illustration :type="$product->illustration" :variant="$val" class="h-full w-full" />@endif
            </div>
          @endforeach
        </div>
        @if(count($gallery) > 1)
        <div class="mt-3 grid grid-cols-3 gap-3">
          @foreach($gallery as $n => [$kind, $val])
            <button type="button" @click="i = {{ $n }}" :class="i === {{ $n }} ? 'ring-4 ring-ink' : 'ring-1 ring-kraft-200'" class="aspect-[4/3] overflow-hidden rounded-xl bg-kraft-100" aria-label="{{ __('View image') }} {{ $n + 1 }}">
              @if($kind === 'img')<img src="{{ $val }}" alt="" class="h-full w-full object-cover" loading="lazy" width="200" height="150">@else<x-illustration :type="$product->illustration" :variant="$val" class="h-full w-full" />@endif
            </button>
          @endforeach
        </div>
        @endif
        @unless($product->image)<p class="mt-2 text-xs text-ink-soft">{{ __('Illustration — real photos of our work are on the Our work page.') }}</p>@endunless
      </div>

      @if($city)
      <div class="card mt-8 p-6">
        <h2 class="text-xl">{{ $city->headline ?: __('Packaging delivered in :city', ['city' => $city->city]) }}</h2>
        <p class="mt-2 text-ink-soft">{{ $city->local_info }}</p>
        <p class="mt-3 text-sm font-semibold">{{ __('Delivery fee') }}: {{ rs($city->fee) }}@if($city->free_over) · {{ __('free over :amount', ['amount' => rs($city->free_over)]) }}@endif</p>
      </div>
      @endif

      <div class="prose-khulo mt-8"><p>{{ $product->description }}</p></div>

      {{-- Price breaks --}}
      <section class="mt-8" aria-labelledby="pb">
        <h2 id="pb" class="text-xl">{{ __('Price breaks — order more, pay less per piece') }}</h2>
        <div class="mt-3 overflow-hidden rounded-2xl bg-white shadow-card">
          <table class="w-full text-left text-sm sm:text-base">
            <thead class="bg-kraft-100 text-xs uppercase tracking-wide"><tr><th class="px-4 py-3">{{ __('Quantity') }}</th><th class="px-4 py-3">{{ __('Per piece') }}</th><th class="px-4 py-3">{{ __('Total') }}</th><th class="px-4 py-3">{{ __('You save') }}</th></tr></thead>
            <tbody>
              <template x-for="b in (q.breaks || [])" :key="b.qty">
                <tr class="cursor-pointer border-t border-kraft-200 hover:bg-kraft-100/50" :class="b.current ? 'bg-spark/10 font-semibold' : ''" @click="setQty(b.qty)" tabindex="0" @keydown.enter="setQty(b.qty)">
                  <td class="px-4 py-3" x-text="b.qty + ' pcs'"></td><td class="px-4 py-3" x-text="rs(b.unit)"></td><td class="px-4 py-3" x-text="rs(b.total)"></td>
                  <td class="px-4 py-3" x-text="b.save_pct > 0 ? b.save_pct + '%' : '—'"></td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
        <p class="mt-2 text-xs text-ink-soft">{{ __('Print and finish included as selected. One-time die charge and delivery are extra.') }}</p>
      </section>

      {{-- Specs --}}
      @if($product->specs)
      <section class="mt-8" aria-labelledby="spec">
        <h2 id="spec" class="text-xl">{{ __('Specifications') }}</h2>
        <dl class="mt-3 divide-y divide-kraft-200 overflow-hidden rounded-2xl bg-white shadow-card">
          @foreach($product->specs as $s)
            <div class="grid grid-cols-3 gap-3 px-4 py-3"><dt class="font-semibold">{{ $s['label'] }}</dt><dd class="col-span-2">{{ $s['value'] }}@if(!empty($s['tip']))<x-tip :text="$s['tip']" />@endif</dd></div>
          @endforeach
        </dl>
      </section>
      @endif

      @if($product->use_cases)
      <section class="mt-8"><h2 class="text-xl">{{ __('Great for') }}</h2><ul class="mt-3 flex flex-wrap gap-2">@foreach($product->use_cases as $u)<li class="badge text-sm">{{ $u }}</li>@endforeach</ul></section>
      @endif

      <section class="mt-8 card p-6" aria-labelledby="art">
        <h2 id="art" class="text-xl">{{ __('Artwork guide') }}</h2>
        <p class="mt-2 text-ink-soft">{{ $product->artwork_guide }}</p>
        <p class="mt-3 text-sm">{{ __('Accepted: PDF, AI, PNG, JPG, SVG up to 25 MB. No designer? We do a free design check.') }}</p>
        <div class="mt-3 flex flex-wrap gap-2">
          @foreach($product->sizes->where('is_active', true)->take(6) as $sz)
            <a href="{{ route('template', [$product->slug, $sz->id]) }}" class="chip text-xs" download>⬇ {{ __('Template') }}: {{ $sz->label }}</a>
          @endforeach
        </div>
      </section>

      @if($reviews->isNotEmpty())
      <section class="mt-8"><h2 class="text-xl">{{ __('Verified buyer reviews') }}</h2>
        <div class="mt-3 grid gap-3">@foreach($reviews as $r)<div class="card p-4"><p class="font-semibold">{{ str_repeat('★', $r->rating) }}<span class="text-kraft-200">{{ str_repeat('★', 5 - $r->rating) }}</span> {{ $r->title }}</p><p class="mt-1 text-ink-soft">{{ $r->body }}</p><p class="mt-1 text-xs text-ink-soft">— {{ $r->name }}, {{ __('verified buyer') }}</p></div>@endforeach</div></section>
      @endif

      <section class="mt-8" aria-labelledby="faq"><h2 id="faq" class="text-xl">FAQ</h2><div class="mt-3"><x-faq :items="$faqs" /></div></section>
    </div>

    {{-- RIGHT: configurator (bottom sheet on mobile) --}}
    <div>
      <div x-show="sheet" x-cloak @click="sheet = false" class="fixed inset-0 z-40 bg-ink/50 lg:hidden" aria-hidden="true"></div>
      <aside id="configurator" class="card p-5 sm:p-6 max-lg:fixed max-lg:inset-x-0 max-lg:bottom-0 max-lg:z-50 max-lg:max-h-[90vh] max-lg:overflow-y-auto max-lg:rounded-b-none max-lg:rounded-t-3xl lg:sticky lg:top-20"
            :class="sheet ? '' : 'max-lg:hidden'" aria-label="{{ __('Price calculator') }}">
        <div class="flex items-center justify-between lg:hidden"><h2 class="text-lg">{{ __('Customise your order') }}</h2><button type="button" class="btn-secondary btn-sm" @click="sheet = false">{{ __('Done') }}</button></div>
        <h2 class="hidden text-xl lg:block">{{ __('Get your price') }}</h2>

        <div class="mt-4 space-y-5">
          {{-- Size --}}
          <fieldset>
            <legend class="label">1. {{ __('Size') }}</legend>
            <div class="flex flex-wrap gap-2">
              <template x-for="sz in o.sizes" :key="sz.id">
                <label class="chip flex-col !items-start !gap-0 text-left" :class="s.size === sz.id ? 'chip-on' : ''">
                  <input type="radio" class="sr-only" name="size" :value="sz.id" @change="s.size = sz.id" :checked="s.size === sz.id">
                  <span x-text="sz.label"></span><span class="text-[11px] font-normal opacity-80" x-text="sz.dims"></span>
                </label>
              </template>
              <label class="chip" x-show="o.allow_custom_size" :class="s.size === 'custom' ? 'chip-on' : ''">
                <input type="radio" class="sr-only" name="size" value="custom" @change="s.size = 'custom'" :checked="s.size === 'custom'">{{ __('Custom size') }}
              </label>
            </div>
            <div x-show="s.size === 'custom'" x-cloak class="mt-3 grid grid-cols-3 gap-2">
              <div><label class="label text-xs" for="cl">{{ __('Length') }} (mm)</label><input id="cl" type="number" inputmode="numeric" min="1" class="input" x-model.number="s.custom.length"></div>
              <div><label class="label text-xs" for="cw">{{ __('Width') }} (mm)</label><input id="cw" type="number" inputmode="numeric" min="1" class="input" x-model.number="s.custom.width"></div>
              <div x-show="o.dimension_mode !== 'lw'"><label class="label text-xs" for="ch">{{ __('Height') }} (mm)</label><input id="ch" type="number" inputmode="numeric" min="1" class="input" x-model.number="s.custom.height"></div>
            </div>
            <p x-show="q.size_note" x-cloak class="hint" x-text="q.size_note"></p>
          </fieldset>

          {{-- Material --}}
          <fieldset>
            <legend class="label">2. {{ __('Material / colour') }}</legend>
            <div class="flex flex-wrap gap-2">
              <template x-for="m in o.materials" :key="m.id">
                <label class="chip gap-2" :class="s.material === m.id ? 'chip-on' : ''">
                  <input type="radio" class="sr-only" name="material" :value="m.id" @change="s.material = m.id" :checked="s.material === m.id">
                  <span class="h-4 w-4 rounded-full border border-ink/30" :style="'background:' + m.swatch"></span><span x-text="m.name"></span>
                </label>
              </template>
            </div>
            <p class="hint" x-text="(o.materials.find(m => m.id === s.material) || {}).spec"></p>
          </fieldset>

          {{-- Print --}}
          <fieldset>
            <legend class="label">3. {{ __('Print') }}</legend>
            <div class="flex flex-wrap gap-2">
              <template x-for="p in o.prints" :key="p.key">
                <label class="chip" :class="s.print === p.key ? 'chip-on' : ''"><input type="radio" class="sr-only" name="print" :value="p.key" @change="s.print = p.key" :checked="s.print === p.key"><span x-text="p.label"></span></label>
              </template>
            </div>
          </fieldset>

          {{-- Finish --}}
          <fieldset x-show="o.finishes.length > 1" x-cloak>
            <legend class="label">4. {{ __('Finish') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></legend>
            <div class="flex flex-wrap gap-2">
              <template x-for="f in o.finishes" :key="f.key">
                <label class="chip" :class="s.finish === f.key ? 'chip-on' : ''"><input type="radio" class="sr-only" name="finish" :value="f.key" @change="s.finish = f.key" :checked="s.finish === f.key"><span x-text="f.label"></span></label>
              </template>
            </div>
          </fieldset>

          {{-- Quantity --}}
          <fieldset>
            <legend class="label">5. {{ __('Quantity') }} <span class="font-normal text-ink-soft">(MOQ <span x-text="o.moq"></span>)</span></legend>
            <div class="flex flex-wrap items-center gap-2">
              <template x-for="n in o.qty_options" :key="n">
                <label class="chip" :class="s.qty === n ? 'chip-on' : ''"><input type="radio" class="sr-only" name="qty" :value="n" @change="setQty(n)" :checked="s.qty === n"><span x-text="n"></span></label>
              </template>
              <div class="flex items-center gap-2">
                <label class="sr-only" for="cq">{{ __('Custom quantity') }}</label>
                <input id="cq" type="number" inputmode="numeric" min="1" class="input !min-h-[44px] w-28" placeholder="{{ __('Other qty') }}" x-model="customQty" @input.debounce.400ms="applyCustomQty()">
              </div>
            </div>
          </fieldset>

          {{-- Add-ons --}}
          <fieldset x-show="o.addons.length" x-cloak>
            <legend class="label">6. {{ __('Add-ons') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></legend>
            <div class="space-y-2">
              <template x-for="a in o.addons" :key="a.slug">
                <label class="flex min-h-[44px] cursor-pointer items-start gap-3 rounded-xl border-2 border-kraft-200 p-3" :class="s.addons.includes(a.slug) ? 'border-ink bg-kraft-100' : ''">
                  <input type="checkbox" class="mt-1 h-5 w-5 rounded border-ink text-ink focus:ring-ink" :checked="s.addons.includes(a.slug)" @change="toggleAddon(a.slug)">
                  <span><span class="block font-semibold" x-text="a.name"></span><span class="block text-sm text-ink-soft" x-text="a.description"></span></span>
                </label>
              </template>
            </div>
          </fieldset>

          <label x-show="o.allow_rush" x-cloak class="flex min-h-[44px] cursor-pointer items-start gap-3 rounded-xl border-2 border-kraft-200 p-3">
            <input type="checkbox" class="mt-1 h-5 w-5 rounded border-ink text-ink focus:ring-ink" x-model="s.rush">
            <span><span class="block font-semibold">{{ __('Rush production') }}</span><span class="block text-sm text-ink-soft">{{ __('Ready faster for +:pct% — subject to confirmation after artwork check.', ['pct' => $options['rush_percent']]) }}</span></span>
          </label>

          <div>
            <label class="label" for="city">{{ __('Delivery city') }}</label>
            <select id="city" class="input" x-model="s.city"><option value="">{{ __('Choose city for delivery date & fee…') }}</option><template x-for="c in o.cities" :key="c.slug"><option :value="c.slug" x-text="c.city" :selected="s.city === c.slug"></option></template></select>
          </div>
        </div>

        {{-- Result --}}
        <div class="mt-6 rounded-2xl bg-kraft-100 p-4 sm:p-5" aria-live="polite">
          <template x-if="ok">
            <div :class="loading ? 'opacity-60' : ''" class="transition">
              <div class="flex items-end justify-between gap-3">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">{{ __('Estimated total') }}</p><p class="font-display text-3xl font-bold sm:text-4xl" x-text="rs(q.total)"></p></div>
                <p class="text-right text-sm text-ink-soft"><strong class="text-ink" x-text="rs(q.unit_price)"></strong> / {{ __('piece') }}<br><span x-text="q.qty + ' pcs'"></span></p>
              </div>
              <dl class="mt-3 space-y-1 text-sm">
                <div class="flex justify-between"><dt>{{ __('Printing & materials') }}</dt><dd x-text="rs(q.items_total)"></dd></div>
                <div class="flex justify-between" x-show="q.die_charge > 0"><dt>{{ __('One-time die / plate charge') }}</dt><dd x-text="rs(q.die_charge)"></dd></div>
                <template x-for="a in q.addons" :key="a.slug"><div class="flex justify-between"><dt x-text="a.name"></dt><dd x-text="rs(a.total)"></dd></div></template>
                <div class="flex justify-between" x-show="q.delivery_fee !== null"><dt>{{ __('Delivery') }} (<span x-text="q.delivery_city"></span>)</dt><dd x-text="q.delivery_fee === 0 ? '{{ __('Free') }}' : rs(q.delivery_fee)"></dd></div>
                <div class="flex justify-between" x-show="q.tax > 0"><dt>{{ __('Sales tax') }}</dt><dd x-text="rs(q.tax)"></dd></div>
              </dl>
              <p class="mt-2 text-sm font-medium" x-show="q.delivery_fee === null">{{ __('Choose your city above to see the delivery fee and date.') }}</p>
              <p class="mt-2 text-sm font-semibold" x-text="q.eta.text"></p>
              <p class="mt-1 text-xs text-ink-soft">{{ __('Estimated price. Final confirm after artwork check.') }} {{ __('Valid for :days days.', ['days' => setting('quote_validity_days', 7)]) }}</p>
            </div>
          </template>
          <template x-if="!ok">
            <div>
              <p class="font-semibold text-red-700" x-text="(q.errors && q.errors[0]) || '{{ __('Please complete your selection.') }}'"></p>
              <a x-show="q.manual_quote" x-cloak href="{{ route('quote.create', ['product' => $product->slug]) }}" class="btn-primary mt-3">{{ __('Request a quote for this') }}</a>
            </div>
          </template>
        </div>

        {{-- Actions --}}
        <div class="mt-5 grid gap-3">
          <form method="POST" action="{{ route('cart.add') }}" @submit.prevent="addToCart($event)">
            @csrf
            <input type="hidden" name="product" value="{{ $product->slug }}">
            <input type="hidden" name="config" :value="payload">
            <button type="submit" class="btn-primary w-full" :disabled="!ok || loading" data-no-lock>{{ __('Add to cart') }}</button>
          </form>
          @error('config')<p class="error-text">{{ $message }}</p>@enderror
          <div class="grid grid-cols-2 gap-3">
            <button type="button" class="btn-wa btn-sm" @click="whatsapp()" :disabled="!ok">@include('partials.icon-wa') {{ __('WhatsApp this quote') }}</button>
            <button type="button" class="btn-secondary btn-sm" @click="pdf()" :disabled="!ok || saving">⬇ {{ __('PDF quote') }}</button>
          </div>
          <button type="button" class="btn-secondary btn-sm" @click="save()" :disabled="!ok || saving" x-show="!saved">🔗 {{ __('Save quote link') }}</button>
          <div x-show="saved" x-cloak class="rounded-xl bg-green-100 p-3 text-sm text-green-900" x-data="{ copied: false }">
            {{ __('Quote saved') }} <strong x-text="saved && saved.reference"></strong> — {{ __('valid till') }} <span x-text="saved && saved.valid_until"></span>.
            <button type="button" class="ml-1 font-semibold underline" @click="navigator.clipboard.writeText(saved.url); copied = true">{{ __('Copy link') }}</button> <span x-show="copied" x-cloak>✓</span>
          </div>
        </div>
      </aside>
    </div>
  </div>
  {{-- Mobile sticky bar: price + customise + add to cart (inside the configurator scope) --}}
  <div class="fixed inset-x-0 bottom-0 z-30 border-t border-kraft-200 bg-white/95 p-3 shadow-[0_-4px_16px_rgba(27,23,19,.08)] backdrop-blur lg:hidden" x-show="!sheet">
    <div class="mx-auto flex max-w-xl items-center gap-3">
      <div class="min-w-0 flex-1 leading-tight">
        <p class="truncate text-xs text-ink-soft" x-text="ok ? q.qty + ' pcs · ' + rs(q.unit_price) + '/pc' : '{{ __('Complete your selection') }}'"></p>
        <p class="font-display text-xl font-bold" x-text="ok ? rs(q.total) : '—'"></p>
      </div>
      <a href="{{ wa_link(__('Salam KHULO! I have a question about :product.', ['product' => $product->name])) }}" target="_blank" rel="noopener" class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border-2 border-[#25D366]" aria-label="WhatsApp" data-track="whatsapp_click" data-track-params='{"where":"sticky_bar"}'>@include('partials.icon-wa')</a>
      <button type="button" class="btn-secondary btn-sm shrink-0" @click="sheet = true">{{ __('Customise') }}</button>
      <button type="button" class="btn-primary btn-sm shrink-0" :disabled="!ok" @click="addToCart({ target: $root.querySelector('#configurator form') })" data-no-lock>{{ __('Add to cart') }}</button>
    </div>
  </div>
</div>
@endsection

@section('sticky')
  <a href="{{ wa_link(__('Salam KHULO! I have a question about :product.', ['product' => $product->name])) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"floating"}'
     class="fixed bottom-4 right-4 z-40 hidden h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-ink shadow-card lg:flex" aria-label="{{ __('Chat on WhatsApp') }}">@include('partials.icon-wa')</a>
@endsection
