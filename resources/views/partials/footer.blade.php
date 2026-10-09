@php($cityPages = \App\Models\DeliveryRate::where('has_page', true)->where('is_active', true)->get(['city', 'slug']))
<footer class="mt-16 bg-ink text-paper">
  <div class="container-x grid gap-10 py-12 sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <x-logo :dark="true" class="h-10 w-auto" />
      <p class="mt-4 text-sm text-paper/80">{{ setting('tagline') }}</p>
      <p class="mt-4 text-sm text-paper/80">{{ setting('address') }}</p>
      <p class="mt-2 text-sm"><a class="underline decoration-spark decoration-2 underline-offset-4" href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}">{{ setting('phone') }}</a></p>
      <p class="mt-1 text-sm text-paper/80">{{ setting('hours') }}</p>
      <p class="mt-1 text-sm"><a class="underline" href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></p>
      <p class="mt-4 flex gap-4 text-sm">
        @if(setting('instagram'))<a class="underline" href="{{ setting('instagram') }}" rel="noopener" target="_blank">Instagram</a>@endif
        @if(setting('facebook'))<a class="underline" href="{{ setting('facebook') }}" rel="noopener" target="_blank">Facebook</a>@endif
      </p>
    </div>
    <div>
      <h2 class="mb-3 text-base font-semibold text-paper">{{ __('Products') }}</h2>
      <ul class="space-y-2 text-sm">
        @foreach(\App\Models\Product::active()->where('type', 'custom')->get(['name', 'slug']) as $p)
          <li><a class="hover:underline" href="{{ url('/'.$p->slug) }}">{{ $p->name }}</a></li>
        @endforeach
        <li><a class="hover:underline" href="{{ route('sample-kit') }}">{{ __('Sample kit') }}</a></li>
      </ul>
    </div>
    <div>
      <h2 class="mb-3 text-base font-semibold text-paper">{{ __('Who we serve') }}</h2>
      <ul class="space-y-2 text-sm">
        @foreach(\App\Models\ContentPage::where('type', 'industry')->where('is_active', true)->orderBy('sort')->get(['title', 'slug']) as $pg)
          <li><a class="hover:underline" href="{{ url('/'.$pg->slug) }}">{{ \Illuminate\Support\Str::of($pg->title)->replace('Packaging for ', '')->ucfirst() }}</a></li>
        @endforeach
        @foreach($cityPages as $c)
          <li><a class="hover:underline" href="{{ url('/mailer-boxes-'.$c->slug) }}">{{ __('Packaging in :city', ['city' => $c->city]) }}</a></li>
        @endforeach
      </ul>
    </div>
    <div>
      <h2 class="mb-3 text-base font-semibold text-paper">{{ __('Company') }}</h2>
      <ul class="space-y-2 text-sm">
        <li><a class="hover:underline" href="{{ url('/about') }}">{{ __('About') }}</a></li>
        <li><a class="hover:underline" href="{{ route('pricing') }}">{{ __('Pricing & MOQ') }}</a></li>
        <li><a class="hover:underline" href="{{ route('gallery') }}">{{ __('Our work') }}</a></li>
        <li><a class="hover:underline" href="{{ route('blog') }}">{{ __('Blog') }}</a></li>
        <li><a class="hover:underline" href="{{ route('faq') }}">FAQ</a></li>
        <li><a class="hover:underline" href="{{ route('contact') }}">{{ __('Contact') }}</a></li>
        <li><a class="hover:underline" href="{{ route('track') }}">{{ __('Track order') }}</a></li>
        <li><a class="hover:underline" href="{{ url('/shipping-policy') }}">{{ __('Shipping') }}</a></li>
        <li><a class="hover:underline" href="{{ url('/returns-and-reprint-policy') }}">{{ __('Returns & reprint') }}</a></li>
        <li><a class="hover:underline" href="{{ url('/privacy-policy') }}">{{ __('Privacy') }}</a></li>
        <li><a class="hover:underline" href="{{ url('/terms-and-conditions') }}">{{ __('Terms') }}</a></li>
      </ul>
    </div>
  </div>
  <div class="border-t border-paper/15 py-5 text-center text-sm text-paper/70">© {{ date('Y') }} KHULO. {{ __('Box khulo. Brand dikhao.') }}</div>
</footer>
