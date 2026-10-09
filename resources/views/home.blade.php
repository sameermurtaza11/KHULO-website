@extends('layouts.app')
@section('content')
{{-- Hero --}}
<section class="bg-paper">
  <div class="container-x grid items-center gap-8 py-10 sm:py-14 lg:grid-cols-2 lg:gap-14">
    <div>
      <p class="badge mb-4">{{ __('MOQ from 50 pcs') }} · {{ __('Islamabad & Rawalpindi') }}</p>
      <h1>{{ __('Box khulo.') }} <span class="text-kraft-dark">{{ __('Brand dikhao.') }}</span></h1>
      <p class="mt-4 max-w-xl text-lg text-ink-soft">{{ __('Custom printed boxes, courier bags and paper bags in small quantities. See your price in 60 seconds — no signup.') }}</p>
      <div class="mt-7 flex flex-col gap-3 sm:flex-row">
        <a href="#calculator" class="btn-primary" data-track="hero_cta_click">{{ __('Instant price dekhein') }}</a>
        <a href="{{ wa_link(__('Salam KHULO! I want packaging for my brand.')) }}" target="_blank" rel="noopener" class="btn-wa" data-track="whatsapp_click" data-track-params='{"where":"hero"}'>@include('partials.icon-wa') {{ __('WhatsApp pe baat karein') }}</a>
      </div>
      <p class="mt-4 text-sm text-ink-soft">{{ __('Free design check · Proof in 24 hours · Reprint if our print is wrong') }}</p>
    </div>
    <div class="relative mx-auto w-full max-w-lg">
      <div class="aspect-[4/3] overflow-hidden rounded-3xl shadow-card"><x-illustration type="mailer" variant="printed" class="h-full w-full" /></div>
    </div>
  </div>
</section>

{{-- Trust strip --}}
<section class="border-y border-kraft-200 bg-white" aria-label="{{ __('Why KHULO') }}">
  <ul class="container-x grid grid-cols-2 gap-4 py-5 text-sm font-semibold sm:grid-cols-4">
    <li class="flex items-center gap-2"><span aria-hidden="true">📦</span> {{ __('MOQ 50–100 pcs') }}</li>
    <li class="flex items-center gap-2"><span aria-hidden="true">🛵</span> {{ __('Same-day delivery in Isb/Pindi') }}</li>
    <li class="flex items-center gap-2"><span aria-hidden="true">✅</span> {{ __('Free design check') }}</li>
    <li class="flex items-center gap-2"><span aria-hidden="true">🔁</span> {{ __('Reprint policy') }}</li>
  </ul>
</section>

{{-- Products --}}
<section class="section" id="products">
  <div class="container-x">
    <h2>{{ __('What do you need to pack?') }}</h2>
    <p class="mt-2 text-ink-soft">{{ __('Pick a product — your price is on the next screen.') }}</p>
    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
      @foreach($products as $p)<x-product-card :product="$p" />@endforeach
    </div>
  </div>
</section>

{{-- Mini calculator --}}
<section class="bg-kraft-100 section" id="calculator" x-data="calculator({ products: @js($calc), url: '{{ route('price') }}', csrf: '{{ csrf_token() }}' })">
  <div class="container-x grid items-start gap-8 lg:grid-cols-2">
    <div>
      <h2>{{ __('Quick price calculator') }}</h2>
      <p class="mt-2 text-ink-soft">{{ __('Choose a product, size and quantity. Fine-tune material and print on the product page.') }}</p>
      <div class="mt-6 grid gap-4">
        <div><label class="label" for="c-product">{{ __('Product') }}</label>
          <select id="c-product" class="input" x-model="slug"><template x-for="p in products" :key="p.slug"><option :value="p.slug" x-text="p.name"></option></template></select></div>
        <div><label class="label" for="c-size">{{ __('Size') }}</label>
          <select id="c-size" class="input" x-model.number="sizeId"><template x-for="s in product.sizes" :key="s.id"><option :value="s.id" x-text="s.label"></option></template></select></div>
        <div><label class="label" for="c-qty">{{ __('Quantity') }}</label>
          <select id="c-qty" class="input" x-model.number="qty"><template x-for="n in product.qty_options" :key="n"><option :value="n" x-text="n + ' pcs'"></option></template></select></div>
        <div><label class="label" for="c-city">{{ __('Delivery city (optional)') }}</label>
          <select id="c-city" class="input" x-model="city" @change="calc()"><option value="">{{ __('Choose city…') }}</option>@foreach($cities as $c)<option value="{{ $c->slug }}">{{ $c->city }}</option>@endforeach</select></div>
      </div>
    </div>
    <div class="card p-6 sm:p-8" aria-live="polite">
      <p class="text-sm font-semibold uppercase tracking-wide text-ink-soft">{{ __('Estimated price') }}</p>
      <template x-if="q && q.ok">
        <div>
          <p class="mt-2 font-display text-4xl font-bold sm:text-5xl" :class="loading ? 'opacity-50' : ''" x-text="'Rs ' + fmt(q.total - (q.delivery_fee || 0))"></p>
          <p class="mt-1 text-ink-soft"><span x-text="'Rs ' + (Math.round(q.unit_price * 10) / 10) + ' / piece'"></span> · <span x-text="qty + ' pcs'"></span></p>
          <ul class="mt-4 space-y-1 text-sm text-ink-soft">
            <li x-show="q.die_charge > 0" x-text="'Includes one-time die charge Rs ' + fmt(q.die_charge)"></li>
            <li x-show="q.delivery_fee !== null" x-text="q.delivery_fee === 0 ? 'Free delivery to ' + q.delivery_city : 'Delivery to ' + q.delivery_city + ': Rs ' + fmt(q.delivery_fee) + ' extra'"></li>
            <li x-text="q.eta.text"></li>
          </ul>
        </div>
      </template>
      <template x-if="q && !q.ok"><p class="mt-3 text-red-700" x-text="q.errors[0]"></p></template>
      <p x-show="!q" class="skeleton mt-3 h-12 w-48">&nbsp;</p>
      <p class="mt-4 text-xs text-ink-soft">{{ __('Estimated price. Final confirm after artwork check.') }}</p>
      <div class="mt-6 flex flex-col gap-3 sm:flex-row">
        <a :href="'/' + slug + '?size=' + sizeId + '&qty=' + qty + (city ? '&city=' + city : '')" class="btn-primary" data-track="calc_to_product">{{ __('Customise & order') }}</a>
        <a :href="'{{ wa_link() }}?text=' + encodeURIComponent('Salam KHULO! ' + product.name + ' x ' + qty + ' - estimate Rs ' + (q && q.ok ? fmt(q.total) : ''))" target="_blank" rel="noopener" class="btn-wa" data-track="whatsapp_click" data-track-params='{"where":"home_calculator"}'>@include('partials.icon-wa') WhatsApp</a>
      </div>
    </div>
  </div>
