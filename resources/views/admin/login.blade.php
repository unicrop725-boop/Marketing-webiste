<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Sign in — {{ cms('site.name') }} Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-body">
<form class="login" method="POST" action="{{ route('login.attempt') }}">
    @csrf
    <div class="brand" style="color:#111"><span class="dot"></span>{{ cms('site.name') }} <small>Admin</small></div>
    <h1>Sign in</h1>
    <p>Enter your credentials to manage the website.</p>
    @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
    <label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <label class="chk"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
    <button class="btn" type="submit">Sign in</button>
    <a class="back" href="{{ route('home') }}">← Back to website</a>
</form>
</body>
</html>
