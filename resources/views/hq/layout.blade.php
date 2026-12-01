@php
    $active = $active ?? 'dashboard';
    $nCmd = \App\Models\Command::whereIn('status', ['draft', 'waiting', 'working', 'qa'])->count();
    $nTask = \App\Models\Task::whereIn('status', ['queued', 'running', 'quota_wait', 'qa'])->count();
    $nAgent = \App\Models\Agent::count();
    $nav = [
        ['dashboard', 'Dashboard', route('hq.dashboard'), ''],
        ['perintah', 'Perintah', route('hq.commands'), $nCmd ?: ''],
        ['papan', 'Papan tugas', route('hq.board'), $nTask ?: ''],
        ['laporan', 'Laporan', route('hq.reports'), ''],
        ['agent', 'Agent', route('hq.agents'), $nAgent],
        ['pengaturan', 'Pengaturan', route('hq.settings'), ''],
    ];
    $officeUrl = config('app.url');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Dashboard' }} · Romeverse HQ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/hq.css', 'resources/js/hq.js'])
</head>
<body>
<div class="shell">
    <aside class="sidebar" aria-label="Navigasi HQ">
        <a class="brand" href="{{ route('hq.dashboard') }}">
            <span class="brand-mark">R</span>
            <span><span class="brand-name">Romeverse HQ</span><br><span class="brand-sub">Pusat kendali</span></span>
        </a>
        <nav class="nav">
            @foreach ($nav as [$id, $label, $href, $count])
                <a href="{{ $href }}" @if ($active === $id) aria-current="page" @endif>
                    <span>{{ $label }}</span><span class="count">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-foot">
            <a class="ext-link" href="{{ $officeUrl }}" target="_blank" rel="noopener">Kantor 3D publik <span>↗</span></a>
            <div class="me">
                <span class="dot-avatar" style="background: var(--accent); color: var(--accent-ink)">R</span>
                <span style="min-width: 0">Rome<small>{{ auth()->user()?->email }}</small></span>
            </div>
            <form method="post" action="{{ route('hq.logout') }}">@csrf
                <button class="btn btn-ghost btn-s btn-block" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <div style="flex: 1 1 auto; min-width: 0">
        <header class="topbar">
            <a class="brand" href="{{ route('hq.dashboard') }}"><span class="brand-mark">R</span><span class="brand-name">Romeverse HQ</span></a>
            <a class="ext-link" href="{{ route('hq.settings') }}" style="min-height: 36px">Pengaturan</a>
        </header>

        <main class="main">
            <div class="wrap">
                @if (session('flash'))
                    <div class="flash" role="status">{{ session('flash') }}</div>
                @endif
                @if ($errors->any())
                    <div class="flash err" role="alert">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</div>

<nav class="bottomnav" aria-label="Navigasi HQ">
    @foreach (array_slice($nav, 0, 5) as [$id, $label, $href])
        <a href="{{ $href }}" @if ($active === $id) aria-current="page" @endif>{{ $id === 'papan' ? 'Papan' : $label }}</a>
    @endforeach
</nav>
</body>
</html>
