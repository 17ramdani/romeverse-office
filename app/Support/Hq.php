<?php

namespace App\Support;

/**
 * Label & warna status HQ — sama persis dengan design system "Romeverse HQ".
 */
class Hq
{
    public const COMMAND = [
        'draft' => ['Draf rencana', '#9aa0a8'],
        'waiting' => ['Menunggu persetujuan', '#e8c75a'],
        'working' => ['Dikerjakan', '#6b9cf2'],
        'qa' => ['QA', '#a78bf0'],
        'done' => ['Selesai', '#5cc08a'],
        'rejected' => ['Ditolak', '#ef6b64'],
        'stopped' => ['Dihentikan', '#6c7178'],
    ];

    public const TASK = [
        'queued' => ['Antre', '#9aa0a8'],
        'running' => ['Dikerjakan', '#6b9cf2'],
        'quota_wait' => ['Menunggu kuota', '#e8c75a'],
        'qa' => ['QA', '#a78bf0'],
        'done' => ['Selesai', '#5cc08a'],
        'failed' => ['Error', '#ef6b64'],
        'stopped' => ['Dihentikan', '#6c7178'],
    ];

    public const AGENT = [
        'working' => ['Bekerja', '#6b9cf2'],
        'meeting' => ['Meeting', '#a78bf0'],
        'break' => ['Istirahat', '#e8a058'],
        'idle' => ['Idle', '#9aa0a8'],
        'offline' => ['Offline', '#6c7178'],
        'quota' => ['Menunggu kuota', '#e8c75a'],
        'error' => ['Error', '#ef6b64'],
    ];

    /** Warna huruf di atas warna agent (dari tokens.json). */
    public const AGENT_INK = [
        'peter' => '#f3efe8', 'raul' => '#f3efe8', 'enzo' => '#121416', 'cafu' => '#121416', 'natt' => '#121416', 'rome' => '#121416',
    ];

    public const LOG = [
        'think' => ['berpikir', '#a78bf0'],
        'read' => ['baca', '#6b9cf2'],
        'write' => ['tulis', '#c79a6a'],
        'run' => ['jalankan', '#b9b3a8'],
        'ok' => ['tes ✓', '#5cc08a'],
        'fail' => ['tes ✗', '#ef6b64'],
        'info' => ['info', '#b9b3a8'],
    ];

    /** Jenis tugas QA — saat jenis ini berjalan, perintah masuk tahap QA. */
    public const QA_TYPES = ['qa_testing', 'test_plan', 'bug_report'];

    public static function badge(array $map, ?string $key): array
    {
        [$label, $color] = $map[$key] ?? [$key ?? '—', '#9aa0a8'];

        return [
            'label' => $label,
            'color' => $color,
            'fg' => in_array($key, ['stopped', 'offline'], true) ? '#b9b3a8' : $color,
            'tint' => $color.'24',
        ];
    }

    /** Waktu relatif singkat: "baru saja", "4 mnt", "2 j", "Kemarin 21:04", "28 Nov". */
    public static function ago(?\DateTimeInterface $t, bool $suffix = true): string
    {
        if (! $t) {
            return '—';
        }
        $t = \Illuminate\Support\Carbon::instance($t)->timezone(config('office.timezone'));
        $now = now(config('office.timezone'));
        $sec = $now->getTimestamp() - $t->getTimestamp();
        $lalu = $suffix ? ' lalu' : '';

        return match (true) {
            $sec < 60 => 'baru saja',
            $sec < 3600 => intdiv($sec, 60).' mnt'.$lalu,
            $t->isSameDay($now) => intdiv($sec, 3600).' j'.$lalu,
            $t->isSameDay($now->copy()->subDay()) => 'Kemarin '.$t->format('H:i'),
            default => $t->locale('id')->translatedFormat('j M'),
        };
    }

    /** Waktu kirim untuk tabel: "01:12" (hari ini), "Kemarin 21:04", "28 Nov". */
    public static function when(?\DateTimeInterface $t): string
    {
        if (! $t) {
            return '—';
        }
        $t = \Illuminate\Support\Carbon::instance($t)->timezone(config('office.timezone'));
        $now = now(config('office.timezone'));

        return match (true) {
            $t->isSameDay($now) => $t->format('H:i'),
            $t->isSameDay($now->copy()->subDay()) => 'Kemarin '.$t->format('H:i'),
            default => $t->locale('id')->translatedFormat('j M'),
        };
    }

    /** 1.510.000 → "1,51 jt", 186000 → "186 rb". */
    public static function tokens(int $n): string
    {
        if ($n >= 1_000_000) {
            return rtrim(rtrim(number_format($n / 1_000_000, 2, ',', '.'), '0'), ',').' jt';
        }
        if ($n >= 1_000) {
            return number_format($n / 1_000, 0, ',', '.').' rb';
        }

        return (string) $n;
    }
}
