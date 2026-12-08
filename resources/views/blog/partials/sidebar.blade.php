{{-- Article sidebar (desktop: sticky; mobile: drops below the article). Var: $toc --}}
<aside class="ar-side" aria-label="Article sidebar">
    <div class="ar-side-in">
        @if(count($toc) >= 2)
        <nav class="ar-toc" aria-label="Table of contents">
            <p class="ar-toc-h"><x-icon name="list-details" /> In this article</p>
            <ol data-toc>
                @foreach($toc as $item)<li class="l{{ $item['level'] }}"><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>@endforeach
            </ol>
        </nav>
        @endif
        <div class="ar-cta">
            <h2>{{ str_replace("\n", ' ', cms('resources.cta_title')) }}</h2>
            <a class="btn-blue" href="{{ href(cms('resources.cta_url')) }}">{{ cms('resources.cta_button') }} <x-icon name="arrow-right" /></a>
        </div>
    </div>
</aside>
