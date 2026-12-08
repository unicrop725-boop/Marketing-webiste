{{-- Shared inner-page header. Vars: $title (string), $subtitle (string|null), $eyebrow (string|null) --}}
<section class="pagehead" data-parallax>
    <div class="pagehead-bg" data-parallax-speed="0.5" aria-hidden="true">
        <svg viewBox="0 0 1440 300" preserveAspectRatio="none">
            <defs>
                <linearGradient id="phg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#6a82ff"/><stop offset="1" stop-color="#2038c8"/></linearGradient>
            </defs>
            <path d="M0 300V250C220 245 420 215 640 170C760 146 820 104 900 102C1000 100 1120 190 1440 214V300Z" fill="url(#phg)" opacity=".95"/>
            <path d="M900 102C1000 100 1120 190 1440 214V300H940C1010 230 980 160 900 102Z" fill="#0b1560" opacity=".4"/>
        </svg>
    </div>
    <div class="pagehead-in" data-parallax-speed="1.7">
        @if(!empty($eyebrow))<span class="eyebrow"><i></i>{{ $eyebrow }}</span>@endif
        <h1 class="reveal">{{ headline($title) }}</h1>
        @if(!empty($subtitle))<p class="reveal">{{ $subtitle }}</p>@endif
    </div>
</section>
