@php $gradient = $gradient ?? false; @endphp
@if($gradient)
{{-- Big footer mark: 8 flat-ended spokes, dark at top fading to white --}}
<svg class="asterisk" viewBox="0 0 110 110" fill="none" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $id }}" x1="0" y1="2" x2="0" y2="108" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#222427"/><stop offset=".5" stop-color="#9a9b9e"/><stop offset="1" stop-color="#ffffff"/>
        </linearGradient>
    </defs>
    <g stroke="url(#{{ $id }})" stroke-width="10.4">
        <path d="M55 3v104"/><path d="M3 55h104"/>
        <path d="M18.2 18.2l73.6 73.6"/><path d="M91.8 18.2L18.2 91.8"/>
    </g>
</svg>
@else
{{-- Header mark: 8 thin spokes --}}
<svg class="asterisk" viewBox="0 0 28 28" fill="none" aria-hidden="true">
    <g stroke="currentColor" stroke-width="2.1" stroke-linecap="round" opacity=".82">
        <path d="M14 2.5v23"/><path d="M2.5 14h23"/>
        <path d="M5.9 5.9l16.2 16.2"/><path d="M22.1 5.9L5.9 22.1"/>
    </g>
</svg>
@endif
