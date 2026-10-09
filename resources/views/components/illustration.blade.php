@props(['type' => 'mailer', 'variant' => 'closed', 'class' => 'w-full h-full'])
{{-- Brand-style flat illustrations used until real product photography is uploaded in the admin. --}}
<svg viewBox="0 0 400 300" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ ucfirst($type) }} illustration" {{ $attributes->merge(['class' => $class]) }}>
  <rect width="400" height="300" fill="#F3E5D3"/>
  <ellipse cx="200" cy="262" rx="130" ry="14" fill="#1B1713" opacity=".08"/>
  @switch($type)
    @case('bag')
      <path d="M110 70h180l12 190H98z" fill="#F4F4F2" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
      <path d="M110 70h180l4 40H106z" fill="#E4E4E0" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
      <rect x="150" y="100" width="100" height="16" rx="3" fill="#A4733C" opacity=".35"/>
      @if($variant !== 'open')
      <text x="200" y="190" text-anchor="middle" font-family="Poppins,Arial" font-weight="700" font-size="38" fill="#1B1713">khulo</text>
      <path d="M262 150l3 8 8 3-8 3-3 8-3-8-8-3 8-3z" fill="#F25C2A"/>
      @endif
      @break
    @case('paper')
      <path d="M130 100h140l10 160H120z" fill="#C8935A" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
      <path d="M130 100h140l3 24H127z" fill="#A4733C" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
      <path d="M165 100c0-45 70-45 70 0" fill="none" stroke="#1B1713" stroke-width="4" stroke-linecap="round"/>
      @if($variant !== 'open')
      <text x="200" y="198" text-anchor="middle" font-family="Poppins,Arial" font-weight="700" font-size="32" fill="#1B1713">khulo</text>
      @endif
      @break
    @case('pizza')
      <path d="M70 130l60-40h140l60 40v110H70z" fill="#C8935A" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
      <path d="M70 130h260" stroke="#1B1713" stroke-width="3"/>
      @if($variant === 'open')<path d="M130 90l-14-40h168l-14 40z" fill="#A4733C" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>@endif
      @if($variant !== 'open')
      <circle cx="200" cy="186" r="38" fill="#FAF6F0" stroke="#1B1713" stroke-width="3"/>
      <path d="M200 166l4 10 10 4-10 4-4 10-4-10-10-4 10-4z" fill="#F25C2A"/>
      @endif
      @break
    @case('sticker')
      <circle cx="150" cy="140" r="62" fill="#FAF6F0" stroke="#1B1713" stroke-width="3"/>
      <path d="M150 104l6 16 16 6-16 6-6 16-6-16-16-6 16-6z" fill="#F25C2A"/>
      <text x="150" y="190" text-anchor="middle" font-family="Poppins,Arial" font-weight="700" font-size="20" fill="#1B1713">khulo</text>
      <rect x="230" y="110" width="110" height="64" rx="6" fill="#C8935A" stroke="#1B1713" stroke-width="3" transform="rotate(8 285 142)"/>
      <rect x="240" y="124" width="90" height="10" rx="3" fill="#FAF6F0" transform="rotate(8 285 142)"/>
      @break
    @case('card')
      <rect x="90" y="90" width="190" height="120" rx="8" fill="#FAF6F0" stroke="#1B1713" stroke-width="3" transform="rotate(-6 185 150)"/>
      <rect x="130" y="70" width="190" height="120" rx="8" fill="#C8935A" stroke="#1B1713" stroke-width="3" transform="rotate(5 225 130)"/>
      <text x="225" y="138" text-anchor="middle" font-family="Poppins,Arial" font-weight="700" font-size="24" fill="#1B1713" transform="rotate(5 225 130)">shukriya!</text>
      <path d="M265 100l3 8 8 3-8 3-3 8-3-8-8-3 8-3z" fill="#F25C2A"/>
      @break
    @default {{-- mailer --}}
      @if($variant === 'open')
        <polygon points="90,150 310,150 290,92 110,92" fill="#A4733C" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
        <path d="M90 150h220l-12 100H102z" fill="#C8935A" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
        <path d="M200 74l5 14 14 5-14 5-5 14-5-14-14-5 14-5z" fill="#F25C2A"/>
      @else
        <path d="M85 120l115-40 115 40v125l-115 30-115-30z" fill="#C8935A" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
        <path d="M85 120l115 35 115-35M200 155v120" fill="none" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
        <path d="M85 120l115-40 115 40-115 35z" fill="#A4733C" stroke="#1B1713" stroke-width="3" stroke-linejoin="round"/>
        @if($variant === 'printed')
          <text x="142" y="222" text-anchor="middle" font-family="Poppins,Arial" font-weight="700" font-size="30" fill="#1B1713" transform="rotate(14 142 222)">khulo</text>
          <path d="M200 56l5 14 14 5-14 5-5 14-5-14-14-5 14-5z" fill="#F25C2A"/>
        @endif
      @endif
  @endswitch
</svg>
