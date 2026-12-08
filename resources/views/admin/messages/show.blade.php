@extends('layouts.admin')
@section('title', 'Message')
@section('heading', 'Message from ' . $m->name)
@section('actions')<a class="btn ghost" href="{{ route('admin.messages.index') }}">← Back</a>@endsection
@section('content')
<div class="card form-card">
    <dl class="dl">
        <dt>Name</dt><dd>{{ $m->name }}</dd>
        <dt>Email</dt><dd><a href="mailto:{{ $m->email }}">{{ $m->email }}</a></dd>
        <dt>Phone</dt><dd>{{ $m->phone ?: '—' }}</dd>
        <dt>Subject</dt><dd>{{ $m->subject ?: '—' }}</dd>
        <dt>Consent</dt><dd>@if($m->consent_at)Agreed to data storage on {{ $m->consent_at->format('M d, Y H:i') }}@else—@endif · Other communication: <b>{{ $m->marketing_opt_in ? 'yes' : 'no' }}</b></dd>
        <dt>Received</dt><dd>{{ $m->created_at->format('M d, Y H:i') }} @if($m->ip)<small class="muted">· {{ $m->ip }}</small>@endif</dd>
    </dl>
    <div class="msg-body">{{ $m->message }}</div>
    <div class="savebar" style="margin-top:20px">
        <a class="btn" href="mailto:{{ $m->email }}?subject=Re: {{ rawurlencode($m->subject ?: 'Your enquiry') }}">Reply by email</a>
        <form method="POST" action="{{ route('admin.messages.destroy', $m) }}" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')<button class="btn danger-btn">Delete</button></form>
    </div>
</div>
@endsection
