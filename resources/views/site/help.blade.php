@extends('layouts.site')
@section('content')
@php
    $email = cms('contact.email'); $phone = cms('contact.phone'); $hours = cms('contact.hours');
    $sanitizer = app(\App\Services\HtmlSanitizer::class);
@endphp

<header class="wrap bx-head hp-head">
    <div class="bx-head-in">
        <div>
            <span class="eyebrow"><i></i>Help</span>
            <h1>{{ headline(cms('help.title')) }}</h1>
        </div>
        <div class="bx-head-r">
            @if(cms('help.subtitle'))<p>{{ cms('help.subtitle') }}</p>@endif
            @if($faqs->count() > 3)
            <div class="blog-search" role="search">
                <x-icon name="search" />
                <input type="search" data-faq-search placeholder="Search the questions…" aria-label="Search the questions" autocomplete="off">
            </div>
            @endif
        </div>
    </div>
</header>

@if($email || $phone || $hours)
<section class="wrap hp-cards" aria-label="Contact options">
    @if($email)
        <a class="hp-card reveal" href="mailto:{{ $email }}">
            <span class="ic"><x-icon name="mail" /></span>
            <span class="tx"><small>Email us</small><b>{{ $email }}</b></span>
            <x-icon name="arrow-up-right" class="go" />
        </a>
    @endif
    @if($phone)
        <a class="hp-card reveal" href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}">
            <span class="ic"><x-icon name="phone" /></span>
            <span class="tx"><small>Call us</small><b>{{ $phone }}</b></span>
            <x-icon name="arrow-up-right" class="go" />
        </a>
    @endif
    @if($hours)
        <a class="hp-card reveal" href="{{ route('contact') }}">
            <span class="ic"><x-icon name="clock" /></span>
            <span class="tx"><small>Opening hours</small><b>{{ $hours }}</b></span>
            <x-icon name="arrow-up-right" class="go" />
        </a>
    @endif
</section>
@endif

<section class="wrap hp-main">
    <div class="hp-side reveal">
        <h2>Frequently asked questions</h2>
        <p>Quick answers to what people ask us most. Can’t find yours? Send us a message and we’ll get back to you.</p>
        <a class="btn-blue" href="{{ route('contact') }}">{{ cms('help.cta') }} <x-icon name="arrow-right" /></a>
        <p class="hp-count" aria-live="polite"><span data-faq-count>{{ $faqs->count() }}</span> {{ \Illuminate\Support\Str::plural('question', $faqs->count()) }}</p>
    </div>

    <div class="ar-faq hp-faq reveal">
        @forelse($faqs as $f)
            <details data-faq-item @if($loop->first) open @endif>
                <summary>{{ $f->question }}<x-icon name="chevron-down" class="chev" /></summary>
                <div class="faq-a">{!! $sanitizer->clean((string) $f->answer) !!}</div>
            </details>
        @empty
            <p class="hp-empty">No questions yet — check back soon, or <a href="{{ route('contact') }}">get in touch</a>.</p>
        @endforelse
        <p class="hp-empty" data-faq-empty hidden>No questions match your search. <a href="{{ route('contact') }}">Ask us directly</a>.</p>
    </div>
</section>

<section class="dark-cta reveal"><h2>Still have questions?</h2><a class="btn-dark" href="{{ route('contact') }}">{{ cms('help.cta') }}</a></section>
<div class="page-end"></div>
@endsection
