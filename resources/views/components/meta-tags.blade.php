<title>{{ $meta->title($title) }}</title>

@if ($meta->description($description))
    <meta name="description"
          content="{{ $meta->description($description) }}">
@endif

@if ($canonicalUrl = $meta->canonical($canonical))
    <link rel="canonical"
          href="{{ $canonicalUrl }}">
@endif

@if ($meta->robotsDirectives($noindex))
    <meta name="robots"
          content="{{ $meta->robotsDirectives($noindex) }}" />
@endif

@foreach ($meta->verifications() as $name => $content)
    <meta name="{{ $name }}"
          content="{{ $content }}" />
@endforeach

@foreach ($meta->standardMetas($author) as $name => $content)
    <meta name="{{ $name }}"
          content="{{ $content }}" />
@endforeach

@foreach ($meta->hrefLangLinks($hreflang) as $locale => $url)
    <link rel="alternate"
          hreflang="{{ $locale }}"
          href="{{ $url }}">
@endforeach

@foreach ($meta->ogData($type, $title, $description, $updatedAt) as $tag => $value)
    <meta property="og:{{ $tag }}"
          content="{{ $value }}">
@endforeach

@foreach ($meta->ogLocaleAlternates($hreflang) as $locale)
    <meta property="og:locale:alternate"
          content="{{ $locale }}">
@endforeach

@foreach ($meta->ogImage($image) as $tag => $value)
    <meta property="og:{{ $tag }}"
          content="{{ $value }}">
@endforeach

@foreach ($meta->twitterData($title, $description, $image) as $tag => $value)
    <meta name="twitter:{{ $tag }}"
          content="{{ $value }}" />
@endforeach

@foreach ($meta->articleData($article) as $tag => $value)
    <meta property="article:{{ $tag }}"
          content="{{ $value }}">
@endforeach

@foreach ($meta->aiMetas() as $aiMeta)
    <meta name="{{ $aiMeta['name'] }}"
          content="{{ $aiMeta['content'] }}">
@endforeach

@if ($llmsTxt = $meta->llmsTxtUrl())
    <link rel="describedby"
          href="{{ $llmsTxt }}">
@endif

@if ($humansTxt = $meta->humansTxtUrl())
    <link rel="author"
          type="text/plain"
          href="{{ $humansTxt }}">
@endif

@if ($fediverseCreator = $meta->fediverseCreator())
    <meta name="fediverse:creator"
          content="{{ $fediverseCreator }}">
@endif

@foreach ($meta->extraMetas() as $extra)
    <meta @isset($extra['name'])
              name="{{ $extra['name'] }}"
          @endisset
          @isset($extra['property'])
              property="{{ $extra['property'] }}"
          @endisset
          content="{{ $extra['content'] }}">
@endforeach

@foreach ($meta->extraLinks() as $link)
    <link @foreach ($link as $attribute => $value) {{ $attribute }}="{{ $value }}" @endforeach>
@endforeach

@if ($gtm = $meta->gtm())
    @if (config('meta-tags.stacks.gtm_script'))
        @pushOnce(config('meta-tags.stacks.gtm_script'), 'meta-tags-gtm')
            @include('meta-tags::partials.gtm-script', ['gtm' => $gtm])
        @endPushOnce
    @else
        @include('meta-tags::partials.gtm-script', ['gtm' => $gtm])
    @endif

    @if (config('meta-tags.stacks.gtm_noscript'))
        @pushOnce(config('meta-tags.stacks.gtm_noscript'), 'meta-tags-gtm-noscript')
            @include('meta-tags::partials.gtm-noscript', ['gtm' => $gtm])
        @endPushOnce
    @else
        @include('meta-tags::partials.gtm-noscript', ['gtm' => $gtm])
    @endif
@endif

@if ($pixelId = $meta->facebookPixelId())
    @if (config('meta-tags.stacks.facebook_pixel'))
        @pushOnce(config('meta-tags.stacks.facebook_pixel'), 'meta-tags-fb-pixel')
            @include('meta-tags::partials.facebook-pixel', ['pixelId' => $pixelId])
        @endPushOnce
    @else
        @include('meta-tags::partials.facebook-pixel', ['pixelId' => $pixelId])
    @endif
@endif

@if ($clarityId = $meta->msClarityId())
    @if (config('meta-tags.stacks.ms_clarity'))
        @pushOnce(config('meta-tags.stacks.ms_clarity'), 'meta-tags-clarity')
            @include('meta-tags::partials.ms-clarity', ['clarityId' => $clarityId])
        @endPushOnce
    @else
        @include('meta-tags::partials.ms-clarity', ['clarityId' => $clarityId])
    @endif
@endif

@if (config('meta-tags.stacks.json_ld'))
    @pushOnce(config('meta-tags.stacks.json_ld'), 'meta-tags-json-ld')
        @include('meta-tags::partials.json-ld', ['script' => $meta->toScript($schemas, $breadcrumb)])
    @endPushOnce
@else
    @include('meta-tags::partials.json-ld', ['script' => $meta->toScript($schemas, $breadcrumb)])
@endif
