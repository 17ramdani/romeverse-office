<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Status kuota Claude Pro (dilaporkan oleh runner agent lewat API).
 * session_pct / weekly_pct = SISA dalam persen.
 */
class Quota
{
    public static function get(): ?array
    {
        $q = Setting::get('quota');
        if (! $q) {
            return null;
        }
        $tz = config('office.timezone');
        foreach (['session_reset_at', 'weekly_reset_at', 'updated_at'] as $k) {
            $q[$k] = ! empty($q[$k]) ? Carbon::parse($q[$k])->timezone($tz) : null;
        }

        return $q;
    }

    public static function update(array $data): array
    {
        $prev = Setting::get('quota') ?? [];
        $q = array_merge($prev, array_filter($data, fn ($v) => $v !== null), ['updated_at' => now()->toIso8601String()]);
        Setting::put('quota', $q);

        // Peringatan sekali saat sisa sesi turun di bawah 20%.
        $was = $prev['session_pct'] ?? 100;
        if (isset($data['session_pct']) && $data['session_pct'] < 20 && $was >= 20) {
            app(Telegram::class)->notify('quota', "⚠️ Kuota sesi Claude Pro tinggal {$data['session_pct']}%.");
        }
        if (isset($data['session_pct']) && $data['session_pct'] >= 95 && $was < 20) {
            app(Telegram::class)->notify('quota', '✅ Kuota sesi Claude Pro sudah reset — tim lanjut bekerja.');
        }

        return $q;
    }
}
