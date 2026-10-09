@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  <h1 class="text-3xl sm:text-4xl">{{ $page->title }}</h1>
  <div class="prose-khulo mt-6">{!! $page->body !!}</div>
</div></section>
@endsection
