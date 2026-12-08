@extends('layouts.admin')
@section('title', $cfg['label'])
@section('heading', $cfg['label'])
@section('actions')
    <a class="btn" href="{{ route('admin.resource.create', $res) }}">+ Add {{ strtolower($cfg['singular']) }}</a>
@endsection
@section('content')
@if(!empty($cfg['hint']))<p class="hint">{{ $cfg['hint'] }}</p>@endif

<div class="card nopad">
    <table class="tbl">
        <thead><tr>@foreach($cfg['columns'] as $c)<th>{{ $c[1] }}</th>@endforeach<th></th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                @foreach($cfg['columns'] as $c)
                    @php $kind = $c[2] ?? 'text'; $val = $row->{$c[0]}; @endphp
                    <td>
                        @if($kind === 'image')
                            @if($val)<img class="mini" src="{{ img($val) }}" alt="">@endif
                        @elseif($kind === 'bool')
                            @if($val)<span class="badge on">Yes</span>@else<span class="badge">No</span>@endif
                        @elseif($val instanceof \Carbon\Carbon)
                            {{ $val->format('M d, Y') }}
                        @else
                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $val), 60) }}
                        @endif
                    </td>
                @endforeach
                <td class="act">
                    @if(!empty($cfg['public']) && isset($row->slug))
                        <a href="{{ url(str_replace('{slug}', $row->slug, $cfg['public'])) }}" target="_blank">View</a>
                    @endif
                    <a href="{{ route('admin.resource.edit', [$res, $row->id]) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.resource.destroy', [$res, $row->id]) }}" onsubmit="return confirm('Delete this {{ strtolower($cfg['singular']) }}? This cannot be undone.')">
                        @csrf @method('DELETE')<button class="danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ count($cfg['columns']) + 1 }}" class="empty">Nothing here yet. <a href="{{ route('admin.resource.create', $res) }}">Add the first one →</a></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $rows->links('admin.partials.pagination') }}</div>
@endsection
