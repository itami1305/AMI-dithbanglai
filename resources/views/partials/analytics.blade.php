{{-- Google Analytics 4: chỉ tải khi đã khai báo GA_MEASUREMENT_ID trong .env --}}
@if (config('site.ga_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ config('site.ga_id') }}"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', @js(config('site.ga_id')));
    @if (session('lead_sent'))
    gtag('event', 'generate_lead', { form: @js(session('lead_sent')) });
    @endif
</script>
@endif
