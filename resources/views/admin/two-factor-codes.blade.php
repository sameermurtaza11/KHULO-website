@extends('admin.two-factor-layout')
@section('title', 'Save your recovery codes')
@section('body')
  <p class="mt-3 text-center text-ink-soft">Each code works once if you lose your phone. Store them somewhere safe — they will not be shown again.</p>
  <ul class="mt-4 grid grid-cols-2 gap-2 rounded-xl bg-kraft-100 p-4 text-center font-mono text-sm">@foreach($codes as $c)<li class="select-all">{{ $c }}</li>@endforeach</ul>
  <a href="/admin" class="btn-primary mt-5 w-full">I saved them — open admin</a>
@endsection
