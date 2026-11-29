<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $scene['name'] }} — Kantor Virtual 3D</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>window.__OFFICE__ = @json($scene);</script>
</head>
<body>
<main id="office" class="office">

    {{-- Panel kiri: judul + kontrol tampilan --}}
    <section class="hud hud-brand" data-panel="brand" aria-label="Info kantor">
        <div class="hud-head">
            <div class="eyebrow"><span class="bar"></span>Romeverse · AI Agent HQ</div>
            <button type="button" class="hud-toggle" data-toggle="brand" aria-controls="brand-body" aria-expanded="true" aria-label="Sembunyikan panel kontrol" title="Sembunyikan / tampilkan (H)">
                <svg class="i-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                <svg class="i-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </button>
        </div>
        <div id="brand-body" class="hud-body">
        <h1>Kantor virtual 3D untuk tim agent AI.</h1>
        <dl class="facts">
            <div><dt>Bangunan</dt><dd>{{ $scene['building']['width'] }} × {{ $scene['building']['depth'] }} m</dd></div>
            <div><dt>Waktu</dt><dd id="clock">--:-- WIB</dd></div>
        </dl>

        <div class="control">
            <span class="control-label">Pencahayaan</span>
            <div class="seg" role="group" aria-label="Mode pencahayaan">
                <button type="button" data-light="day" aria-pressed="false">Siang</button>
                <button type="button" data-light="night" aria-pressed="false">Malam</button>
                <button type="button" data-light="auto" aria-pressed="false">Auto WIB</button>
            </div>
        </div>
        <div class="control">
            <span class="control-label">Dinding</span>
            <div class="seg" role="group" aria-label="Tinggi dinding">
                <button type="button" data-walls="cut" aria-pressed="false">Potongan 1,15 m</button>
                <button type="button" data-walls="full" aria-pressed="false">Utuh + atap</button>
            </div>
        </div>
        </div>
    </section>

    {{-- Panel kanan: daftar agent + material --}}
    <section class="hud hud-team" data-panel="team" aria-label="Tim agent">
        <div class="hud-head">
            <h2>Tim <span class="count">{{ count($scene['agents']) }}</span></h2>
            <button type="button" class="hud-toggle" data-toggle="team" aria-controls="team-body" aria-expanded="true" aria-label="Sembunyikan panel tim" title="Sembunyikan / tampilkan (H)">
                <svg class="i-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
                <svg class="i-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </button>
        </div>
        <div id="team-body" class="hud-body">
        <ul id="agent-list" class="agent-list"></ul>

        <details class="palette rules">
            <summary>Aturan kantor dari {{ config('jobdesk.owner') }}</summary>
            <ol>
                @foreach ($scene['rules'] as $rule)
                    <li>{{ $rule }}</li>
                @endforeach
            </ol>
        </details>

        <details class="palette">
            <summary>Palet material</summary>
            <ul>
                @foreach ($scene['materials'] as $key => $m)
                    @if ($m['is_palette'])
                        <li><span class="sw" style="background: {{ $m['hex'] }}"></span>{{ $m['name'] }} <small>{{ $m['usage'] }}</small></li>
                    @endif
                @endforeach
            </ul>
        </details>
        </div>
    </section>

    {{-- Panel detail agent terpilih --}}
    <section id="agent-panel" class="hud hud-agent" aria-label="Detail agent" hidden>
        <header>
            <span id="agent-dot" class="dot lg"></span>
            <div>
                <h2 id="agent-name"></h2>
                <p id="agent-role"></p>
            </div>
            <button id="agent-close" type="button" class="icon" aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>
        <div class="tabs" role="tablist" aria-label="Detail agent">
            <button type="button" role="tab" id="tab-task" aria-controls="pane-task" aria-selected="true">Tugas</button>
            <button type="button" role="tab" id="tab-job" aria-controls="pane-job" aria-selected="false" tabindex="-1">Job desk</button>
        </div>

        <div id="pane-task" role="tabpanel" aria-labelledby="tab-task">
            <form id="agent-form">
                <label>Ruang <select name="room"></select></label>
                <label>Status <select name="status"></select></label>
                <label>Jenis tugas <select name="task_type"></select></label>
                <label>Tugas <input name="task" type="text" maxlength="255" placeholder="Sedang mengerjakan…"></label>
                <button type="submit" class="primary">Simpan &amp; pindahkan</button>
                <p id="agent-msg" class="msg" aria-live="polite"></p>
            </form>
        </div>

        <div id="pane-job" role="tabpanel" aria-labelledby="tab-job" class="job" hidden>
            <p id="job-summary" class="job-summary"></p>
            <h3>Tanggung jawab</h3>
            <ul id="job-resp" class="job-list"></ul>
            <h3>Boleh mengerjakan</h3>
            <ul id="job-types" class="chips"></ul>
            <h3>Larangan</h3>
            <ul id="job-forbidden" class="job-list no"></ul>
            <h3>Rutinitas</h3>
            <ul id="job-routine" class="job-list"></ul>
            <h3>Hasil kerja</h3>
            <ul id="job-outputs" class="job-list"></ul>
            <h3>Ukuran keberhasilan</h3>
            <ul id="job-kpi" class="job-list"></ul>
            <h3>Serah terima</h3>
            <ul id="job-handoff" class="job-list handoff"></ul>
        </div>
    </section>

    <p class="hint">Seret untuk memutar · scroll untuk zoom · klik agent untuk memindahkan · H sembunyikan panel</p>
</main>
</body>
</html>
