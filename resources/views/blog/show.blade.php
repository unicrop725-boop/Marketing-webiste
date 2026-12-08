@extends('layouts.site')
@section('content')
@php
    $im = $post->image ? $post->cardImage() : null;
    $writer = $post->writer;
    $category = $post->blogCategory;
    $crumb = (string) cms('resources.crumb', 'Insights');
    $shareUrl = urlencode($post->url);
    $shareTitle = urlencode($post->title);
@endphp

<div class="ar-progress" aria-hidden="true"><i></i></div>

@if($preview)
    <div class="preview-bar" role="status">
        <b>Preview</b> — only visible to signed-in admins and never indexed.
        Status: <b>{{ $post->status }}</b>@if($post->published_at && $post->published_at->isFuture()) · scheduled for {{ $post->published_at->format('M d, Y H:i') }}@endif
        @if($writer && ! $writer->verified) · <b>author is not verified, so the public gets a 404</b>@endif
        · <a href="{{ route('admin.blog.edit', $post) }}">Back to editor</a>
    </div>
@endif

<header class="wrap ar-head">
    <nav class="crumbs ar-crumbs" aria-label="Breadcrumb">
        <ol>
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('blog') }}">{{ $crumb }}</a></li>
            <li aria-current="page">{{ \Illuminate\Support\Str::limit($post->title, 60) }}</li>
        </ol>
    </nav>

    <div class="ar-head-in">
        @if($category)<a class="bx-chip ar-cat" href="{{ $category->url }}">{{ $category->name }}</a>@endif
        <h1>{{ $post->title }}</h1>
        @if($post->excerpt)<p class="ar-lede">{{ $post->excerpt }}</p>@endif

        <div class="ar-meta">
            @if($writer)
                <div class="ar-author">
                    <span class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr($writer->name, 0, 1)) }}</span>
                    <span class="who">
                        <small>Written by</small>
                        <b>@if($writer->verified)<a href="{{ $writer->url }}">{{ $writer->name }}</a>@else{{ $writer->name }}@endif</b>
                    </span>
                </div>
            @endif
            @if($post->published_at)
                <div class="ar-fact"><x-icon name="calendar" /><span><small>Published</small><time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->format('M d, Y') }}</time></span></div>
            @endif
            @if($post->was_updated)
                <div class="ar-fact"><x-icon name="refresh" /><span><small>Updated</small><time datetime="{{ $post->updated_at->toIso8601String() }}">{{ $post->updated_at->format('M d, Y') }}</time></span></div>
            @endif
            <div class="ar-fact"><x-icon name="clock" /><span><small>Reading time</small>{{ $post->reading_minutes }} min</span></div>
        </div>
    </div>
</header>

{{-- Featured image: the LCP element → real <img>, explicit size, high priority, never lazy --}}
@if($im)
    <figure class="wrap ar-cover">
        <img src="{{ $im['src'] }}" alt="{{ $im['alt'] }}" width="{{ $im['w'] }}" height="{{ $im['h'] }}" fetchpriority="high" decoding="async">
    </figure>
@endif

