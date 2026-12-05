@php
    use App\Support\Settings;
    use App\Support\Tracking;
    $gtm = Settings::get('gtm_container_id');
    $ga4 = Settings::get('ga4_measurement_id');
    $pixel = Settings::get('meta_pixel_id');
    $enabled = Tracking::shouldLoad();
    $events = $enabled ? Tracking::pull() : [];
@endphp
@if ($enabled && $gtm)
<script>
    window.dataLayer = window.dataLayer || [];
    @foreach ($events as $event)
    {!! Tracking::dataLayerCalls($event) !!}
    @endforeach
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',{{ Js::from($gtm) }});
</script>
@endif
@if ($enabled && $ga4)
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag() { dataLayer.push(arguments); }
    gtag('js', new Date());
    gtag('config', {{ Js::from($ga4) }});
    @foreach ($events as $event)
    {!! Tracking::gtagCall($event) !!};
    @endforeach
</script>
@endif
@if ($enabled && $pixel)
<script>
    !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', {{ Js::from($pixel) }});
    fbq('track', 'PageView');
    @foreach ($events as $event)
    @if ($pixelCall = Tracking::pixelCall($event))
    {!! $pixelCall !!};
    @endif
    @endforeach
</script>
@endif
