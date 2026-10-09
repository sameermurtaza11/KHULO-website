@php($navProducts = \App\Models\Product::active()->where('type', 'custom')->get(['name', 'slug', 'type']))
<header class="sticky top-0 z-50 border-b border-kraft-200 bg-paper/95 backdrop-blur" x-data="{ open: false, prod: false }" @keydown.escape.window="open = false; prod = false">
  <div class="container-x flex h-16 items-center justify-between gap-3">
    <a href="{{ url('/') }}" class="shrink-0" aria-label="KHULO — {{ __('home') }}"><x-logo class="h-9 w-auto sm:h-10" /></a>

    <nav class="hidden items-center gap-1 lg:flex" aria-label="Main">
      <div class="relative" @mouseleave="prod = false">
        <button type="button" class="rounded-lg px-3 py-2 font-medium hover:bg-kraft-100" @click="prod = !prod" @mouseenter="prod = true" :aria-expanded="prod">{{ __('Products') }} ▾</button>
        <div x-show="prod" x-cloak class="absolute left-0 top-full w-64 rounded-2xl bg-white p-2 shadow-card" @click.outside="prod = false">
          @foreach($navProducts as $p)
            <a href="{{ url('/'.$p->slug) }}" class="block rounded-lg px-3 py-2.5 hover:bg-kraft-100">{{ $p->name }}</a>
          @endforeach
        </div>
      </div>
      <a href="{{ route('pricing') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-kraft-100">{{ __('Pricing') }}</a>
      <a href="{{ route('sample-kit') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-kraft-100">{{ __('Sample kit') }}</a>
      <a href="{{ route('gallery') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-kraft-100">{{ __('Our work') }}</a>
      <a href="{{ route('track') }}" class="rounded-lg px-3 py-2 font-medium hover:bg-kraft-100">{{ __('Track order') }}</a>
    </nav>

    <div class="flex items-center gap-2">
      <a href="{{ route('lang', app()->getLocale() === 'ur' ? 'en' : 'ur') }}" class="hidden rounded-lg px-2 py-2 text-sm font-semibold hover:bg-kraft-100 sm:inline-block" hreflang="{{ app()->getLocale() === 'ur' ? 'en' : 'ur' }}">{{ app()->getLocale() === 'ur' ? 'English' : 'Roman Urdu' }}</a>
      <a href="{{ route('quote.create') }}" class="btn-secondary btn-sm hidden md:inline-flex">{{ __('Get a quote') }}</a>
      <a href="{{ route('cart') }}" class="relative inline-flex h-11 min-w-[44px] items-center justify-center rounded-xl border-2 border-ink px-3 font-semibold" aria-label="{{ __('Cart') }}">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 4h2l2.4 11h10.2L20 7H6.2"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
        @if($cartCount ?? 0)<span class="absolute -right-2 -top-2 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-spark px-1 text-xs font-bold text-ink">{{ $cartCount }}</span>@endif
      </a>
      <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded-xl border-2 border-ink lg:hidden" @click="open = !open" :aria-expanded="open" aria-label="Menu">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path x-show="!open" d="M4 7h16M4 12h16M4 17h16"/><path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18"/></svg>
      </button>
    </div>
  </div>

  <nav x-show="open" x-cloak class="border-t border-kraft-200 bg-paper lg:hidden" aria-label="Mobile">
    <div class="container-x grid gap-1 py-3">
      @foreach($navProducts as $p)
        <a href="{{ url('/'.$p->slug) }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ $p->name }}</a>
      @endforeach
      <hr class="my-1 border-kraft-200">
      <a href="{{ route('pricing') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('Pricing') }}</a>
      <a href="{{ route('sample-kit') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('Sample kit') }}</a>
      <a href="{{ route('gallery') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('Our work') }}</a>
      <a href="{{ route('track') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('Track order') }}</a>
      <a href="{{ route('quote.create') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('Get a quote') }}</a>
      <a href="{{ route('account') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ __('My account') }}</a>
      <a href="{{ route('lang', app()->getLocale() === 'ur' ? 'en' : 'ur') }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">{{ app()->getLocale() === 'ur' ? 'English' : 'Roman Urdu' }}</a>
      <a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}" class="rounded-lg px-3 py-3 font-medium hover:bg-kraft-100">📞 {{ setting('phone') }}</a>
    </div>
  </nav>
</header>
