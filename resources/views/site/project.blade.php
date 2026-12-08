@extends('layouts.site')
@section('content')
@php
    $tags = $project->tag_list;
    $hasFacts = $project->client || $project->year || $tags;
@endphp

<header class="wrap pd-head">
    <nav class="crumbs ar-crumbs" aria-label="Breadcrumb">
        <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('projects') }}">Projects</a></li>
            <li aria-current="page">{{ $project->title }}</li>
        </ol>
    </nav>

    <div class="pd-head-in">
        <div>
            @if($tags)<div class="ptags pd-tags">@foreach($tags as $t)<span>{{ $t }}</span>@endforeach</div>@endif
            <h1>{{ $project->title }}</h1>
        </div>
        <div class="pd-head-r">
            @if($project->summary)<p>{{ $project->summary }}</p>@endif
            @if($project->url)
                <a class="btn-blue" href="{{ href($project->url) }}" target="_blank" rel="noopener noreferrer">Visit project <x-icon name="arrow-up-right" /></a>
            @endif
        </div>
    </div>
</header>

<figure class="wrap pd-cover reveal">
    <img src="{{ img($project->image) }}" alt="{{ $project->title }}" fetchpriority="high" decoding="async">
</figure>

<section class="wrap pd-main{{ $hasFacts ? '' : ' solo' }}">
    @if($hasFacts)
    <aside class="pd-facts reveal" aria-label="Project details">
        <h2>Project details</h2>
        <dl>
            @if($project->client)<div><dt>Client</dt><dd>{{ $project->client }}</dd></div>@endif
            @if($project->year)<div><dt>Year</dt><dd>{{ $project->year }}</dd></div>@endif
            @if($tags)<div><dt>Services</dt><dd>{{ implode(', ', $tags) }}</dd></div>@endif
        </dl>
        @if($project->url)<a class="pd-visit" href="{{ href($project->url) }}" target="_blank" rel="noopener noreferrer">Visit project <x-icon name="arrow-up-right" /></a>@endif
        <a class="pd-ask" href="{{ route('contact') }}">Start a similar project <x-icon name="arrow-right" /></a>
    </aside>
    @endif

    <article class="prose pd-body reveal">{!! $project->body !!}</article>
</section>

@if($prev || $next)
<nav class="wrap pd-nav" aria-label="More projects">
    @if($prev)<a href="{{ route('project', $prev->slug) }}" rel="prev"><small><x-icon name="arrow-left" /> Previous project</small><b>{{ $prev->title }}</b></a>@else<span></span>@endif
    @if($next)<a class="r" href="{{ route('project', $next->slug) }}" rel="next"><small>Next project <x-icon name="arrow-right" /></small><b>{{ $next->title }}</b></a>@else<span></span>@endif
</nav>
@endif

@if($others->count())
<section class="wrap pd-more">
    <div class="blog-more-head"><h2 class="block-title">More projects</h2><a class="btn-light" href="{{ route('projects') }}">All projects</a></div>
    <div class="pj-grid">
        @foreach($others as $p)
            <a class="pj-card" href="{{ route('project', $p->slug) }}">
                <div class="ph">
                    <img src="{{ img($p->image) }}" alt="{{ $p->title }}" loading="lazy" decoding="async">
                    <span class="go" aria-hidden="true"><x-icon name="arrow-up-right" /></span>
                </div>
                <div class="info">
                    <div class="top"><h3>{{ $p->title }}</h3></div>
                    @if($p->tag_list)<div class="ptags">@foreach($p->tag_list as $t)<span>{{ $t }}</span>@endforeach</div>@endif
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="dark-cta reveal"><h2>Have a project in mind?</h2><a class="btn-dark" href="{{ route('contact') }}">Let’s talk</a></section>
<div class="page-end"></div>
@endsection
