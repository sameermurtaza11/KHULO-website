@props(['items'])
<div class="divide-y divide-kraft-200 overflow-hidden rounded-2xl bg-white shadow-card">
  @foreach($items as $f)
    <details class="group p-5" @if($loop->first) open @endif>
      <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-base font-semibold sm:text-lg">
        {{ is_array($f) ? ($f['q'] ?? $f['question']) : $f->question }}
        <span class="text-2xl text-spark transition group-open:rotate-45" aria-hidden="true">+</span>
      </summary>
      <p class="mt-3 text-ink-soft">{{ is_array($f) ? ($f['a'] ?? $f['answer']) : $f->answer }}</p>
    </details>
  @endforeach
</div>
