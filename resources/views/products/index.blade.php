@extends('layouts.app')
@section('content')
<section class="section">
  <div class="container-x">
    <h1>{{ __('Our products') }}</h1>
    <p class="mt-3 max-w-2xl text-lg text-ink-soft">{{ __('Everything you need for a branded unboxing, from just 50–100 pieces.') }}</p>
    <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
      @foreach($products as $p)<x-product-card :product="$p" />@endforeach
    </div>
    <div class="mt-10 card flex flex-col items-start justify-between gap-4 p-6 sm:flex-row sm:items-center">
      <div><h2 class="text-xl">{{ __('Not sure what you need?') }}</h2><p class="text-ink-soft">{{ __('Try the sample kit or tell us about your product on WhatsApp.') }}</p></div>
      <div class="flex flex-wrap gap-3"><a href="{{ route('sample-kit') }}" class="btn-secondary">{{ __('Sample kit') }}</a><a href="{{ route('quote.create') }}" class="btn-primary">{{ __('Get a quote') }}</a></div>
    </div>
  </div>
</section>
@endsection
