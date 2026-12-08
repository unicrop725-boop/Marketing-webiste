@extends('layouts.site')

@section('content')
@php
    $av = $avatars->values();
    $avImg = fn ($i) => $av->count() ? img($av[$i % $av->count()]->photo, 'img/a1.svg') : asset('img/a1.svg');
@endphp

{{-- ═════════════ HERO ═════════════ --}}
<section class="hero" data-parallax>
    <div class="hero-art" data-parallax-speed="0.5" aria-hidden="true">
        @if($heroImg = img(cms('home.hero.image')))
            <img src="{{ $heroImg }}" alt="" style="width:100%;height:100%;object-fit:cover">
        @else
            <svg viewBox="0 0 1440 862" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="dLight" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#b9c6ff"/><stop offset=".3" stop-color="#7c93ff"/><stop offset=".62" stop-color="#4a68ff"/><stop offset="1" stop-color="#2a45e0"/>
                    </linearGradient>
                    <radialGradient id="dGlow" cx="760" cy="520" r="330" gradientUnits="userSpaceOnUse">
                        <stop offset="0" stop-color="#e3e9ff" stop-opacity=".75"/><stop offset="1" stop-color="#e3e9ff" stop-opacity="0"/>
                    </radialGradient>
                    <linearGradient id="dDark" x1="860" y1="430" x2="1380" y2="860" gradientUnits="userSpaceOnUse">
                        <stop offset="0" stop-color="#1f35b8"/><stop offset=".35" stop-color="#152690"/><stop offset="1" stop-color="#0b1560"/>
                    </linearGradient>
                    <radialGradient id="dLip" cx="900" cy="450" r="150" gradientUnits="userSpaceOnUse">
                        <stop offset="0" stop-color="#6f86ff" stop-opacity=".85"/><stop offset="1" stop-color="#6f86ff" stop-opacity="0"/>
                    </radialGradient>
                    <linearGradient id="dTongue" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0" stop-color="#8da1ff" stop-opacity="0"/><stop offset="1" stop-color="#b9c6ff" stop-opacity=".55"/>
                    </linearGradient>
                </defs>

                {{-- peach dune (lit face) --}}
                <path d="M0 683C110 668 160 650 237 627C380 598 470 590 546 571C600 553 635 536 663 520C705 497 740 481 770 470C812 455 842 440 865 428L1110 515V862H0Z" fill="url(#dLight)"/>
                <path d="M0 683C110 668 160 650 237 627C380 598 470 590 546 571C600 553 635 536 663 520C705 497 740 481 770 470C812 455 842 440 865 428L1110 515V862H0Z" fill="url(#dGlow)"/>
                {{-- soft sand ripples --}}
                <g fill="none" stroke="#fff" stroke-opacity=".10" stroke-width="2">
                    <path d="M0 740C150 715 300 700 470 660C560 640 650 600 740 540"/>
                    <path d="M0 790C170 760 360 740 560 690C680 660 770 610 840 560"/>
                    <path d="M0 835C200 800 420 780 650 722C740 698 800 670 850 640"/>
                </g>

                {{-- dark red folded sheet --}}
                <path d="M865 428L982 431C1100 445 1300 480 1440 513V862H855V657C930 620 1030 590 1078 571C1105 560 1118 540 1110 515C1090 495 1040 505 982 497C920 490 870 470 863 449C858 438 860 430 865 428Z" fill="url(#dDark)"/>
                <path d="M865 428L982 431C1100 445 1300 480 1440 513V862H855V657C930 620 1030 590 1078 571C1105 560 1118 540 1110 515C1090 495 1040 505 982 497C920 490 870 470 863 449C858 438 860 430 865 428Z" fill="url(#dLip)"/>
                {{-- sheen on the sheet --}}
                <path d="M900 440C1040 450 1220 485 1440 530V548C1230 505 1040 470 900 460Z" fill="#fff" opacity=".10"/>
                <path d="M870 430C930 428 985 432 1040 440" fill="none" stroke="#9fb0ff" stroke-opacity=".7" stroke-width="2"/>
                {{-- tongue of light entering the red --}}
                <path d="M982 497C1040 505 1090 495 1110 515C1118 540 1105 560 1078 571C1030 590 960 612 925 628C990 590 1010 545 982 497Z" fill="url(#dTongue)"/>
            </svg>
        @endif
    </div>

    <div class="hero-in" data-parallax-speed="1.7">
        <h1 class="reveal">{{ headline(cms('home.hero.title')) }}</h1>
        <div class="hero-join reveal">
            <span>{{ cms('home.hero.join_prefix') }}</span>
            <span class="avatar-stack">
                @for($i = 0; $i < 5; $i++)<img src="{{ $avImg($i) }}" alt="" loading="lazy">@endfor
            </span>
            <span>{{ cms('home.hero.join_suffix') }}</span>
        </div>
        <p class="hero-text reveal">{{ cms('home.hero.text') }}</p>
    </div>

    @if($heroCards->count())
    <div class="hero-cards">
        @foreach($heroCards as $c)
            <a class="hero-card" href="{{ href($c->url) }}">
                <div class="hc-top"><span>{{ $c->label }}</span>
                    <svg class="arr" width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M2 8L8 2M3 2h5v5"/></svg>
                </div>
                <div class="hc-body">
                    <h3>{{ headline($c->title) }}</h3>
                    @if($c->image)<img src="{{ img($c->image) }}" alt="" loading="lazy">@endif
                </div>
            </a>
        @endforeach
    </div>
    @endif
