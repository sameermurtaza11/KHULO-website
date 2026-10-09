@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-xl text-center">
  <p class="text-5xl" aria-hidden="true">✅</p>
  <h1 class="mt-4 text-3xl">{{ __('Shukriya, :name!', ['name' => \Illuminate\Support\Str::before($quote->name, ' ')]) }}</h1>
  <p class="mt-3 text-lg text-ink-soft">{{ __('We received your quote request :ref. We will reply with a price — usually within a few working hours.', ['ref' => $quote->reference]) }}</p>
  <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
    <a class="btn-primary" href="{{ wa_link(__('Salam KHULO! I just sent quote request :ref.', ['ref' => $quote->reference])) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"rfq_thanks"}'>{{ __('Chat on WhatsApp for faster reply') }}</a>
    <a class="btn-secondary" href="{{ $quote->url() }}">{{ __('View my request') }}</a>
  </div>
</div></section>
@endsection