</section>

{{-- How it works --}}
<section class="section">
  <div class="container-x">
    <h2>{{ __('How it works') }}</h2>
    <ol class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
      @foreach([['1', __('Get your price'), __('Pick size, material and quantity. See the price instantly.')], ['2', __('Send your logo'), __('Upload artwork or send it later on WhatsApp. We check it for free.')], ['3', __('Approve your proof'), __('Within 24 hours you get a proof. Approve with one tap — no login.')], ['4', __('We print & deliver'), __('Production in 5–7 working days. Same-day delivery in Islamabad & Pindi.')]] as [$n, $t, $d])
        <li class="card p-6"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-ink font-display font-bold text-paper">{{ $n }}</span><h3 class="mt-4">{{ $t }}</h3><p class="mt-2 text-ink-soft">{{ $d }}</p></li>
      @endforeach
    </ol>
  </div>
</section>

@if($gallery->isNotEmpty())
<section class="section bg-white">
  <div class="container-x">
    <h2>{{ __('Real orders we have printed') }}</h2>
    <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3">
      @foreach($gallery as $g)
        <figure class="overflow-hidden rounded-2xl bg-kraft-100"><img src="{{ \App\Support\Img::url($g->image) }}" alt="{{ $g->title }}" loading="lazy" class="aspect-square w-full object-cover"><figcaption class="p-3 text-sm font-medium">{{ $g->title }}</figcaption></figure>
      @endforeach
    </div>
  </div>
</section>
@endif

@if($testimonials->isNotEmpty())
<section class="section">
  <div class="container-x">
    <h2>{{ __('What our customers say') }}</h2>
    <div class="mt-8 grid gap-5 md:grid-cols-3">
      @foreach($testimonials as $t)
        <figure class="card p-6"><blockquote class="text-ink">“{{ $t->quote }}”</blockquote><figcaption class="mt-4 text-sm font-semibold">{{ $t->name }}@if($t->business), <span class="font-normal text-ink-soft">{{ $t->business }}</span>@endif</figcaption></figure>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- FAQ + CTA --}}
<section class="section">
  <div class="container-x max-w-3xl">
    <h2>{{ __('Common questions') }}</h2>
    <div class="mt-6"><x-faq :items="$faqs" /></div>
  </div>
</section>

<section class="bg-ink text-paper">
  <div class="container-x flex flex-col items-start justify-between gap-6 py-12 md:flex-row md:items-center">
    <div><h2 class="!text-paper">{{ __('Ready to open the box?') }}</h2><p class="mt-2 text-paper/80">{{ __('Get your price now or tell us your idea on WhatsApp.') }}</p></div>
    <div class="flex flex-col gap-3 sm:flex-row">
      <a href="#calculator" class="btn-primary">{{ __('Instant price dekhein') }}</a>
      <a href="{{ route('quote.create') }}" class="btn border-2 border-paper text-paper hover:bg-paper hover:text-ink">{{ __('Get a quote') }}</a>
    </div>
  </div>
</section>
@endsection
