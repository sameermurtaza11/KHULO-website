@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-xl">
  <h1 class="text-3xl sm:text-4xl">{{ __('My account') }}</h1>
  <p class="mt-2 text-ink-soft">{{ __('See your orders, reorder in one click, and reuse saved artwork. No password needed.') }}</p>

  <form method="POST" action="{{ route('account.request') }}" class="card mt-6 space-y-4 p-5 sm:p-8">
    @csrf <x-antispam />
    <h2 class="text-xl">{{ $smsEnabled ? __('Email or mobile number') : __('Email') }}</h2>
    <div><label class="label" for="identifier">{{ $smsEnabled ? __('Email or mobile number') : __('Email you ordered with') }}</label><input id="identifier" name="identifier" class="input @error('identifier') input-error @enderror" autocomplete="username" required>@error('identifier')<p class="error-text">{{ $message }}</p>@enderror</div>
    <button class="btn-primary w-full" type="submit">{{ $smsEnabled ? __('Send me a code / link') : __('Email me a sign-in link') }}</button>
  </form>

  <form method="POST" action="{{ route('account.order') }}" class="card mt-5 space-y-4 p-5 sm:p-8">
    @csrf <x-antispam />
    <h2 class="text-xl">{{ __('Or use your order number') }}</h2>
    <div class="grid gap-4 sm:grid-cols-2">
      <div><label class="label" for="number">{{ __('Order number') }}</label><input id="number" name="number" value="{{ old('number') }}" class="input uppercase @error('number') input-error @enderror" placeholder="KH-2610-0001" required></div>
      <div><label class="label" for="phone">{{ __('Phone number') }}</label><input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" class="input" placeholder="03XX-XXXXXXX" required></div>
    </div>
    @error('number')<p class="error-text">{{ $message }}</p>@enderror
    <button class="btn-secondary w-full" type="submit">{{ __('Sign in') }}</button>
  </form>
</div></section>
@endsection
