@extends('layouts.admin')
@section('title', 'Profile')
@section('heading', 'Profile & password')
@section('content')
<form method="POST" action="{{ route('admin.profile.update') }}">
    @csrf
    <div class="card form-card" style="max-width:640px">
        <div class="field"><label>Name</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="field"><label>Email (login)</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
        <h2 style="margin-top:28px">Change password</h2>
        <div class="field"><label>Current password</label><input type="password" name="current_password" autocomplete="current-password"></div>
        <div class="field"><label>New password (min 8 characters)</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label>Confirm new password</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <div class="savebar"><button class="btn" type="submit">Update account</button></div>
</form>
@endsection
