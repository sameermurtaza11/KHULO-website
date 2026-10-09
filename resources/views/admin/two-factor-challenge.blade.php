@extends('admin.two-factor-layout')
@section('title', 'Two-factor check')
@section('body')
  <p class="mt-3 text-center text-ink-soft">Enter the 6-digit code from your authenticator app, or a recovery code.</p>
  <form method="POST" action="{{ route('admin.2fa.verify') }}" class="mt-5 space-y-3">@csrf
    <label class="label" for="code">Code</label>
    <input id="code" name="code" class="input text-center text-2xl tracking-widest" autocomplete="one-time-code" autofocus required>
    @error('code')<p class="error-text">{{ $message }}</p>@enderror
    <button class="btn-primary w-full" type="submit">Verify</button>
  </form>
@endsection
