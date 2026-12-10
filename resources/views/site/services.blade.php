@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => cms('services.title'), 'subtitle' => cms('services.subtitle'), 'eyebrow' => 'Services'])

<section class="wrap block">
    @foreach($services as $i => $s)
        <a class="svc-card reveal" href="{{ route('service', $s->slug) }}">
            <span class="n">({{ $i + 1 }})</span>
            <div>
                <span class="svc-ic" aria-hidden="true"><x-icon :name="service_icon($s->slug, $i)" stroke="1.7" /></span>
                <h3>{{ $s->title }}</h3>
                <p style="margin-top:10px">{{ $s->summary }}</p>
                <span class="go">Learn more <x-icon name="arrow-narrow-right" /></span>
            </div>
            @if($s->image)<img src="{{ img($s->image) }}" alt="{{ $s->title }}" loading="lazy">@endif
        </a>
    @endforeach
</section>

<section class="dark-cta reveal">
    <h2>{{ cms('services.cta_title') }}</h2>
    <a class="btn-dark" href="{{ route('contact') }}">{{ cms('services.cta_button') }}</a>
</section>
<div class="page-end"></div>
@endsection
