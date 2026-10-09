@props(['text'])
<span x-data="{ o: false }" class="relative inline-block align-middle">
  <button type="button" @click="o = !o" @keydown.escape="o = false" :aria-expanded="o" aria-label="What does this mean?" class="ml-1 inline-flex h-6 w-6 items-center justify-center rounded-full bg-kraft-100 text-xs font-bold text-kraft-900 hover:bg-kraft-200">?</button>
  <span x-show="o" x-cloak x-transition.opacity @click.outside="o = false" role="tooltip" class="absolute left-1/2 top-8 z-30 w-60 -translate-x-1/2 rounded-xl bg-ink p-3 text-left text-sm font-normal leading-snug text-paper shadow-card">{{ $text }}</span>
</span>
