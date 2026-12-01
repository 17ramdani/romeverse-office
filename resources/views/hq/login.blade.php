<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · Romeverse HQ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/hq.css'])
</head>
<body>
<main class="login">
    <div class="login-box">
        <div class="login-head">
            <span class="brand-mark">R</span>
            <div>
                <h1>Romeverse HQ</h1>
                <p class="sub">Pusat kendali tim AI agent</p>
            </div>
            <div class="login-dots" aria-hidden="true">
                @foreach (['#7b5bd6', '#3c6fd1', '#2f9e6b', '#d9902f', '#d2557a'] as $c)<span style="background: {{ $c }}"></span>@endforeach
            </div>
        </div>

        <form class="card stack" method="post" action="{{ route('hq.login.attempt') }}" style="padding: 24px; gap: 16px">
            @csrf
            @if (session('login_error'))
                <div class="flash err" role="alert">Email atau kata sandi salah.</div>
            @endif
            @error('email')<div class="flash err" role="alert">{{ $message }}</div>@enderror
            <label class="field">Email
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>
            <label class="field">Kata sandi
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-primary btn-block" type="submit">Masuk</button>
        </form>

        <p class="muted" style="text-align: center; font-size: 13px; margin: 0">
            Hanya untuk Rome. <a href="{{ config('app.url') }}">Lihat kantor 3D publik ↗</a>
        </p>
    </div>
</main>
</body>
</html>
