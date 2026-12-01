@extends('hq.layout', ['active' => 'pengaturan', 'title' => 'Pengaturan'])

@section('content')
    <div class="page-head">
        <div>
            <h1 class="title">Pengaturan</h1>
            <p class="sub">Telegram, token API untuk runner agent, dan akun HQ.</p>
        </div>
    </div>

    {{-- Telegram --}}
    <section class="card stack" id="telegram">
        <div class="row-between"><h2 class="h2">Telegram</h2>
            @include('hq.partials.badge', ['b' => $chatId ? array_merge(\App\Support\Hq::badge(\App\Support\Hq::COMMAND, 'done'), ['label' => 'Terhubung']) : array_merge(\App\Support\Hq::badge(\App\Support\Hq::AGENT, 'offline'), ['label' => 'Belum terhubung'])])
        </div>

        @if (! $hasToken)
            <div class="flash err">Isi <code class="mono">TELEGRAM_BOT_TOKEN</code> dan <code class="mono">TELEGRAM_WEBHOOK_SECRET</code> di .env server, lalu jalankan <code class="mono">php artisan config:clear && php artisan hq:telegram-webhook</code>.</div>
        @endif

        <div class="kv">
            <div><span class="muted" style="font-size: 12px">Bot</span><br><b>{{ ! empty($bot['username']) ? '@'.$bot['username'] : '—' }}</b></div>
            <div><span class="muted" style="font-size: 12px">Chat</span><br><b>{{ $chatName ?? '—' }}</b></div>
            <div><span class="muted" style="font-size: 12px">Terhubung sejak</span><br><b>{{ $linkedAt ? $linkedAt->locale('id')->translatedFormat('j M Y · H:i') : '—' }}</b></div>
        </div>

        @if ($hasToken)
            @if ($pair)
                <div class="card" style="background: var(--bg-200)">
                    <span class="muted" style="font-size: 13px">Kirim pesan ini ke bot dari Telegram-mu (berlaku 15 menit):</span>
                    <div class="pair-code">/start {{ $pair['code'] }}</div>
                </div>
            @endif
            <div class="chips">
                <form method="post" action="{{ route('hq.settings.pair') }}">@csrf<button class="btn {{ $chatId ? '' : 'btn-primary' }}" type="submit">{{ $chatId ? 'Pasangkan ulang' : 'Pasangkan Telegram' }}</button></form>
                @if ($chatId)
                    <form method="post" action="{{ route('hq.settings.unlink') }}" onsubmit="return confirm('Putuskan Telegram?')">@csrf<button class="btn btn-danger" type="submit">Putuskan</button></form>
                @endif
            </div>
        @endif

        <div>
            <h3 class="h2" style="font-size: 15px; margin: 8px 0 0">Notifikasi</h3>
            @foreach ($kinds as $k)
                <div class="set-row">
                    <span><b style="font-size: 14px">{{ $k['label'] }}</b><br><span class="muted" style="font-size: 13px">{{ $k['hint'] }}</span></span>
                    <form method="post" action="{{ route('hq.settings.notify', $k['key']) }}">@csrf
                        <button class="switch" type="submit" role="switch" aria-checked="{{ $k['on'] ? 'true' : 'false' }}" aria-label="{{ $k['label'] }}"><span></span></button>
                    </form>
                </div>
            @endforeach
        </div>

        <div>
            <h3 class="h2" style="font-size: 15px; margin: 8px 0 10px">Perintah di Telegram</h3>
            <div class="cmd-grid">
                @foreach (['/status' => 'Status tim & kuota', '/setuju 42' => 'Setujui rencana #42', '/tolak 42 alasan' => 'Tolak rencana #42', '/stop 17' => 'Hentikan tugas #17', 'teks biasa' => 'Jadi perintah baru untuk Peter', '/help' => 'Daftar perintah'] as $c => $d)
                    <div><code class="mono" style="color: var(--accent)">{{ $c }}</code><br><span class="muted" style="font-size: 13px">{{ $d }}</span></div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Token API --}}
    <section class="card stack" id="token">
        <div><h2 class="h2">Token API</h2><p class="sub">Dipakai runner agent (Claude Code di VPS) dan Hermes. Simpan di .env, jangan dibagikan.</p></div>

        @if ($newToken)
            <div class="card" style="border-color: var(--success); background: var(--bg-200)">
                <b>Token baru — salin sekarang, tidak akan ditampilkan lagi:</b>
                <div class="mono" style="word-break: break-all; margin-top: 8px; color: var(--accent)">{{ $newToken }}</div>
            </div>
        @endif

        <div>
            <div class="token-row" style="border-top: 0">
                <b style="flex: 1">OFFICE_API_TOKEN (.env)</b>
                <span class="muted mono" style="font-size: 12px">{{ $mainToken ? 'aktif' : 'tidak diisi' }}</span>
            </div>
            @foreach ($tokens as $t)
                <div class="token-row">
                    <b style="flex: 1">{{ $t->name }}</b>
                    <span class="muted mono" style="font-size: 12px">rvh_…{{ $t->last4 }}</span>
                    <span class="muted" style="font-size: 12px">dipakai {{ $t->last_used_at ? \App\Support\Hq::ago($t->last_used_at) : 'belum pernah' }}</span>
                    <form method="post" action="{{ route('hq.settings.tokens.destroy', $t) }}" onsubmit="return confirm('Cabut token ini?')">@csrf @method('DELETE')<button class="btn btn-danger btn-s" type="submit">Cabut</button></form>
                </div>
            @endforeach
        </div>

        <form method="post" action="{{ route('hq.settings.tokens.store') }}" class="chips" style="align-items: flex-end">@csrf
            <label class="field" style="flex: 1 1 220px">Nama token<input name="name" required maxlength="60" placeholder="contoh: runner-claude-code"></label>
            <button class="btn btn-primary" type="submit">Buat token</button>
        </form>
    </section>

    {{-- Akun --}}
    <section class="card stack" id="akun">
        <h2 class="h2">Akun</h2>
        <form method="post" action="{{ route('hq.settings.account') }}" class="stack" style="max-width: 460px">@csrf
            <label class="field">Email<input type="email" name="email" required value="{{ old('email', auth()->user()->email) }}" autocomplete="username"></label>
            <label class="field">Kata sandi baru (kosongkan jika tidak diganti, min. 12 karakter)<input type="password" name="password" minlength="12" autocomplete="new-password"></label>
            <div><button class="btn btn-primary" type="submit">Simpan akun</button></div>
        </form>
    </section>
@endsection
