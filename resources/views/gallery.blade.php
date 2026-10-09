@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x">
  <h1 class="text-3xl sm:text-4xl">{{ __('Our work') }}</h1>
  @if($items->isEmpty())
    <div class="card mt-8 p-8 text-center"><p class="text-lg font-semibold">{{ __('We are adding photos of real customer orders here.') }}</p><p class="mt-2 text-ink-soft">{{ __('Want to see print quality before you order? Get the sample kit.') }}</p><div class="mt-5 flex flex-wrap justify-center gap-3"><a class="btn-primary" href="{{ route('sample-kit') }}">{{ __('Sample kit') }}</a><a class="btn-wa" href="{{ wa_link(__('Salam KHULO! Please share photos of your recent work.')) }}" target="_blank" rel="noopener">@include('partials.icon-wa') {{ __('Ask for photos on WhatsApp') }}</a></div></div>
  @else
    <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">@foreach($items as $g)<figure class="overflow-hidden rounded-2xl bg-white shadow-card"><img src="{{ \App\Support\Img::url($g->image) }}" alt="{{ $g->title }}" loading="lazy" class="aspect-square w-full object-cover" width="400" height="400"><figcaption class="p-3"><p class="font-semibold">{{ $g->title }}</p>@if($g->caption)<p class="text-sm text-ink-soft">{{ $g->caption }}</p>@endif @if($g->product)<a class="text-sm underline" href="{{ $g->product->url() }}">{{ $g->product->name }}</a>@endif</figcaption></figure>@endforeach</div>
  @endif
  @if($testimonials->isNotEmpty())<h2 class="mt-12 text-2xl">{{ __('What customers say') }}</h2><div class="mt-4 grid gap-4 md:grid-cols-3">@foreach($testimonials as $t)<figure class="card p-6"><blockquote>“{{ $t->quote }}”</blockquote><figcaption class="mt-3 text-sm font-semibold">{{ $t->name }}@if($t->business), <span class="font-normal text-ink-soft">{{ $t->business }}</span>@endif</figcaption></figure>@endforeach</div>@endif
</div></section>
@endsection
