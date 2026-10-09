@extends('admin.two-factor-layout')
@section('title', 'Set up two-factor sign-in')
@section('body')
  <p class="mt-3 text-center text-ink-soft">Admin access needs a second step. Scan this QR code with Google Authenticator, Microsoft Authenticator or Authy, then enter the 6-digit code.</p>
  <div class="mx-auto mt-4 w-56 rounded-xl bg-white p-2 [&_svg]:h-auto [&_svg]:w-full">{!! $qr !!}</div>
  <p class="mt-3 text-center text-xs text-ink-soft">Can’t scan? Enter this key manually:<br><code class="select-all break-all font-semibold">{{ $secret }}</code></p>
  <form method="POST" action="{{ route('admin.2fa.confirm') }}" class="mt-5 space-y-3">@csrf
    <label class="label" for="code">6-digit code</label>
    <input id="code" name="code" class="input text-center text-2xl tracking-[0.4em]" inputmode="numeric" maxlength="6" autocomplete="one-time-code" autofocus required>
    @error('code')<p class="error-text">{{ $message }}</p>@enderror
    <button class="btn-primary w-full" type="submit">Turn on two-factor</button>
  </form>
@endsection
