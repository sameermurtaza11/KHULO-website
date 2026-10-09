@php
  $seo = array_merge([
    'title' => setting('site_name').' — '.setting('tagline'),
    'description' => 'Custom packaging with low MOQ from 50 pcs: mailer boxes, courier bags, paper bags, stickers. Instant price, free design check. Islamabad & Rawalpindi.',
    'canonical' => url()->current(),
    'image' => asset('images/og-default.png'),
    'robots' => 'index,follow',
    'type' => 'website',
    'jsonld' => [],
  ], $seo ?? []);
  $fullTitle = str_contains($seo['title'], 'KHULO') ? $seo['title'] : $seo['title'].' | KHULO';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() === 'ur' ? 'ur-Latn' : 'en' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $fullTitle }}</title>
  <meta name="description" content="{{ $seo['description'] }}">
  <meta name="robots" content="{{ $seo['robots'] }}">
  <link rel="canonical" href="{{ $seo['canonical'] }}">
  <meta name="theme-color" content="#1B1713">
  @if(setting('gsc_verification'))<meta name="google-site-verification" content="{{ setting('gsc_verification') }}">@endif
  <meta property="og:site_name" content="KHULO">
  <meta property="og:type" content="{{ $seo['type'] }}">
  <meta property="og:title" content="{{ $fullTitle }}">
  <meta property="og:description" content="{{ $seo['description'] }}">
  <meta property="og:url" content="{{ $seo['canonical'] }}">
  <meta property="og:image" content="{{ $seo['image'] }}">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
  <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
  <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <script type="application/ld+json">{!! json_encode(\App\Support\Seo::localBusiness(), JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
  @foreach($seo['jsonld'] as $block)
    <script type="application/ld+json">{!! json_encode($block, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
  @endforeach
  @stack('head')
</head>
<body class="min-h-screen">
  <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[100] focus:rounded-lg focus:bg-ink focus:px-4 focus:py-3 focus:text-paper">{{ __('Skip to content') }}</a>
  @include('partials.header')
  <main id="main" class="min-h-[60vh]">
    @if(session('status'))
      <div class="container-x pt-4"><div role="status" class="rounded-xl bg-green-100 px-4 py-3 text-green-900">{{ session('status') }}</div></div>
    @endif
    @yield('content')
  </main>
  @include('partials.footer')

  @hasSection('sticky')
    @yield('sticky')
  @else
    <a href="{{ wa_link(__('Salam KHULO! I need help with packaging.')) }}" target="_blank" rel="noopener" data-track="whatsapp_click" data-track-params='{"where":"floating"}'
       class="fixed bottom-4 right-4 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-ink shadow-card hover:scale-105 focus-visible:outline-ink" aria-label="{{ __('Chat on WhatsApp') }}">
      @include('partials.icon-wa')
    </a>
  @endif

  @include('partials.analytics')
  @stack('scripts')
</body>
</html>
