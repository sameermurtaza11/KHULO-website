@extends('layouts.app')
@section('content')
<section class="section"><div class="container-x max-w-3xl">
  <p class="badge">{{ $order->number }}</p>
  <h1 class="mt-3 text-3xl sm:text-4xl">{{ __('Your artwork proof') }}</h1>

  @if(! $proof)
    <div class="card mt-6 p-6"><p class="font-semibold">{{ __('Your proof is not ready yet.') }}</p><p class="mt-1 text-ink-soft">{{ __('We send it within 24 hours of receiving your artwork. We will message you on WhatsApp.') }}</p><a class="btn-secondary mt-4" href="{{ $order->trackUrl() }}">{{ __('Track my order') }}</a></div>
  @else
    <div class="card mt-6 overflow-hidden">
      <div class="bg-kraft-100 p-3 text-sm font-semibold">{{ __('Proof version :v', ['v' => $proof->version]) }} · {{ $proof->created_at->format('j M, g:i a') }}</div>
      @if($proof->mime === 'application/pdf')
        <iframe src="{{ $proof->signedUrl(60, true) }}" class="h-[70vh] w-full" title="Proof PDF"></iframe>
      @elseif(str_starts_with($proof->mime, 'image/'))
        <img src="{{ $proof->signedUrl(60, true) }}" alt="Proof v{{ $proof->version }}" class="w-full">
      @endif
      <div class="p-4"><a class="font-semibold underline" href="{{ $proof->signedUrl(60) }}">⬇ {{ __('Download proof') }}</a></div>
    </div>

    @if($proof->status === 'pending')
      <div class="card mt-6 p-6">
        <h2 class="text-xl">{{ __('Check before you approve') }}</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-ink-soft"><li>{{ __('Spelling, phone numbers and social handles') }}</li><li>{{ __('Size and quantity') }}</li><li>{{ __('Colours (screen colours can differ slightly from print)') }}</li></ul>
        <form method="POST" action="{{ route('proof.approve', $order->token) }}" class="mt-5 space-y-3">@csrf
          <label class="flex items-start gap-3"><input type="checkbox" name="confirm" value="1" class="mt-1 h-5 w-5 rounded border-ink text-ink focus:ring-ink"><span>{{ __('I checked the proof. It is correct and I approve it for printing.') }}</span></label>
          @error('confirm')<p class="error-text">{{ $message }}</p>@enderror
          <button class="btn-primary w-full sm:w-auto" type="submit">✓ {{ __('Approve for printing') }}</button>
        </form>
        <hr class="my-6 border-kraft-200">
        <form method="POST" action="{{ route('proof.changes', $order->token) }}" class="space-y-3">@csrf
          <label class="label" for="comment">{{ __('Need a change?') }}</label>
          <textarea id="comment" name="comment" rows="3" class="input @error('comment') input-error @enderror" placeholder="{{ __('Tell us what to change…') }}">{{ old('comment') }}</textarea>@error('comment')<p class="error-text">{{ $message }}</p>@enderror
          <button class="btn-secondary" type="submit">{{ __('Request changes') }}</button>
        </form>
      </div>
    @elseif($proof->status === 'approved')
      <div class="mt-6 rounded-xl bg-green-100 p-4 text-green-900"><strong>✓ {{ __('You approved this proof.') }}</strong> {{ __('Your order is moving to production.') }}</div>
    @elseif($proof->status === 'changes_requested')
      <div class="mt-6 rounded-xl bg-kraft-100 p-4"><strong>{{ __('Changes requested — we are working on an updated proof.') }}</strong><p class="mt-1 text-sm">{{ $proof->comment }}</p></div>
    @endif

    @if($history->count() > 1)
      <details class="mt-6"><summary class="cursor-pointer font-semibold">{{ __('Earlier versions') }}</summary>
        <ul class="mt-2 space-y-1">@foreach($history->skip(1) as $h)<li>v{{ $h->version }} — {{ $h->status }} · <a class="underline" href="{{ $h->signedUrl(30) }}">{{ __('download') }}</a></li>@endforeach</ul></details>
    @endif
  @endif
</div></section>
@endsection
