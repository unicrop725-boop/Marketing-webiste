@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => cms('works.title'), 'subtitle' => cms('works.subtitle'), 'eyebrow' => 'Works'])

<section class="wrap block">
    <h2 class="block-title reveal">How we work</h2>
    <p class="lead reveal" style="margin-bottom:40px">Four steps from first call to measurable growth.</p>
    @php $stepIcons = ['compass', 'pencil', 'rocket', 'chart-line', 'sparkles', 'users']; @endphp
    <div class="cols cols-4">
        @foreach(lines(cms('works.steps'), 2) as $i => [$t, $d])
            <div class="card reveal"><span class="card-ic" aria-hidden="true"><x-icon :name="$stepIcons[$i % count($stepIcons)]" stroke="1.7" /></span><span class="num">0{{ $i + 1 }}</span><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
        @endforeach
    </div>
</section>

<section class="wrap block">
    <div class="stat-row reveal">
        @foreach(lines(cms('works.stats'), 2) as [$v, $l])
            <div><strong>{{ $v }}</strong><span>{{ $l }}</span></div>
        @endforeach
    </div>
</section>

@php $projects = \App\Models\Project::where('is_active', true)->orderBy('sort')->limit(4)->get(); @endphp
@if($projects->count())
<section class="wrap block">
    <h2 class="block-title reveal">Recent work</h2>
    <div class="pgrid">
        @foreach($projects as $p)
            <a class="pcard reveal" href="{{ route('project', $p->slug) }}">
                <img src="{{ img($p->image) }}" alt="{{ $p->title }}" loading="lazy">
                <span class="go" aria-hidden="true"><x-icon name="arrow-up-right" /></span>
                <div class="meta"><h3>{{ $p->title }}</h3><div class="ptags">@foreach($p->tag_list as $t)<span>{{ $t }}</span>@endforeach</div></div>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="dark-cta reveal">
    <h2>Ready to grow?</h2>
    <a class="btn-dark" href="{{ route('contact') }}">Start Your Project</a>
</section>
<div class="page-end"></div>
@endsection
