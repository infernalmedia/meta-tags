<!-- Google Tag Manager -->
<script name="GTM-DataLayer">
    window.dataLayer = window.dataLayer || [];
</script>
<script name="GTM-Script">
    var gtmEnv = @json($gtm['env']);
    (function(w, d, s, l, i) {
        w[l] = w[l] || [];
        w[l].push({
            'gtm.start': new Date().getTime(),
            event: 'gtm.js'
        });
        var f = d.getElementsByTagName(s)[0],
            j = d.createElement(s),
            dl = l != 'dataLayer' ? '&l=' + l : '';
        j.async = true;

        let queryParameters = i + dl;
        queryParameters = gtmEnv ? queryParameters + gtmEnv : queryParameters

        j.src =
            'https://www.googletagmanager.com/gtm.js?id=' + queryParameters

        f.parentNode.insertBefore(j, f);
    })(window, document, 'script', 'dataLayer', '{{ $gtm['id'] }}');
</script>
<!-- End Google Tag Manager -->
