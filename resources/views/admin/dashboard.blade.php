@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')
<div class="stats">
    <a class="stat hot" href="{{ route('admin.messages.index') }}"><b>{{ $unread }}</b><span>Unread messages</span></a>
    @foreach($counts as $key => $c)
        <a class="stat" href="{{ route('admin.resource.index', $key) }}"><b>{{ $c['count'] }}</b><span>{{ $c['label'] }}</span></a>
    @endforeach
</div>

<div class="grid2">
    <div class="card">
        <h2>Quick edit</h2>
        <div class="quick">
            @foreach(config('cms.groups') as $key => $g)
                <a href="{{ route('admin.content.edit', $key) }}">{{ $g['label'] }}</a>
            @endforeach
        </div>
    </div>
    <div class="card">
        <h2>Latest messages <a class="more" href="{{ route('admin.messages.index') }}">View all</a></h2>
        @forelse($messages as $m)
            <a class="msg {{ $m->is_read ? '' : 'unread' }}" href="{{ route('admin.messages.show', $m) }}">
                <b>{{ $m->name }}</b><span>{{ \Illuminate\Support\Str::limit($m->message, 70) }}</span><time>{{ $m->created_at->diffForHumans() }}</time>
            </a>
        @empty
            <p class="muted">No messages yet.</p>
        @endforelse
    </div>
</div>
@endsection
