@extends('hq.layout', ['active' => 'laporan', 'title' => 'Laporan'])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="title">Laporan</h1>
            <p class="sub">Ringkasan dari Peter dan riwayat lengkap aktivitas tim.</p>
        </div>
        <div class="seg" role="group" aria-label="Jenis laporan">
            <a href="{{ route('hq.reports') }}" @if ($tab === 'harian') aria-current="true" @endif>Harian</a>
            <a href="{{ route('hq.reports', ['tab' => 'proyek']) }}" @if ($tab === 'proyek') aria-current="true" @endif>Per proyek</a>
        </div>
    </div>

    <section class="card summary">
        @include('hq.partials.avatar', ['slug' => 'peter', 'size' => 48])
        <div class="stack" style="min-width: 0; flex: 1">
            <span class="eyebrow">{{ $summary['label'] }}</span>
            <h2 class="h2">{{ $summary['title'] }}</h2>
            <p class="muted" style="margin: 0">{{ $summary['text'] }}</p>
            @if ($summary['stats'])
                <div class="stats">@foreach ($summary['stats'] as [$v, $l])<div><div class="v">{{ $v }}</div><div class="l">{{ $l }}</div></div>@endforeach</div>
            @endif
        </div>
    </section>

    @if ($tab === 'proyek')
        <div class="table-wrap">
            @if ($projects->isEmpty())
                <p class="empty">Belum ada proyek yang selesai.</p>
            @else
                <table class="t">
                    <thead><tr><th>Proyek</th><th>Ringkasan</th><th>Selesai</th></tr></thead>
                    <tbody>
                    @foreach ($projects as $r)
                        <tr>
                            <td>@if ($r->command)<a class="title-link" href="{{ route('hq.commands.show', $r->command) }}">{{ $r->title }}</a>@else<b>{{ $r->title }}</b>@endif</td>
                            <td class="muted">{{ \Illuminate\Support\Str::limit($r->body, 140) }}</td>
                            <td class="muted" style="white-space: nowrap">{{ \App\Support\Hq::when($r->created_at) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @else
        <form class="filters" method="get" action="{{ route('hq.reports') }}">
            <div class="tabs">
                @foreach ($agentFilter as $f)
                    <a class="tab" href="{{ route('hq.reports', ['agent' => $f['key'], 'tanggal' => $date->toDateString()]) }}" @if ($f['on']) aria-current="true" @endif><span class="dot" style="background: {{ $f['color'] }}"></span>{{ $f['label'] }}</a>
                @endforeach
            </div>
            <input type="hidden" name="agent" value="{{ $who }}">
            <label class="field" style="flex-direction: row; align-items: center; gap: 8px">Tanggal
                <input type="date" name="tanggal" value="{{ $date->toDateString() }}" onchange="this.form.submit()" style="width: auto; min-height: 36px; padding: 4px 10px">
            </label>
        </form>

        <div class="table-wrap">
            @if ($rows->isEmpty())
                <p class="empty">Tidak ada aktivitas pada tanggal ini.</p>
            @else
                <table class="t">
                    <thead><tr><th>Waktu</th><th>Siapa</th><th>Aktivitas</th><th>Ruang</th><th>Sumber</th></tr></thead>
                    <tbody>
                    @foreach ($rows as $r)
                        @php($p = \App\Services\HqData::person($r->actor))
                        <tr>
                            <td class="mono muted" style="white-space: nowrap">{{ $r->created_at->timezone(config('office.timezone'))->format('H:i') }}</td>
                            <td style="white-space: nowrap"><span style="display: inline-flex; gap: 8px; align-items: center">@include('hq.partials.person', ['slug' => $r->actor]){{ $p['name'] }}</span></td>
                            <td>{{ $r->message }} @if ($r->task_id)<a href="{{ route('hq.tasks.show', $r->task_id) }}" style="font-size: 13px">#{{ $r->task_id }}</a>@endif</td>
                            <td class="muted">{{ $r->room ?? '—' }}</td>
                            <td><span class="chip-src">{{ $r->source ?? 'web' }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
