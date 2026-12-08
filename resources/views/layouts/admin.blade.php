<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ cms('site.name') }} Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
@php
    $unread = \App\Models\Message::where('is_read', false)->count();
    $groups = config('cms.groups');
    $resources = config('cms.resources');
    $curRes = request()->route('res');
    $curGroup = request()->route('group');
@endphp
<div class="shell">
    <div class="scrim" id="scrim" aria-hidden="true"></div>
    <aside class="side" id="side">
        <button type="button" class="side-x" id="sideClose" aria-label="Close menu">&times;</button>
        <a class="brand" href="{{ route('admin.dashboard') }}"><span class="dot"></span>{{ cms('site.name') }} <small>Admin</small></a>

        <nav>
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">Dashboard</a>

            <div class="grp">Page content</div>
            @foreach($groups as $key => $g)
                <a href="{{ route('admin.content.edit', $key) }}" class="{{ $curGroup === $key ? 'on' : '' }}">{{ $g['label'] }}</a>
            @endforeach

            <div class="grp">Content blocks</div>
            @foreach($resources as $key => $r)
                <a href="{{ route('admin.resource.index', $key) }}" class="{{ $curRes === $key ? 'on' : '' }}">{{ $r['label'] }}</a>
            @endforeach

            <div class="grp">Inbox</div>
            <a href="{{ route('admin.messages.index') }}" class="{{ request()->routeIs('admin.messages.*') ? 'on' : '' }}">Messages @if($unread)<b class="pill">{{ $unread }}</b>@endif</a>

            <div class="grp">Account</div>
            <a href="{{ route('admin.profile') }}" class="{{ request()->routeIs('admin.profile') ? 'on' : '' }}">Profile & password</a>
            <a href="{{ route('home') }}" target="_blank">View website ↗</a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">Log out</button></form>
        </nav>
    </aside>

    <div class="main">
        <header class="top">
            <button type="button" class="menu-btn" id="menuBtn" aria-label="Open menu" aria-controls="side" aria-expanded="false">☰</button>
            <h1>@yield('heading')</h1>
            <div class="top-r">@yield('actions')</div>
        </header>

        <div class="content">
            @if(session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
            @if(session('warn'))<div class="alert warn"><b>Heads-up (saved anyway):</b><ul>@foreach((array) session('warn') as $w)<li>{{ $w }}</li>@endforeach</ul></div>@endif
            @if($errors->any())<div class="alert err"><b>Please fix the following:</b><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </div>
</div>
<script>
/* mobile sidebar: open with ☰, close with ×, backdrop, Escape, a link tap, or by widening the window */
(function () {
    var side = document.getElementById('side'), btn = document.getElementById('menuBtn'), scrim = document.getElementById('scrim');
    if (!side || !btn) return;
    function set(open) {
        side.classList.toggle('open', open);
        document.body.classList.toggle('nav-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', function () { set(!side.classList.contains('open')); });
    document.getElementById('sideClose').addEventListener('click', function () { set(false); btn.focus(); });
    scrim.addEventListener('click', function () { set(false); });
    side.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    window.addEventListener('resize', function () { if (window.innerWidth > 900) set(false); });
})();
</script>
<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"></script>
@stack('scripts')
</body>
</html>