<div class="wrap ar-layout">
    <div class="ar-main">
        @if(!empty($post->takeaways))
            <section class="ar-take" aria-labelledby="kt-title">
                <h2 id="kt-title"><x-icon name="bulb" /> Key takeaways</h2>
                <ul>@foreach($post->takeaways as $t)<li><x-icon name="check" /><span>{{ $t }}</span></li>@endforeach</ul>
            </section>
        @endif

        @if(count($toc) >= 2)
            <details class="ar-toc-m">
                <summary><x-icon name="list-details" /> In this article <x-icon name="chevron-down" class="chev" /></summary>
                <ol data-toc>
                    @foreach($toc as $item)<li class="l{{ $item['level'] }}"><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>@endforeach
                </ol>
            </details>
        @endif

        <article class="prose ar-body">{!! $body !!}</article>

        @if(count($faqs))
            <section class="ar-faq faq" id="faq" aria-labelledby="faq-title">
                <h2 id="faq-title">Frequently asked questions</h2>
                @foreach($faqs as $f)
                    <details>
                        <summary>{{ $f['question'] }}<x-icon name="chevron-down" class="chev" /></summary>
                        <div class="faq-a">{!! nl2br(e($f['answer'])) !!}</div>
                    </details>
                @endforeach
            </section>
        @endif

        @if(!empty($post->tags))
            <ul class="tags ar-tags" aria-label="Tags">
                @foreach($post->tags as $t)<li><a href="{{ route('blog.tag', $t) }}"><x-icon name="tag" />{{ \App\Models\Post::tagLabel($t) }}</a></li>@endforeach
            </ul>
        @endif

        <div class="share ar-share">
            <span>Share this article</span>
            <a href="https://twitter.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" aria-label="Share on X"><x-icon name="brand-x" /></a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><x-icon name="brand-linkedin" /></a>
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><x-icon name="brand-facebook" /></a>
            <a href="mailto:?subject={{ $shareTitle }}&body={{ $shareUrl }}" aria-label="Share by email"><x-icon name="mail" /></a>
            <button type="button" data-copy="{{ $post->url }}" aria-label="Copy link"><x-icon name="link" /></button>
        </div>

        @if($writer)
            <aside class="author-box ar-author-box" aria-label="About the author">
                <div class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr($writer->name, 0, 1)) }}</div>
                <div>
                    <small>About the author</small>
                    <p class="name">{{ $writer->name }}</p>
                    @if($writer->credentials)<p class="cred">{{ $writer->credentials }}</p>@endif
                    @if($writer->bio)<p>{{ \Illuminate\Support\Str::limit($writer->bio, 260) }}</p>@endif
                    @if($writer->verified)<a href="{{ $writer->url }}">More from {{ $writer->name }} <x-icon name="arrow-right" /></a>@endif
                </div>
            </aside>
        @endif

        @if($newer || $older)
            <nav class="post-nav ar-nav" aria-label="More articles">
                @if($older)<a href="{{ route('blog.post', $older->slug) }}" rel="prev"><small><x-icon name="arrow-left" /> Previous article</small><b>{{ $older->title }}</b></a>@else<span></span>@endif
                @if($newer)<a class="r" href="{{ route('blog.post', $newer->slug) }}" rel="next"><small>Next article <x-icon name="arrow-right" /></small><b>{{ $newer->title }}</b></a>@else<span></span>@endif
            </nav>
        @endif
    </div>

    @include('blog.partials.sidebar', ['toc' => $toc])
</div>

@if($related->count())
<section class="wrap block">
    <div class="blog-more-head"><h2 class="block-title">{{ $category ? 'More in ' . $category->name : 'Keep reading' }}</h2><a class="btn-light" href="{{ route('blog') }}">All articles</a></div>
    <div class="cols cols-3 blog-grid">
        @foreach($related as $p)
            @include('blog.partials.card', ['p' => $p, 'eager' => false])
        @endforeach
    </div>
</section>
@endif

@if($services->count())
<section class="wrap block sv-more">
    <div class="blog-more-head"><h2 class="block-title">How we can help</h2><a class="btn-light" href="{{ route('services') }}">All services</a></div>
    <div class="sv-grid">
        @foreach($services as $s)
            <a class="sv-card" href="{{ route('service', $s->slug) }}">
                <span class="n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <h3>{{ $s->title }}</h3>
                <p>{{ \Illuminate\Support\Str::limit($s->summary, 110) }}</p>
                <span class="go"><x-icon name="arrow-up-right" /></span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="dark-cta reveal">
    <h2>{{ headline(cms('resources.cta_title')) }}</h2>
    <a class="btn-dark" href="{{ href(cms('resources.cta_url')) }}">{{ cms('resources.cta_button') }}</a>
</section>
<div class="page-end"></div>
@endsection
