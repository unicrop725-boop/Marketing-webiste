@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => cms('pricing.title'), 'subtitle' => cms('pricing.subtitle'), 'eyebrow' => 'Pricing'])

<section class="wrap block" style="padding-top:60px">
    <div class="cols cols-3">
        @foreach($plans as $p)
            <div class="plan reveal {{ $p->is_featured ? 'featured' : '' }}">
                @if($p->is_featured)<span class="tag-pop">Most popular</span>@endif
                <h3>{{ $p->name }}</h3>
                <div class="price">{{ $p->price }}<small>{{ $p->period }}</small></div>
                <p>{{ $p->description }}</p>
                <ul>
                    @foreach(lines($p->features) as $f)
                        <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>{{ $f }}</li>
                    @endforeach
                </ul>
                <a class="btn-dark" href="{{ href($p->cta_url) }}">{{ $p->cta_label }}</a>
            </div>
        @endforeach
    </div>
    @if(cms('pricing.note'))<p class="note">{{ cms('pricing.note') }}</p>@endif
</section>
<div class="page-end"></div>
@endsection
