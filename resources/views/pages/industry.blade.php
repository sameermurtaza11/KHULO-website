@extends('layouts.app')
@section('content')
<section class="bg-kraft-100"><div class="container-x py-10 sm:py-14">
  <p class="badge">{{ $page->title }}</p>
  <h1 class="mt-3 max-w-3xl">{{ $page->hero_heading }}</h1>
  <p class="mt-3 max-w-2xl text-lg text-ink-soft">{{ $page->hero_sub }}</p>
  <div class="mt-6 flex flex-col gap-3 sm:flex-row">
    @if($product)<a class="btn-primary" href="{{ $product->url() }}" data-track="industry_cta">{{ __('Get price for :p', ['p' => $product->name]) }}</a>@endif
    <a class="btn-wa" href="{{ wa_link(__('Salam KHULO! I need packaging — :t', ['t' => $page->title])) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"industry"}'>@include('partials.icon-wa') WhatsApp</a>
  </div>
</div></section>
<section class="section"><div class="container-x grid gap-10 lg:grid-cols-[1.4fr_1fr]">
  <div class="prose-khulo">{!! $page->body !!}</div>
  <aside class="space-y-5">
    @if($product)<div class="card overflow-hidden"><div class="aspect-[4/3] bg-kraft-100"><x-illustration :type="$product->illustration" variant="printed" class="h-full w-full" /></div><div class="p-5"><h2 class="text-lg">{{ $product->name }}</h2><p class="mt-1 text-sm text-ink-soft">{{ __('from') }} {{ rs($product->from_price, $product->from_price < 20 ? 1 : 0) }}/{{ __('piece') }} · MOQ {{ $product->moq }}</p><a class="btn-primary btn-sm mt-3" href="{{ $product->url() }}">{{ __('Open calculator') }}</a></div></div>@endif
    <div class="card p-5"><h2 class="text-lg">{{ __('Start small') }}</h2><p class="mt-1 text-sm text-ink-soft">{{ __('Try the sample kit first — credited on your next order.') }}</p><a class="btn-secondary btn-sm mt-3" href="{{ route('sample-kit') }}">{{ __('Sample kit') }}</a></div>
  </aside>
</div></section>
@if($faqs->isNotEmpty())<section class="section pt-0"><div class="container-x max-w-3xl"><h2>FAQ</h2><div class="mt-4"><x-faq :items="$faqs" /></div></div></section>@endif
@endsection