</section>

{{-- ═════════════ LOGOS ═════════════ --}}
@if($logos->count())
<div class="logos">
    <small>{{ cms('home.logos.label') }}</small>
    <div class="logos-list">
        @foreach($logos as $l)
            @php $tag = $l->url ? 'a' : 'span'; @endphp
            <{{ $tag }} class="lg lg-{{ $l->font_style }}" @if($l->url) href="{{ href($l->url) }}" target="_blank" rel="noopener" @endif>
                @if($l->image)<img src="{{ img($l->image) }}" alt="{{ $l->name }}" loading="lazy">@else{{ $l->name }}@endif
            </{{ $tag }}>
        @endforeach
    </div>
</div>
@endif

{{-- ═════════════ STATEMENT ═════════════ --}}
<section class="statement">
    <p class="big reveal">{{ cms('home.statement.dark') }} <span>{{ cms('home.statement.light') }}</span></p>
    <p class="small reveal">{{ headline(cms('home.statement.sub_dark')) }} <span>{{ cms('home.statement.sub_light') }}</span></p>
</section>

{{-- ═════════════ TRUSTED PANEL ═════════════ --}}
<section class="trust reveal">
    <img class="float f1" src="{{ img(cms('home.trust.icon1'), 'img/i1.svg') }}" alt="">
    @if($ic2 = img(cms('home.trust.icon2')))<img class="float f2" src="{{ $ic2 }}" alt="">@endif
    <div class="trust-l">
        <h2>{{ headline(cms('home.trust.title')) }}</h2>
        <p>{{ cms('home.trust.text') }}</p>
    </div>
    <div class="tcards" tabindex="0">
        @foreach($highlights as $h)
            @if($h->type === 'avatars')
                <div class="tcard white">
                    <div class="av-rows">
                        <div class="av-row">@for($i = 0; $i < 5; $i++)<img src="{{ $avImg($i) }}" alt="" draggable="false" loading="lazy">@endfor</div>
                        <div class="av-row">@for($i = 5; $i < 11; $i++)<img src="{{ $avImg($i) }}" alt="" draggable="false" loading="lazy">@endfor</div>
                    </div>
                    <div class="row"><span class="big">{{ $h->value }}</span><span class="lbl">{{ $h->label }}</span></div>
                </div>
            @elseif($h->type === 'stat')
                <div class="tcard dark">
                    <div class="top">
                        <div><span class="big">{{ $h->value }}</span><div class="lbl">{{ $h->label }}</div></div>
                        @if($h->badge)<div class="badge"><img src="{{ asset('img/laurel.svg') }}" alt=""><span>{{ $h->badge }}</span></div>@endif
                    </div>
                    <p>{{ $h->text }}</p>
                </div>
            @else
                <div class="tcard photo"><img src="{{ img($h->image) }}" alt="" draggable="false" loading="lazy"></div>
            @endif
        @endforeach
    </div>
</section>

{{-- ═════════════ CTA + SERVICES ═════════════ --}}
<section class="wrap">
    <div class="cta">
        <div>
            <span class="eyebrow reveal"><i></i>{{ cms('home.cta.eyebrow') }}</span>
            <h2 class="reveal">{{ headline(cms('home.cta.title')) }}</h2>
            <a class="btn-cta reveal" href="{{ href(cms('home.cta.url')) }}">{{ cms('home.cta.button') }}
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </div>
        <div class="cta-r reveal">
            <p>{{ cms('home.cta.text') }}</p>
            <div class="chips">
                @foreach(lines(cms('home.cta.chips')) as $chip)
                    <span class="chip"><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="6.2"/><path d="M5.3 8.2l1.8 1.8 3.4-3.6"/></svg>{{ $chip }}</span>
                @endforeach
            </div>
        </div>
    </div>

    @if($services->count())
    <div class="acc reveal">
        @foreach($services as $i => $s)
            <div class="acc-row {{ $i === 0 ? 'open' : '' }}">
                <div class="n">({{ $i + 1 }})</div>
                <div class="ttl">
                    <h3>{{ $s->title }}</h3>
                    <p class="d-open">{{ $s->summary }}</p>
                </div>
                <div class="right">
                    <div class="imgs">
                        @foreach(array_filter([$s->image, $s->image_2, $s->image_3]) as $im)
                            <img src="{{ img($im) }}" alt="" loading="lazy">
                        @endforeach
                    </div>
                    <p class="d-closed">{{ $s->summary }}</p>
                </div>
                <span class="tg" aria-hidden="true"></span>
            </div>
        @endforeach
    </div>
    @endif

    @if(cms('home.projects.show') == '1' && $projects->count())
    <div class="pgrid section-pad">
        @foreach($projects as $p)
            <a class="pcard reveal" href="{{ route('project', $p->slug) }}">
                <img src="{{ img($p->image) }}" alt="{{ $p->title }}" loading="lazy">
                <div class="meta">
                    <h3>{{ $p->title }}</h3>
                    <div class="ptags">@foreach($p->tag_list as $t)<span>{{ $t }}</span>@endforeach</div>
                </div>
            </a>
        @endforeach
    </div>
    @endif
</section>

@endsection
