@props(['product'])
<a href="{{ $product->url() }}" class="card group flex flex-col overflow-hidden transition hover:-translate-y-0.5" data-track="product_tile_click" data-track-params='{"product":"{{ $product->slug }}"}'>
  <div class="aspect-[4/3] overflow-hidden bg-kraft-100">
    @if($product->image)
      <img src="{{ \App\Support\Img::url($product->image) }}" alt="{{ $product->name }}" loading="lazy" width="400" height="300" class="h-full w-full object-cover">
    @else
      <x-illustration :type="$product->illustration" variant="printed" class="h-full w-full transition group-hover:scale-105" />
    @endif
  </div>
  <div class="flex flex-1 flex-col p-4 sm:p-5">
    <h3 class="font-display">{{ $product->name }}</h3>
    <p class="mt-1 flex-1 text-sm text-ink-soft">{{ $product->short_description }}</p>
    <p class="mt-3 flex items-baseline justify-between">
      <span class="text-sm text-ink-soft">{{ __('from') }} <strong class="text-lg text-ink">{{ rs($product->from_price, $product->from_price < 20 ? 1 : 0) }}</strong>/{{ __('piece') }}</span>
      <span class="text-sm font-semibold underline decoration-spark decoration-2 underline-offset-4">{{ __('Get price') }} →</span>
    </p>
  </div>
</a>
