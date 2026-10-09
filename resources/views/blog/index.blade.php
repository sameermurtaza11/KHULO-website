@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x">
  <h1 class="text-3xl sm:text-4xl">{{ __('Packaging guides') }}</h1>
  <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
    @foreach($posts as $p)<a href="{{ route('blog.show', $p->slug) }}" class="card flex flex-col p-6 transition hover:-translate-y-0.5"><p class="text-xs font-semibold uppercase tracking-wide text-ink-soft">{{ $p->published_at->format('j M Y') }}</p><h2 class="mt-2 text-xl">{{ $p->title }}</h2><p class="mt-2 flex-1 text-ink-soft">{{ $p->excerpt }}</p><span class="mt-4 font-semibold underline decoration-spark decoration-2 underline-offset-4">{{ __('Read') }} →</span></a>@endforeach
  </div>
  <div class="mt-8">{{ $posts->links() }}</div>
</div></section>
@endsection
