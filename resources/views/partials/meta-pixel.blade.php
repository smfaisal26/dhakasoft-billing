{{-- Facebook Pixel. Only on pages with something to report, so never in the admin panel. --}}
@php($metaEvents = app(\App\Services\Meta\MetaTracking::class)->browserEvents(request()))
@if($metaEvents)
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        // Only the events below are reported, not every button and form.
        fbq('set', 'autoConfig', false, @json(\App\Services\Meta\MetaTracking::pixelId()));
        fbq('init', @json(\App\Services\Meta\MetaTracking::pixelId()));
        @foreach($metaEvents as $event)
        fbq('track', @json($event['name']), @json((object) $event['data']), {eventID: @json($event['id'])});
        @endforeach
    </script>
@endif
