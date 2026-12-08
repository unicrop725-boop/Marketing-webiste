@extends('layouts.admin')
@php $isNew = ! $row->exists; @endphp
@section('title', ($isNew ? 'Add ' : 'Edit ') . $cfg['singular'])
@section('heading', ($isNew ? 'Add ' : 'Edit ') . strtolower($cfg['singular']))
@section('actions')<a class="btn ghost" href="{{ route('admin.resource.index', $res) }}">← Back to list</a>@endsection
@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $isNew ? route('admin.resource.store', $res) : route('admin.resource.update', [$res, $row->id]) }}">
    @csrf
    @if(!$isNew) @method('PUT') @endif
    <div class="card form-card">
        @foreach($cfg['fields'] as $name => $def)
            @php
                $opts = $def[2] ?? [];
                $raw = old($name, $row->exists ? $row->{$name} : ($opts['default'] ?? ''));
            @endphp
            @include('admin.partials.field', [
                'name' => $name, 'id' => 'r_' . $name, 'type' => $def[0], 'label' => $def[1],
                'value' => $raw, 'help' => $opts['help'] ?? null, 'opts' => $opts,
                'removeName' => "remove[$name]", 'fileName' => $name, 'parents' => $parents ?? [],
            ])
        @endforeach
    </div>
    <div class="savebar">
        <button class="btn" type="submit">{{ $isNew ? 'Create' : 'Save changes' }}</button>
        <a class="btn ghost" href="{{ route('admin.resource.index', $res) }}">Cancel</a>
    </div>
</form>
@endsection
