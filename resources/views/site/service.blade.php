@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => $service->title, 'subtitle' => $service->summary, 'eyebrow' => 'Service'])

@php
    $imgs = array_values(array_filter([$service->image, $service->image_2, $service->image_3]));
    $phone = cms('contact.phone');
    $email = cms('contact.email');
@endphp

@if(count($imgs))
<section class="wrap sv-gallery n{{ count($imgs) }}" aria-label="{{ $service->title }} gallery">
    @foreach($imgs as $im)
        <figure class="reveal"><img src="{{ img($im) }}" alt="{{ $service->title }} — image {{ $loop->iteration }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}"></figure>
    @endforeach
</section>
@endif

<section class="wrap sv-main">
    <article class="prose sv-body reveal">{!! $service->body !!}</article>

    <aside class="sv-side reveal" aria-label="Get started">
        <div class="sv-cta">
            <span class="sv-kicker">{{ $service->title }}</span>
            <h2>Ready to get started?</h2>
            <p>{{ cms('contact_page.subtitle') }}</p>
            <a class="btn-blue" href="{{ route('contact') }}">Start your project <x-icon name="arrow-right" /></a>
            @if($email || $phone)
            <ul class="sv-contact">
                @if($email)<li><span>Email</span><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                @if($phone)<li><span>Phone</span><a href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}">{{ $phone }}</a></li>@endif
            </ul>
            @endif
        </div>
    </aside>
</section>

@if($others->count())
<section class="wrap block sv-more">
    <div class="blog-more-head"><h2 class="block-title">Other services</h2><a class="btn-light" href="{{ route('services') }}">All services</a></div>
    <div class="sv-grid">
        @foreach($others as $o)
            <a class="sv-card" href="{{ route('service', $o->slug) }}">
                <span class="n"><x-icon :name="service_icon($o->slug, $loop->index)" stroke="1.7" />{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3>{{ $o->title }}</h3>
                <p>{{ \Illuminate\Support\Str::limit($o->summary, 110) }}</p>
                <span class="go"><x-icon name="arrow-up-right" /></span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="dark-cta reveal"><h2>Let's work together</h2><a class="btn-dark" href="{{ route('contact') }}">Start Your Project</a></section>
<div class="page-end"></div>
@endsection
