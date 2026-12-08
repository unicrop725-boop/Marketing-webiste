{{-- Renders the SeoData built by App\Services\Seo. Do not hand-write meta tags in views. Var: $seo --}}
<title>{{ $seo->title }}</title>
<meta name="description" content="{{ $seo->description }}">
@if($seo->robots)<meta name="robots" content="{{ $seo->robots }}">@endif
<link rel="canonical" href="{{ $seo->canonical }}">
@if($seo->prev)<link rel="prev" href="{{ $seo->prev }}">@endif
@if($seo->next)<link rel="next" href="{{ $seo->next }}">@endif
@if($seo->feed)<link rel="alternate" type="application/rss+xml" title="{{ cms('site.name') }} — RSS" href="{{ url('/feed.xml') }}">@endif
<meta property="og:type" content="{{ $seo->ogType }}">
<meta property="og:site_name" content="{{ cms('site.name') }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:description" content="{{ $seo->description }}">
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:locale" content="{{ str_replace('-', '_', app(\App\Services\Seo::class)->locale()) }}">
@if($seo->image)
<meta property="og:image" content="{{ $seo->image }}">
@if($seo->imageWidth && $seo->imageHeight)<meta property="og:image:width" content="{{ $seo->imageWidth }}"><meta property="og:image:height" content="{{ $seo->imageHeight }}">@endif
@if($seo->imageAlt)<meta property="og:image:alt" content="{{ $seo->imageAlt }}">@endif
@endif
@foreach($seo->meta as [$prop, $content])<meta property="{{ $prop }}" content="{{ $content }}">
@endforeach
<meta name="twitter:card" content="{{ $seo->image ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo->title }}">
<meta name="twitter:description" content="{{ $seo->description }}">
@if($seo->image)<meta name="twitter:image" content="{{ $seo->image }}">@endif
@if($ld = $seo->jsonLd())<script type="application/ld+json">{!! $ld !!}</script>@endif
