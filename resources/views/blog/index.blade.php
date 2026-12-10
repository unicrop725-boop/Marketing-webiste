@extends('layouts.site')
@section('content')
<header class="wrap bx-head">
    <div class="bx-head-in">
        <div>
            <span class="eyebrow"><i></i>{{ $eyebrow }}</span>
            <h1>{{ headline($heading) }}</h1>
        </div>
        <div class="bx-head-r">
            @if($intro)<p>{{ $intro }}</p>@endif
            <form class="blog-search" action="{{ route('blog') }}" method="get" role="search">
                <x-icon name="search" />
                <input type="search" name="q" value="{{ $q }}" placeholder="{{ cms('resources.search_placeholder') }}" aria-label="Search articles">
            </form>
        </div>
    </div>
</header>

@php
    $currentCat = isset($category) ? $category->slug : null;
    $side = $featured ? $posts->slice(1, 3) : collect();
    $grid = $featured ? $posts->slice(4) : $posts;
@endphp

<section class="wrap blog">
    <div class="blog-bar">
        <nav class="blog-cats" aria-label="Categories">
            <a href="{{ route('blog') }}" class="{{ !$currentCat && !isset($tag) && !isset($author) ? 'on' : '' }}">All</a>
            @foreach($categoryChips as $c)
                <a href="{{ $c['url'] }}" class="{{ $currentCat === $c['slug'] ? 'on' : '' }}">{{ $c['name'] }}<em>{{ $c['count'] }}</em></a>
            @endforeach
        </nav>
    </div>

    @if($q !== '')
        <p class="blog-found">
            {{ $posts->total() }} {{ \Illuminate\Support\Str::plural('article', $posts->total()) }} matching “<b>{{ $q }}</b>” · <a href="{{ route('blog') }}">Clear</a>
        </p>
    @endif

    @isset($author)
        @if($author->credentials || $author->bio)
            <div class="author-lead">
                @if($author->credentials)<p><b>{{ $author->credentials }}</b></p>@endif
            </div>
        @endif
    @endisset

    @if($featured)
        @php $fi = $featured->cardImage(); @endphp
        <section class="bx-hero" aria-label="Featured">
            <a class="bx-lead reveal" href="{{ $featured->url }}">
                <img src="{{ $fi['src'] }}" alt="{{ $fi['alt'] }}" width="{{ $fi['w'] }}" height="{{ $fi['h'] }}" fetchpriority="high" decoding="async">
                <div class="bx-lead-tx">
                    <span class="bx-chip">Latest{!! $featured->blogCategory ? ' · ' . e($featured->blogCategory->name) : '' !!}</span>
                    <h2>{{ $featured->title }}</h2>
                    @if($featured->excerpt)<p>{{ \Illuminate\Support\Str::limit($featured->excerpt, 160) }}</p>@endif
                    <div class="bx-by">
                        @if($featured->writer)<span class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr($featured->writer->name, 0, 1)) }}</span><span>{{ $featured->writer->name }}</span>@endif
                        <time datetime="{{ $featured->published_at->toIso8601String() }}">{{ $featured->published_at->format('M d, Y') }}</time>
                        <span class="rt"><x-icon name="clock" /> {{ $featured->reading_minutes }} min read</span>
                    </div>
                </div>
            </a>
            @if($side->count())
            <div class="bx-stack">
                <h2 class="bx-label">More to read</h2>
                @foreach($side as $sp)
                    @php $si = $sp->cardImage(); @endphp
                    <a class="bx-mini reveal" href="{{ $sp->url }}">
                        <span class="th"><img src="{{ $si['src'] }}" alt="{{ $si['alt'] }}" width="{{ $si['w'] }}" height="{{ $si['h'] }}" loading="lazy" decoding="async"></span>
                        <span class="tx">
                            @if($sp->blogCategory)<span class="cat">{{ $sp->blogCategory->name }}</span>@endif
                            <b>{{ $sp->title }}</b>
                            <small><time datetime="{{ $sp->published_at->toIso8601String() }}">{{ $sp->published_at->format('M d, Y') }}</time> · {{ $sp->reading_minutes }} min read</small>
                        </span>
                    </a>
                @endforeach
            </div>
            @endif
        </section>
    @endif

    @if($grid->count() && $featured)<div class="bx-sec"><h2>All articles</h2><span>{{ $posts->total() }} {{ \Illuminate\Support\Str::plural('article', $posts->total()) }}</span></div>@endif

    <div class="cols cols-3 blog-grid">
        @forelse($grid as $p)
            @include('blog.partials.card', ['p' => $p, 'eager' => false])
        @empty
            @unless($featured)
                <div class="blog-empty"><p>No articles found.</p><a class="btn-light" href="{{ route('blog') }}">View all articles</a></div>
            @endunless
        @endforelse
    </div>

    @if($posts->hasPages())
        @php
            // clean page URLs: page 1 has no ?page=, other query params (e.g. q) are kept
            $pageUrl = function (int $n) {
                $query = collect(request()->query())->except('page');
                if ($n > 1) { $query['page'] = $n; }
                return request()->url() . ($query->isNotEmpty() ? '?' . http_build_query($query->all()) : '');
            };
        @endphp
        <nav class="pager" aria-label="Pagination">
            @if($posts->onFirstPage())<span class="dis"><x-icon name="arrow-left" /> Prev</span>@else<a href="{{ $pageUrl($posts->currentPage() - 1) }}" rel="prev"><x-icon name="arrow-left" /> Prev</a>@endif
            @for($n = 1; $n <= $posts->lastPage(); $n++)
                @if($n === $posts->currentPage())<span class="active" aria-current="page">{{ $n }}</span>@else<a href="{{ $pageUrl($n) }}">{{ $n }}</a>@endif
            @endfor
            @if($posts->hasMorePages())<a href="{{ $pageUrl($posts->currentPage() + 1) }}" rel="next">Next <x-icon name="arrow-right" /></a>@else<span class="dis">Next <x-icon name="arrow-right" /></span>@endif
        </nav>
    @endif
</section>

<section class="dark-cta reveal">
    <h2>{{ headline(cms('resources.cta_title')) }}</h2>
    <a class="btn-dark" href="{{ href(cms('resources.cta_url')) }}">{{ cms('resources.cta_button') }}</a>
</section>
<div class="page-end"></div>
@endsection
