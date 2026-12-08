@extends('layouts.admin')
@section('title', $cfg['label'])
@section('heading', $cfg['label'])
@section('actions')
    @php $map = ['home' => '/', 'works' => '/works', 'services_page' => '/services', 'projects_page' => '/projects', 'studio' => '/studio', 'pricing' => '/pricing', 'resources_page' => '/blog', 'help' => '/help', 'contact_page' => '/contact']; @endphp
    <a class="btn ghost" target="_blank" href="{{ url($map[$group] ?? '/') }}">View page ↗</a>
@endsection
@section('content')
<form method="POST" action="{{ route('admin.content.update', $group) }}" enctype="multipart/form-data">
    @csrf
    @foreach($cfg['sections'] as $section => $fields)
        <div class="card form-card">
            <h2>{{ $section }}</h2>
            @foreach($fields as $key => $def)
                @php
                    $enc = str_replace('.', '__', $key);
                    $value = array_key_exists($key, $stored) && $stored[$key] !== null ? $stored[$key] : $def[2];
                @endphp
                @include('admin.partials.field', [
                    'name' => "f[$enc]", 'id' => 'f_' . $enc, 'type' => $def[0], 'label' => $def[1],
                    'value' => $value, 'help' => $def[3] ?? null, 'opts' => [], 'removeName' => "remove[$enc]", 'fileName' => "f[$enc]",
                ])
            @endforeach
        </div>
    @endforeach
    <div class="savebar"><button class="btn" type="submit">Save changes</button></div>
</form>
@endsection
