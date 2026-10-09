{{-- Honeypot + time-trap (+ Cloudflare Turnstile when keys are set) --}}
<div class="hidden" aria-hidden="true">
  <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
</div>
<input type="hidden" name="_t" value="{{ \App\Support\Antispam::token() }}">
@if(config('khulo.turnstile.site_key'))
  <div class="cf-turnstile" data-sitekey="{{ config('khulo.turnstile.site_key') }}" data-appearance="interaction-only"></div>
  @once
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endonce
@endif
@error('spam')<p class="error-text" role="alert">{{ $message }}</p>@enderror
