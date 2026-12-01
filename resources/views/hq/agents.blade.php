@extends('hq.layout', ['active' => 'agent', 'title' => $agent->name])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="title">Agent</h1>
            <p class="sub">Profil, kinerja, dan job desk tiap anggota tim.</p>
        </div>
    </div>

    <nav class="tabs" aria-label="Pilih agent">
        @foreach ($all as $x)
            <a class="agent-tab" href="{{ route('hq.agents', $x->slug) }}" @if ($x->is($agent)) aria-current="true" @endif>
                @include('hq.partials.avatar', ['slug' => $x->slug, 'size' => 36]){{ $x->name }}
            </a>
        @endforeach
    </nav>

    <section class="card agent-hero">
        <span class="stripe" style="background: {{ $agent->color }}"></span>
        <div style="display: flex; gap: 16px; align-items: center; flex: 1 1 300px; min-width: 0">
            @include('hq.partials.avatar', ['slug' => $agent->slug, 'size' => 88])
            <div class="stack" style="gap: 6px; min-width: 0">
                <h2 class="title" style="font-size: 24px">{{ $agent->name }}</h2>
                <span class="muted">{{ $title }}</span>
                <span style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center">@include('hq.partials.badge', ['b' => $badge])<span class="muted" style="font-size: 13px">{{ $agent->room?->name }}</span></span>
                <span style="font-size: 13px">{{ $agent->task ?: 'Tidak ada tugas aktif' }}</span>
            </div>
        </div>
        <div class="stat-grid">
            @foreach ($stats as [$v, $l])<div><div class="big">{{ $v }}</div><span class="muted" style="font-size: 12px">{{ $l }}</span></div>@endforeach
        </div>
    </section>

    @if ($summary)<p class="muted" style="margin: 0">{{ $summary }}</p>@endif

    <div class="desk-grid">
        @foreach ($desk as [$h, $color, $items])
            <section class="card">
                <h3 style="color: {{ $color }}">{{ $h }}</h3>
                <ul>@forelse ($items as $it)<li>{{ $it }}</li>@empty<li class="muted">—</li>@endforelse</ul>
            </section>
        @endforeach
    </div>
    <p class="muted" style="margin: 0; font-size: 13px">Job desk diatur di <code class="mono">config/jobdesk.php</code>. Peter hanya boleh membagi tugas sesuai “Boleh dikerjakan”.</p>
@endsection
