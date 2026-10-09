@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x grid items-center gap-10 lg:grid-cols-2">
  <div class="aspect-[4/3] overflow-hidden rounded-3xl shadow-card"><x-illustration type="mailer" variant="open" class="h-full w-full" /></div>
  <div>
    <p class="badge">{{ __('Credited on your next order') }}</p>
    <h1 class="mt-3 text-3xl sm:text-4xl">{{ $kit->name }}</h1>
    <p class="mt-3 text-lg text-ink-soft">{{ $kit->description }}</p>
    <p class="mt-5 font-display text-4xl font-bold">{{ rs(setting('sample_kit_price')) }}</p>
    <p class="text-sm text-ink-soft">{{ __('Get :a credit code for your next order of :m or more (valid 90 days).', ['a' => rs(setting('sample_kit_credit')), 'm' => rs(setting('sample_credit_min_order'))]) }}</p>
    <h2 class="mt-6 text-lg">{{ __("What's inside") }}</h2>
    <ul class="mt-2 list-disc space-y-1 pl-5 text-ink-soft"><li>{{ __('Printed mailer box (Medium, kraft)') }}</li><li>{{ __('Printed courier bag') }}</li><li>{{ __('Paper bag with twisted handles') }}</li><li>{{ __('Sticker seals + thank-you card') }}</li><li>{{ __('Material swatches (kraft, white) and a price sheet') }}</li></ul>
    <form method="POST" action="{{ route('sample-kit.add') }}" class="mt-7 flex flex-col gap-3 sm:flex-row">@csrf
      <button class="btn-primary" type="submit">{{ __('Add sample kit to cart') }}</button>
      <a class="btn-wa" href="{{ wa_link(__('Salam KHULO! I want the sample kit.')) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"sample_kit"}'>@include('partials.icon-wa') WhatsApp</a>
    </form>
    <p class="mt-3 text-sm text-ink-soft">{{ __('Cash on delivery available for the kit.') }}</p>
  </div>
</div></section>
@endsection
