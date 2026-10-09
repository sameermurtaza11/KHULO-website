@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-md">
  <h1 class="text-3xl">{{ __('Enter your code') }}</h1>
  <form method="POST" action="{{ route('account.verify.post') }}" class="card mt-6 space-y-4 p-6">@csrf
    <div><label class="label" for="identifier">{{ __('Mobile number') }}</label><input id="identifier" name="identifier" value="{{ old('identifier', $identifier) }}" class="input" inputmode="tel" required></div>
    <div><label class="label" for="code">{{ __('6-digit code') }}</label><input id="code" name="code" class="input text-center text-2xl tracking-[0.4em]" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>@error('code')<p class="error-text">{{ $message }}</p>@enderror</div>
    <button class="btn-primary w-full" type="submit">{{ __('Verify') }}</button>
  </form>
</div></section>
@endsection
