@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x grid gap-10 lg:grid-cols-2">
  <div>
    <h1 class="text-3xl sm:text-4xl">{{ __('Contact us') }}</h1>
    <p class="mt-3 text-lg text-ink-soft">{{ __('The fastest way to reach us is WhatsApp.') }}</p>
    <div class="mt-6 space-y-3">
      <a class="btn-wa w-full sm:w-auto" href="{{ wa_link(__('Salam KHULO!')) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"contact"}'>@include('partials.icon-wa') WhatsApp {{ setting('phone') }}</a>
      <a class="btn-secondary w-full sm:w-auto" href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}">📞 {{ __('Call') }} {{ setting('phone') }}</a>
    </div>
    <dl class="mt-8 space-y-3"><div><dt class="text-sm text-ink-soft">{{ __('Address') }}</dt><dd class="font-semibold">{{ setting('address') }}</dd></div><div><dt class="text-sm text-ink-soft">{{ __('Hours') }}</dt><dd class="font-semibold">{{ setting('hours') }}</dd></div><div><dt class="text-sm text-ink-soft">Email</dt><dd class="font-semibold"><a class="underline" href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></dd></div></dl>
  </div>
  <form method="POST" action="{{ route('contact.send') }}" class="card space-y-4 p-5 sm:p-8 self-start">
    @csrf <x-antispam />
    <h2 class="text-xl">{{ __('Send a message') }}</h2>
    <div><label class="label" for="name">{{ __('Your name') }}</label><input id="name" name="name" value="{{ old('name') }}" class="input" required>@error('name')<p class="error-text">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="phone">{{ __('Phone / WhatsApp') }}</label><input id="phone" name="phone" value="{{ old('phone') }}" class="input" inputmode="tel" placeholder="03XX-XXXXXXX" required>@error('phone')<p class="error-text">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="message">{{ __('Message') }}</label><textarea id="message" name="message" rows="4" class="input" required>{{ old('message') }}</textarea>@error('message')<p class="error-text">{{ $message }}</p>@enderror</div>
    <button class="btn-primary" type="submit">{{ __('Send message') }}</button>
  </form>
</div></section>
@endsection
