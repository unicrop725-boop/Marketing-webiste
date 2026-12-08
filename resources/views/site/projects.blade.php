@extends('layouts.site')
@section('content')
@php
    $allTags = $projects->flatMap(fn ($p) => $p->tag_list)->unique()->values();
    // a wide lead card only when it leaves the 2-column grid evenly filled
    $useLead = $projects->count() % 2 === 1;
    $slug = fn ($t) => \Illuminate\Support\Str::slug($t);
@endphp

<header class="wrap bx-head pj-head">
    <div class="bx-head-in">
        <div>
            <span class="eyebrow"><i></i>Projects</span>
            <h1>{{ headline(cms('projects.title')) }}</h1>
        </div>
        <div class="bx-head-r">
            @if(cms('projects.subtitle'))<p>{{ cms('projects.subtitle') }}</p>@endif
            @if($projects->count())<span class="pj-total"><b>{{ $projects->count() }}</b> {{ \Illuminate\Support\Str::plural('project', $projects->count()) }}</span>@endif
        </div>
    </div>
</header>

<section class="wrap pj-main">
    @if($allTags->count() > 1)
        <div class="pj-filter" role="group" aria-label="Filter projects by discipline">
            <button type="button" class="on" data-pj-filter="all" aria-pressed="true">All</button>
            @foreach($allTags as $t)
                <button type="button" data-pj-filter="{{ $slug($t) }}" aria-pressed="false">{{ $t }}</button>
            @endforeach
        </div>
    @endif

    <div class="pj-grid" data-pj-grid>
        @forelse($projects as $p)
            <a class="pj-card reveal {{ $useLead && $loop->first ? 'pj-lead' : '' }}" href="{{ route('project', $p->slug) }}"
               data-tags="{{ $p->tag_list ? implode(' ', array_map($slug, $p->tag_list)) : '' }}">
                <div class="ph">
                    <img src="{{ img($p->image) }}" alt="{{ $p->title }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                    <span class="go" aria-hidden="true"><x-icon name="arrow-up-right" /></span>
                </div>
                <div class="info">
                    <div class="top">
                        <h2>{{ $p->title }}</h2>
                        @if($p->year || $p->client)
                            <span class="yr">{{ collect([$p->client, $p->year])->filter()->implode(' · ') }}</span>
                        @endif
                    </div>
                    @if($p->summary)<p>{{ \Illuminate\Support\Str::limit($p->summary, 140) }}</p>@endif
                    @if($p->tag_list)<div class="ptags">@foreach($p->tag_list as $t)<span>{{ $t }}</span>@endforeach</div>@endif
                </div>
            </a>
        @empty
            <p class="pj-empty">New work is on the way — check back soon.</p>
        @endforelse
        <p class="pj-empty" data-pj-empty hidden>No projects in this category yet.</p>
    </div>
</section>

<section class="dark-cta reveal"><h2>Have a project in mind?</h2><a class="btn-dark" href="{{ route('contact') }}">Let’s talk</a></section>
<div class="page-end"></div>
@endsection
