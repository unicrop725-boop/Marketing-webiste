@extends('layouts.site')
@section('content')
@include('site.partials.pagehead', ['title' => $page->title, 'subtitle' => $page->subtitle])
<section class="wrap block" style="padding-top:70px"><div class="prose reveal">{!! $page->body !!}</div></section>
<div class="page-end"></div>
@endsection
