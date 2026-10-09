@extends('layouts.app')
@section('content')
<section class="section">
  <div class="container-x max-w-2xl">
    <h1 class="text-3xl sm:text-4xl">{{ __('Get a quote') }}</h1>
    <p class="mt-3 text-lg text-ink-soft">{{ __('Bulk or custom job? Tell us the basics — we reply with a PDF quote, usually within a few working hours.') }}</p>

    <form method="POST" action="{{ route('quote.store') }}" enctype="multipart/form-data" class="card mt-8 space-y-5 p-5 sm:p-8" novalidate>
      @csrf
      <x-antispam />
      <div class="grid gap-5 sm:grid-cols-2">
        <div><label class="label" for="name">{{ __('Your name') }} *</label><input id="name" name="name" value="{{ old('name') }}" class="input @error('name') input-error @enderror" autocomplete="name" required>@error('name')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="phone">{{ __('Phone / WhatsApp') }} *</label><input id="phone" name="phone" value="{{ old('phone') }}" class="input @error('phone') input-error @enderror" inputmode="tel" autocomplete="tel" placeholder="03XX-XXXXXXX" required>@error('phone')<p class="error-text">{{ $message }}</p>@enderror</div>
      </div>
      <div class="grid gap-5 sm:grid-cols-2">
        <div><label class="label" for="product">{{ __('What do you need?') }} *</label>
          <select id="product" name="product" class="input @error('product') input-error @enderror" required>
            <option value="">{{ __('Choose product…') }}</option>
            @foreach($products as $p)<option value="{{ $p->slug }}" @selected(old('product', $prefill['product'] ?? '') === $p->slug)>{{ $p->name }}</option>@endforeach
            <option value="Other / mixed order" @selected(old('product') === 'Other / mixed order')>{{ __('Other / mixed order') }}</option>
          </select>@error('product')<p class="error-text">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="quantity">{{ __('Quantity') }} *</label><input id="quantity" name="quantity" type="number" min="1" inputmode="numeric" value="{{ old('quantity', $prefill['qty'] ?? '') }}" class="input @error('quantity') input-error @enderror" required>@error('quantity')<p class="error-text">{{ $message }}</p>@enderror</div>
      </div>
      <div><label class="label" for="city">{{ __('City') }} *</label>
        <select id="city" name="city" class="input @error('city') input-error @enderror" required><option value="">{{ __('Choose city…') }}</option>@foreach($cities as $c)<option value="{{ $c->city }}" @selected(old('city', $prefill['city'] ?? '') === $c->city || old('city') === $c->slug)>{{ $c->city }}</option>@endforeach</select>@error('city')<p class="error-text">{{ $message }}</p>@enderror</div>

      <details class="rounded-xl border-2 border-kraft-200 p-4" @if($errors->hasAny(['email','deadline','budget','notes','file'])) open @endif>
        <summary class="cursor-pointer font-semibold">{{ __('Add more details (optional)') }}</summary>
        <div class="mt-4 space-y-5">
          <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="input">@error('email')<p class="error-text">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="deadline">{{ __('Deadline') }}</label><input id="deadline" name="deadline" type="date" min="{{ now()->toDateString() }}" value="{{ old('deadline') }}" class="input">@error('deadline')<p class="error-text">{{ $message }}</p>@enderror</div>
          </div>
          <div><label class="label" for="budget">{{ __('Budget') }}</label><input id="budget" name="budget" value="{{ old('budget') }}" class="input" placeholder="e.g. Rs 50,000"></div>
          <div><label class="label" for="notes">{{ __('Notes') }}</label><textarea id="notes" name="notes" rows="4" class="input" placeholder="{{ __('Sizes, colours, what you pack, anything we should know…') }}">{{ old('notes') }}</textarea></div>
          <div><label class="label" for="file">{{ __('Logo / artwork') }}</label><input id="file" name="file" type="file" accept=".pdf,.ai,.png,.jpg,.jpeg,.svg" class="input !p-2">@error('file')<p class="error-text">{{ $message }}</p>@enderror<p class="hint">PDF, AI, PNG, JPG, SVG · max 25 MB</p></div>
        </div>
      </details>

      <button type="submit" class="btn-primary w-full sm:w-auto">{{ __('Send quote request') }}</button>
      <p class="text-sm text-ink-soft">{{ __('Prefer chat?') }} <a class="font-semibold underline" href="{{ wa_link(__('Salam KHULO! I need a quote.')) }}" data-track="whatsapp_click" data-track-params='{"where":"rfq"}'>{{ __('WhatsApp us instead') }}</a></p>
    </form>
  </div>
</section>
@endsection
