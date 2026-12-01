@extends('hq.layout', ['active' => 'dashboard', 'title' => 'Dashboard'])

@section('content')
    <div class="page-head">
        <div>
            <div class="eyebrow" data-clock>{{ $dateLabel }}</div>
            <h1 class="title">{{ $greeting }}, Rome</h1>
        </div>
        <div class="chips" style="align-items: center">
            <span class="muted" style="font-size: 13px; display: inline-flex; gap: 8px; align-items: center"><span class="dot live" data-live-dot style="background: var(--success)"></span><span data-live-text>Realtime terhubung</span></span>
            <a class="btn btn-s hide-m" href="{{ config('app.url') }}" target="_blank" rel="noopener">Buka kantor 3D ↗</a>
        </div>
    </div>

    <div class="agents-grid" data-live="agents">@include('hq.partials.agent-cards')</div>

    <div class="cols">
        <div class="col-main">
            <form class="card cmd-box dash-cmd" method="post" action="{{ route('hq.commands.store') }}">
                @csrf
                <label class="eyebrow" for="cmd-body">Perintah</label>
                <textarea id="cmd-body" name="body" required minlength="3" maxlength="5000" placeholder="Tulis perintah untuk tim… contoh: buatkan web kesehatan yang interaktif">{{ old('body') }}</textarea>
                <div class="cmd-actions">
                    <div class="chips">
                        @foreach (['Fitur baru' => 'Fitur baru: ', 'Perbaiki bug' => 'Perbaiki bug: ', 'Laporan' => 'Buat laporan: '] as $label => $prefix)
                            <button class="chip" type="button" data-prefix="{{ $prefix }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <button class="btn btn-primary" type="submit">Kirim ke Peter</button>
                </div>
            </form>

            <div class="dash-pending" data-live="pending">@include('hq.partials.pending')</div>

            <section class="card">
                <div class="row-between" style="margin-bottom: 4px"><h2 class="h2">Aktivitas terbaru</h2><a href="{{ route('hq.reports') }}" style="font-size: 13px">Semua riwayat</a></div>
                <div data-live="feed">@include('hq.partials.feed')</div>
            </section>
        </div>

        <div class="col-side">
            <div data-live="quota">@include('hq.partials.quota')</div>
            <div data-live="tokens">@include('hq.partials.tokens')</div>
            <div data-live="commands">@include('hq.partials.active-commands')</div>
            <a class="cta-office" href="{{ config('app.url') }}" target="_blank" rel="noopener">
                <strong>Kantor 3D publik ↗</strong>
                <span>Lihat tim bekerja di romeverse.space — hanya tampilan, kendali tetap di HQ.</span>
            </a>
        </div>
    </div>

    <script>window.HQ_LIVE = @json(route('hq.live'));</script>
@endsection
