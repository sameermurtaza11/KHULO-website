@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  <h1 class="text-3xl sm:text-4xl">FAQ</h1>
  <div class="mt-6"><x-faq :items="$faqs" /></div>
  <div class="card mt-8 p-6"><p class="font-semibold">{{ __('Still have a question?') }}</p><a class="btn-wa mt-3" href="{{ wa_link(__('Salam KHULO! I have a question.')) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"faq"}'>@include('partials.icon-wa') {{ __('Ask on WhatsApp') }}</a></div>
</div></section>
@endsection
