@extends('layouts.site')
@section('content')
@php $valueIcons = ['bulb', 'refresh', 'check', 'message-circle', 'user', 'tag']; @endphp

<header class="wrap bx-head st-head">
    <div class="bx-head-in">
        <div>
            <span class="eyebrow"><i></i>Studio</span>
            <h1>{{ headline(cms('studio.title')) }}</h1>
        </div>
        <div class="bx-head-r">
            @if(cms('studio.subtitle'))<p>{{ cms('studio.subtitle') }}</p>@endif
            <div class="st-actions">
                <a class="btn-blue" href="{{ route('contact') }}">Work with us <x-icon name="arrow-right" /></a>
                @if($team->count())<a class="btn-light" href="#team">Meet the team</a>@endif
            </div>
        </div>
    </div>
</header>

@if($img = img(cms('studio.image'), 'img/studio.svg'))
<figure class="wrap st-cover reveal"><img src="{{ $img }}" alt="" width="1600" height="640" fetchpriority="high" decoding="async"></figure>
@endif

<section class="wrap st-about">
    <div class="st-about-h reveal">
        <span class="eyebrow"><i></i>About us</span>
        <h2>{{ headline(cms('studio.about_title')) }}</h2>
    </div>
    <div class="prose st-about-b reveal">{!! cms('studio.about_body') !!}</div>
</section>

@php $values = lines(cms('studio.values'), 2); @endphp
@if(count($values))
<section class="wrap st-values" aria-label="Our values">
    @foreach($values as $i => [$t, $d])
        <div class="st-val reveal">
            <span class="ic"><x-icon :name="$valueIcons[$i % count($valueIcons)]" /></span>
            <span class="n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $t }}</h3>
            <p>{{ $d }}</p>
        </div>
    @endforeach
</section>
@endif

@if($team->count())
<section class="wrap st-team" id="team">
    <div class="st-team-head reveal">
        <h2>{{ cms('studio.team_title') }}</h2>
        <span class="st-count">{{ $team->count() }} {{ \Illuminate\Support\Str::plural('person', $team->count()) }}</span>
    </div>
    <div class="st-grid">
        @foreach($team as $m)
            @php $tag = $m->link ? 'a' : 'div'; @endphp
            <{{ $tag }} class="st-member reveal" @if($m->link) href="{{ href($m->link) }}" aria-label="{{ $m->name }} — profile" @endif>
                <div class="ph">
                    <img src="{{ img($m->photo, 'img/a1.svg') }}" alt="{{ $m->name }}" loading="lazy" width="480" height="533">
                    @if($m->link)<span class="go"><x-icon name="arrow-up-right" /></span>@endif
                </div>
                <h3>{{ $m->name }}</h3>
                <span class="role">{{ $m->role }}</span>
                @if($m->bio)<p>{{ $m->bio }}</p>@endif
            </{{ $tag }}>
        @endforeach
    </div>
</section>
@endif

<section class="dark-cta reveal"><h2>Want to join the journey?</h2><a class="btn-dark" href="{{ route('contact') }}">Get in touch</a></section>
<div class="page-end"></div>
@endsection
