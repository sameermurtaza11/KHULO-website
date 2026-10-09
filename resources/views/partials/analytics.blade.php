@php
  $ga = setting('ga4_id'); $px = setting('meta_pixel_id'); $cl = setting('clarity_id');
@endphp
@if($ga || $px || $cl)
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  (function () {
    var loaded = false;
    function load() {
      if (loaded) return; loaded = true;
      @if($ga)
      var g = document.createElement('script'); g.async = true; g.src = 'https://www.googletagmanager.com/gtag/js?id={{ $ga }}'; document.head.appendChild(g);
      gtag('js', new Date()); gtag('config', '{{ $ga }}');
      @endif
      @if($px)
      !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', '{{ $px }}'); fbq('track', 'PageView');
      @endif
      @if($cl)
      (function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window, document, "clarity", "script", "{{ $cl }}");
      @endif
    }
    // Load after the page is interactive so analytics never hurts LCP.
    ['pointerdown', 'scroll', 'keydown', 'touchstart'].forEach(function (e) { window.addEventListener(e, load, { once: true, passive: true }); });
    window.addEventListener('load', function () { setTimeout(load, 3500); });
  })();
</script>
@endif
@if(session()->has('track_events'))
<script>
  document.addEventListener('DOMContentLoaded', function () {
    @foreach(session()->pull('track_events') as $ev)
      window.khuloTrack(@json($ev['name']), @json($ev['params'] ?? []));
    @endforeach
  });
</script>
@endif
