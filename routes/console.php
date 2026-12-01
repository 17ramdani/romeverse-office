<?php

use Illuminate\Support\Facades\Schedule;

// Laporan harian HQ ke Telegram, setiap 23:00 WIB.
// Butuh cron di server: * * * * * cd /www/wwwroot/romeverse.space && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('hq:daily-report')->dailyAt('23:00')->timezone('Asia/Jakarta');
