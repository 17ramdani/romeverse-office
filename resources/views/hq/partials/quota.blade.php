@php($q = $quota)
<section class="card stack {{ $q && (($q['session_pct'] ?? 100) < 20 || ($q['weekly_pct'] ?? 100) < 20) ? 'warn' : '' }}">
    <div class="row-between">
        <h2 class="h2">Kuota Claude Pro</h2>
        @if ($q && $q['session_reset_at'])<span class="muted" style="font-size: 12px">Reset {{ $q['session_reset_at']->format('H:i') }} WIB</span>@endif
    </div>
    @if (! $q)
        <p class="muted" style="margin: 0; font-size: 13px">Belum ada laporan kuota. Angka ini dikirim oleh runner Claude Code (Fase 2).</p>
    @else
        @foreach ([['Sisa sesi 5 jam', 'session_pct', 'session_reset_at', false], ['Sisa mingguan', 'weekly_pct', 'weekly_reset_at', true]] as [$label, $k, $r, $long])
            @php($v = $q[$k] ?? null)
            <div class="stack" style="gap: 6px">
                <div class="row-between" style="font-size: 13px"><span>{{ $label }}</span><b class="mono" style="color: {{ $v !== null && $v < 20 ? 'var(--quota)' : 'var(--text)' }}">{{ $v !== null ? $v.'%' : '—' }}</b></div>
                <span class="bar"><span style="width: {{ $v ?? 0 }}%; background: {{ $v !== null && $v < 20 ? 'var(--quota)' : 'var(--accent)' }}"></span></span>
                @if ($q[$r])
                    <span class="muted" style="font-size: 12px">{{ $long ? 'Reset '.$q[$r]->locale('id')->translatedFormat('l, j M · H:i').' WIB' : 'Reset '.$q[$r]->locale('id')->diffForHumans(null, ['syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 2]) }}</span>
                @endif
            </div>
        @endforeach
        <span class="muted" style="font-size: 11px">Diperbarui {{ \App\Support\Hq::ago($q['updated_at']) }}</span>
    @endif
</section>
