@extends('layouts.admin')
@section('title', 'Blog articles')
@section('heading', 'Blog articles')
@section('actions')
    <a class="btn" href="{{ route('admin.blog.create') }}">+ Add article</a>
@endsection
@section('content')
<form method="GET" class="card filters">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search title, slug or keyword…" aria-label="Search">
    <select name="status" aria-label="Status">
        @foreach(['' => 'All statuses', 'published' => 'Live', 'scheduled' => 'Scheduled', 'draft' => 'Draft'] as $v => $l)
            <option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>
        @endforeach
    </select>
    <select name="category" aria-label="Category">
        <option value="">All categories</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) ($filters['category'] ?? '') === (string) $c->id)>{{ $c->name }}</option>@endforeach
        <option value="none" @selected(($filters['category'] ?? '') === 'none')>No category</option>
    </select>
    <select name="sort" aria-label="Sort">
        @foreach(['' => 'Newest first', 'oldest' => 'Oldest first', 'updated' => 'Recently edited', 'title' => 'Title A–Z'] as $v => $l)
            <option value="{{ $v }}" @selected(($filters['sort'] ?? '') === $v)>{{ $l }}</option>
        @endforeach
    </select>
    <button class="btn" type="submit">Filter</button>
    @if(array_filter($filters))<a class="btn ghost" href="{{ route('admin.blog.index') }}">Reset</a>@endif
</form>

<div class="card nopad">
    <table class="tbl">
        <thead><tr><th></th><th>Title</th><th>Category</th><th>Author</th><th>Date</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            @php
                $verified = optional($row->writer)->verified;
                if ($row->status !== 'published') { $state = ['Draft', '']; }
                elseif (! $verified) { $state = ['Hidden: author not verified', 'warn']; }
                elseif (! $row->published_at || $row->published_at->isFuture()) { $state = ['Scheduled', 'sched']; }
                else { $state = ['Live', 'on']; }
            @endphp
            <tr>
                <td>@if($row->image)<img class="mini" src="{{ img($row->image) }}" alt="">@endif</td>
                <td><a href="{{ route('admin.blog.edit', $row) }}"><b>{{ \Illuminate\Support\Str::limit($row->title, 70) }}</b></a>
                    <div class="muted small">/blog/{{ $row->slug }}</div></td>
                <td>{{ optional($row->blogCategory)->name ?: '—' }}</td>
                <td>{{ optional($row->writer)->name ?: '—' }}</td>
                <td>{{ optional($row->published_at)->format('M d, Y H:i') ?: '—' }}</td>
                <td><span class="badge {{ $state[1] }}">{{ $state[0] }}</span>@if($row->noindex) <span class="badge">noindex</span>@endif</td>
                <td class="act">
                    @if($state[1] === 'on')<a href="{{ $row->url }}" target="_blank">View</a>@endif
                    <a href="{{ route('admin.blog.preview', $row) }}" target="_blank">Preview</a>
                    <a href="{{ route('admin.blog.edit', $row) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.blog.destroy', $row) }}" onsubmit="return confirm('Delete this article? This cannot be undone.')">
                        @csrf @method('DELETE')<button class="danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">No articles match. <a href="{{ route('admin.blog.create') }}">Add one →</a></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $rows->links('admin.partials.pagination') }}</div>
@endsection
