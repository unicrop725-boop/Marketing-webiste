@extends('layouts.admin')
@section('title', 'Messages')
@section('heading', 'Messages')
@section('actions')<a class="btn ghost" href="{{ route('admin.messages.export') }}">Export CSV</a>@endsection
@section('content')
<div class="card nopad">
    <table class="tbl">
        <thead><tr><th></th><th>From</th><th>Subject</th><th>Message</th><th>Received</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $m)
            <tr class="{{ $m->is_read ? '' : 'unread-row' }}">
                <td>@unless($m->is_read)<span class="dot-u"></span>@endunless</td>
                <td><b>{{ $m->name }}</b><br><small class="muted">{{ $m->email }}</small></td>
                <td>{{ $m->subject ?: '—' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($m->message, 70) }}</td>
                <td>{{ $m->created_at->format('M d, H:i') }}</td>
                <td class="act"><a href="{{ route('admin.messages.show', $m) }}">Open</a>
                    <form method="POST" action="{{ route('admin.messages.destroy', $m) }}" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')<button class="danger">Delete</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">No messages yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $rows->links('admin.partials.pagination') }}</div>
@endsection
