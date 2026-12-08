<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php $siteName = cms('site.name'); @endphp
    {{-- title, description, canonical, robots, Open Graph, Twitter, JSON-LD: all built by App\Services\Seo --}}
    @include('partials.seo-head', ['seo' => $seo])
    @if($fav = img(cms('site.favicon')))<link rel="icon" href="{{ $fav }}">@endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <style>
        :root{--accent:{{ cms('theme.accent') }};--dark:{{ cms('theme.dark') }};--hero-bg:{{ cms('theme.hero_bg') }}}
    </style>
    <script>try{if(sessionStorage.getItem('pt')){document.documentElement.classList.add('pt-cover')}}catch(e){}</script>
    {!! cms('site.head_code') !!}
</head>
<body class="@yield('body_class')">

{{-- Page-transition bars (GSAP). Kept outside <main> so they always sit on top. --}}
<ul class="gsap-transition" aria-hidden="true">
    <li class="gsap-bg1"></li>
    <li class="gsap-bg2"></li>
    <li class="gsap-bg3"></li>
</ul>

{{-- ───────────── Header ───────────── --}}
<header class="nav" id="nav">
    <a class="logo" href="{{ route('home') }}" aria-label="{{ $siteName }}">
        @if($logo = img(cms('site.logo')))
            <img src="{{ $logo }}" alt="{{ $siteName }}" class="logo-img">
        @else
            @include('site.partials.asterisk', ['id' => 'lgN'])
            <span>{{ $siteName }}</span>
        @endif
    </a>

    <button class="burger" id="burger" aria-label="Menu" aria-expanded="false"><i></i><i></i></button>

    <div class="nav-panel" id="navPanel">
        <nav class="nav-left">
            @foreach($menuLeft as $m)
                <div class="nav-item {{ $m->children->count() ? 'has-sub' : '' }}">
                    <a href="{{ href($m->url) }}" @if($m->new_tab) target="_blank" rel="noopener" @endif>{{ $m->label }}@if($m->children->count())<i class="plus" aria-hidden="true"></i>@endif</a>
                    @if($m->children->count())
                        <div class="sub">
                            @foreach($m->children as $c)
                                <a href="{{ href($c->url) }}" @if($c->new_tab) target="_blank" rel="noopener" @endif>{{ $c->label }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>
        <div class="nav-right">
            @foreach($menuRight as $m)
                <a class="nav-link" href="{{ href($m->url) }}" @if($m->new_tab) target="_blank" rel="noopener" @endif>{{ $m->label }}</a>
            @endforeach
            @if(cms('nav.cta_show') == '1')
                <a class="btn-nav" href="{{ href(cms('nav.cta_url')) }}">
                    {{ cms('nav.cta_label') }}
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15.05 5A5 5 0 0 1 19 8.95M15.05 1A9 9 0 0 1 23 8.94m-1 7.98v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                </a>
            @endif
        </div>
    </div>
</header>

<main>
    @yield('content')
</main>

{{-- ───────────── Footer ───────────── --}}
<footer class="footer">
    <div class="foot-top">
        <div class="f-menu">
            <div class="eyebrow-s">{{ cms('footer.menu_label') }}</div>
            <ul class="foot-big">
                @foreach($menuFooter as $m)
                    <li><a href="{{ href($m->url) }}" @if($m->new_tab) target="_blank" rel="noopener" @endif>{{ $m->label }}</a><i class="sl" aria-hidden="true"></i></li>
                @endforeach
            </ul>
        </div>
        <div class="f-contact">
            <div class="eyebrow-s">{{ cms('footer.contact_label') }}</div>
            @if(cms('contact.phone'))<a class="foot-phone" href="tel:{{ preg_replace('/[^+\d]/', '', cms('contact.phone')) }}">{{ cms('contact.phone') }}</a>@endif
            @if(cms('contact.email'))<a class="foot-mail" href="mailto:{{ cms('contact.email') }}">{{ cms('contact.email') }}</a>@endif
        </div>
        <div class="f-follow">
            <div class="eyebrow-s">{{ cms('footer.follow_label') }}</div>
            <ul>
                @foreach($menuSocial as $m)
                    <li><a href="{{ href($m->url) }}" @if($m->new_tab) target="_blank" rel="noopener" @endif>{{ $m->label }}</a></li>
                @endforeach
            </ul>
        </div>

        <ul class="foot-small f-small">
            @foreach($menuSmall as $m)
                <li><a href="{{ href($m->url) }}" @if($m->new_tab) target="_blank" rel="noopener" @endif>{{ $m->label }}</a></li>
            @endforeach
        </ul>
        <p class="foot-addr f-addr">{{ cms('contact.address') }}</p>
        <a href="#nav" class="to-top f-top" aria-label="Back to top">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V4M5.5 10.5L12 4l6.5 6.5"/></svg>
        </a>
    </div>

    <div class="wordmark" aria-hidden="true">
        @include('site.partials.asterisk', ['id' => 'lgF', 'gradient' => true])
        <span>{{ cms('footer.wordmark') ?: $siteName }}</span>
    </div>

    <div class="foot-bottom">
        <span>{{ cms('footer.copyright') }}</span>
        <a href="{{ href(cms('footer.privacy_url')) }}">{{ cms('footer.privacy_label') }}</a>
        <span>{{ cms('footer.rights') }}</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.0/dist/gsap.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.15.0/dist/ScrollTrigger.min.js" defer></script>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
{!! cms('site.body_code') !!}
</body>
</html>
