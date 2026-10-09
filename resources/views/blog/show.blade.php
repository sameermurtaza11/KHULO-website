@extends('layouts.app')
@section('content')
<article class="section"><div class="container-x max-w-3xl">
  <p class="text-sm text-ink-soft"><a class="underline" href="{{ route('blog') }}">{{ __('Blog') }}</a> · {{ $post->published_at->format('j M Y') }}</p>
  <h1 class="mt-2 text-3xl sm:text-4xl">{{ $post->title }}</h1>
  <p class="mt-3 text-lg text-ink-soft">{{ $post->excerpt }}</p>
  <div class="prose-khulo mt-8">{!! $post->body !!}</div>
  <div class="card mt-10 flex flex-col items-start justify-between gap-4 p-6 sm:flex-row sm:items-center"><div><h2 class="text-xl">{{ __('Get your packaging price in 60 seconds') }}</h2><p class="text-ink-soft">{{ __('No signup. Instant estimate.') }}</p></div><a class="btn-primary" href="{{ route('products') }}">{{ __('Open the calculator') }}</a></div>
  @if($related->isNotEmpty())<h2 class="mt-12 text-xl">{{ __('More guides') }}</h2><ul class="mt-3 space-y-2">@foreach($related as $r)<li><a class="font-semibold underline" href="{{ route('blog.show', $r->slug) }}">{{ $r->title }}</a></li>@endforeach</ul>@endif
</div></article>
@endsection
