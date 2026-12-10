{{-- One post card. Vars: $p (Post), $eager (bool: above the fold → no lazy-load) --}}
@php $im = $p->cardImage(); @endphp
<a class="post-card reveal" href="{{ $p->url }}">
    <div class="im">
        <img src="{{ $im['src'] }}" alt="{{ $im['alt'] }}" width="{{ $im['w'] }}" height="{{ $im['h'] }}" @if(empty($eager)) loading="lazy" @endif decoding="async">
        @if($p->blogCategory)<span class="bx-chip">{{ $p->blogCategory->name }}</span>@endif
    </div>
    <h3>{{ $p->title }}</h3>
    @if($p->excerpt)<p>{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</p>@endif
    <div class="card-meta">
        @if($p->writer)<span class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr($p->writer->name, 0, 1)) }}</span><span class="nm">{{ $p->writer->name }}</span>@endif
        <time datetime="{{ $p->published_at->toIso8601String() }}">{{ $p->published_at->format('M d, Y') }}</time>
        <span class="rt"><x-icon name="clock" /> {{ $p->reading_minutes }} min</span>
    </div>
</a>
