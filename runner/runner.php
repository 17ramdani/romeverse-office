<?php

/**
 * Romeverse HQ — runner agent (Fase 2)
 * ------------------------------------
 * "Mandor" yang berjalan terus di VPS sebagai user Linux `agent`:
 *
 *   ulangi setiap POLL_SECONDS:
 *     1. perintah baru (draf)?    → Peter menyusun rencana  (claude -p … --json-schema)
 *     2. tugas yang disetujui?    → agent mengerjakan       (claude -p … stream-json, di folder proyek)
 *     3. kuota Claude Pro habis?  → lapor "Menunggu kuota", coba lagi nanti
 *
 * Semua laporan dikirim ke HQ lewat API (token dari HQ → Pengaturan → Token API).
 * Satu file, tanpa Composer. Butuh PHP 8.1+ dengan ekstensi curl, git, dan Claude Code (`claude`).
 *
 * Konfigurasi: /home/agent/runner/runner.env (lihat runner.env.example)
 * Jalankan manual:  php runner.php           (loop terus)
 *                   php runner.php --once    (satu putaran, untuk uji coba)
 */

declare(strict_types=1);

// ---------------------------------------------------------------- konfigurasi

$envFile = getenv('RUNNER_ENV') ?: __DIR__.'/runner.env';
if (! is_file($envFile)) {
    fwrite(STDERR, "Tidak menemukan {$envFile}. Salin runner.env.example lalu isi.\n");
    exit(1);
}
$ENV = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if ($line[0] === '#' || ! str_contains($line, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $line, 2);
    $ENV[trim($k)] = trim(trim($v), '"\'');
}

const DEFAULTS = [
    'HQ_URL' => 'https://romeverse.space',
    'HQ_TOKEN' => '',
    'PROJECTS_DIR' => '/home/agent/projects',
    'CLAUDE_BIN' => 'claude',
    'CLAUDE_MODEL' => '',
    'POLL_SECONDS' => '15',
    'TASK_TIMEOUT_MINUTES' => '45',
    'QUOTA_RETRY_MINUTES' => '30',
    'TIMEZONE' => 'Asia/Jakarta',
    'GITHUB_OWNER' => '',      // organisasi khusus hasil kerja agent, mis. romeverse-lab (kosong = tidak push)
    'GITHUB_TOKEN' => '',      // fine-grained token milik organisasi itu saja
    'GITHUB_PRIVATE' => 'true',
];
function cfg(string $key): string
{
    global $ENV;

    return (string) ($ENV[$key] ?? DEFAULTS[$key] ?? '');
}

date_default_timezone_set(cfg('TIMEZONE'));

foreach (['curl_init', 'proc_open'] as $fn) {
    if (! function_exists($fn)) {
        fwrite(STDERR, "Fungsi {$fn}() tidak tersedia. Jalankan dengan: php -d disable_functions= runner.php (dan pastikan ekstensi curl aktif).\n");
        exit(1);
    }
}
if (cfg('HQ_TOKEN') === '') {
    fwrite(STDERR, "HQ_TOKEN kosong di {$envFile}.\n");
    exit(1);
}

// ---------------------------------------------------------------- utilitas

function say(string $msg): void
{
    echo '['.date('Y-m-d H:i:s').'] '.$msg."\n";
}

/** Panggil API HQ. Mengembalikan [status HTTP, body JSON]. */
function hq(string $method, string $path, ?array $data = null): array
{
    $ch = curl_init(rtrim(cfg('HQ_URL'), '/').'/api/hq'.$path);
    $headers = ['Accept: application/json', 'Authorization: Bearer '.cfg('HQ_TOKEN')];
    if ($data !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        say("HQ {$method} {$path} gagal: {$err}");

        return [0, []];
    }
    $json = json_decode((string) $body, true);
    if ($code >= 400 && $code !== 409) {
        say("HQ {$method} {$path} → {$code}: ".mb_substr((string) $body, 0, 300));
    }

    return [$code, is_array($json) ? $json : []];
}

function api(string $path): array
{
    // Endpoint publik di luar /api/hq (job desk).
    $ch = curl_init(rtrim(cfg('HQ_URL'), '/').'/api'.$path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    $json = json_decode((string) curl_exec($ch), true);
    curl_close($ch);

    return is_array($json) ? $json : [];
}

function git(string $dir, array $args, ?array $env = null): array
{
    $proc = proc_open(array_merge(['git', '-C', $dir], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [proc_close($proc), trim($out."\n".$err)];
}

function short(string $s, int $n = 300): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? $s);

    return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1).'…' : $s;
}

/** Tebak waktu reset dari pesan "limit … resets 3pm"; kalau tidak ketemu: sekarang + QUOTA_RETRY_MINUTES. */
function resumeAt(string $text): string
{
    if (preg_match('/resets?\s+(?:at\s+)?(\d{1,2})(?::(\d{2}))?\s*(am|pm)/i', $text, $m)) {
        $h = (int) $m[1] % 12 + (strtolower($m[3]) === 'pm' ? 12 : 0);
        $t = (new DateTimeImmutable('today'))->setTime($h, (int) ($m[2] ?? 0));
        if ($t <= new DateTimeImmutable) {
            $t = $t->modify('+1 day');
        }

        return $t->modify('+2 minutes')->format(DATE_ATOM);
    }

    return (new DateTimeImmutable('+'.(int) cfg('QUOTA_RETRY_MINUTES').' minutes'))->format(DATE_ATOM);
}

// ---------------------------------------------------------------- GitHub (opsi B)

/** Panggil GitHub REST API dengan token organisasi. */
function github(string $method, string $path, ?array $data = null): array
{
    $ch = curl_init('https://api.github.com'.$path);
    $headers = ['Accept: application/vnd.github+json', 'Authorization: Bearer '.cfg('GITHUB_TOKEN'), 'X-GitHub-Api-Version: 2022-11-28', 'User-Agent: romeverse-runner'];
    if ($data !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    return [$code, json_decode((string) $body, true) ?: []];
}

/**
 * Push folder proyek ke https://github.com/<GITHUB_OWNER>/<slug> (repo dibuat otomatis bila belum ada).
 * Mengembalikan [url|null, pesan].
 */
function pushProject(string $dir, array $cmd): array
{
    $owner = cfg('GITHUB_OWNER');
    if ($owner === '' || cfg('GITHUB_TOKEN') === '') {
        return [null, 'GitHub belum diatur — lewati push'];
    }
    $name = basename($dir);

    [$code, $repo] = github('GET', "/repos/{$owner}/{$name}");
    if ($code === 404) {
        $payload = ['name' => $name, 'private' => cfg('GITHUB_PRIVATE') !== 'false', 'description' => mb_substr("Romeverse #{$cmd['id']}: {$cmd['title']}", 0, 300), 'has_wiki' => false];
        [$code, $repo] = github('POST', "/orgs/{$owner}/repos", $payload);
        if ($code === 404) { // GITHUB_OWNER ternyata akun pribadi, bukan organisasi
            [$code, $repo] = github('POST', '/user/repos', $payload);
        }
        if ($code !== 201) {
            return [null, "Gagal membuat repo {$owner}/{$name} (HTTP {$code}): ".short((string) ($repo['message'] ?? ''), 200)];
        }
    } elseif ($code !== 200) {
        return [null, "GitHub tidak bisa diakses (HTTP {$code}): ".short((string) ($repo['message'] ?? ''), 200)];
    }

    // Token lewat variabel lingkungan (tidak muncul di daftar proses & tidak tersimpan di .git/config).
    $env = getenv() + [
        'GIT_CONFIG_COUNT' => '1',
        'GIT_CONFIG_KEY_0' => 'http.https://github.com/.extraheader',
        'GIT_CONFIG_VALUE_0' => 'AUTHORIZATION: basic '.base64_encode('x-access-token:'.cfg('GITHUB_TOKEN')),
        'GIT_TERMINAL_PROMPT' => '0',
    ];
    [$rc, $out] = git($dir, ['push', '-q', "https://github.com/{$owner}/{$name}.git", 'HEAD:refs/heads/main'], $env);
    if ($rc !== 0) {
        return [null, 'Push gagal: '.short(str_replace(cfg('GITHUB_TOKEN'), '***', $out), 300)];
    }

    $url = (string) ($repo['html_url'] ?? "https://github.com/{$owner}/{$name}");

    return [$url, "Kode tersimpan di {$url}"];
}

// ---------------------------------------------------------------- Claude Code

/**
 * Jalankan `claude -p` dan baca stream-json baris per baris.
 * $onEvent dipanggil per event; kalau mengembalikan false, proses dihentikan.
 * Hasil: [result-event|null, rateLimited(bool), exitCode, stderr]
 */
function claude(array $args, string $cwd, callable $onEvent, int $timeoutSec): array
{
    // --strict-mcp-config: abaikan semua MCP server yang tersimpan; agent hanya punya alat bawaan.
    $cmd = array_merge([cfg('CLAUDE_BIN'), '-p'], $args, ['--strict-mcp-config']);
    if (cfg('CLAUDE_MODEL') !== '') {
        $cmd[] = '--model';
        $cmd[] = cfg('CLAUDE_MODEL');
    }
    $env = getenv() + ['ENABLE_CLAUDEAI_MCP_SERVERS' => 'false', 'DISABLE_AUTOUPDATER' => '1'];
    $env['ENABLE_CLAUDEAI_MCP_SERVERS'] = 'false'; // konektor claude.ai (Gmail, dll.) tidak boleh dipakai agent
    $proc = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    if (! is_resource($proc)) {
        return [null, false, 127, 'claude tidak bisa dijalankan'];
    }
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);

    $buf = '';
    $all = '';
    $err = '';
    $result = null;
    $limited = false;
    $start = time();
    $stopping = 0;

    while (true) {
        $r = [$pipes[1], $pipes[2]];
        $w = $e = null;
        if (@stream_select($r, $w, $e, 2) === false) {
            break;
        }
        foreach ($r as $p) {
            $chunk = fread($p, 65536);
            if ($chunk === false || $chunk === '') {
                continue;
            }
            if ($p === $pipes[2]) {
                $err .= $chunk;

                continue;
            }
            $buf .= $chunk;
            if (strlen($all) < 4_000_000) {
                $all .= $chunk;
            }
            while (($nl = strpos($buf, "\n")) !== false) {
                $line = substr($buf, 0, $nl);
                $buf = substr($buf, $nl + 1);
                $ev = json_decode($line, true);
                if (! is_array($ev)) {
                    continue;
                }
                if (($ev['type'] ?? '') === 'result') {
                    $result = $ev;
                }
                if (($ev['type'] ?? '') === 'system' && ($ev['subtype'] ?? '') === 'api_retry' && ($ev['error'] ?? '') === 'rate_limit') {
                    $limited = true;
                    if (($ev['attempt'] ?? 0) >= 2 && ! $stopping) {
                        $stopping = time();
                        proc_terminate($proc, 2); // SIGINT: akhiri giliran dengan rapi
                    }
                }
                if (! $stopping && $onEvent($ev) === false) {
                    $stopping = time();
                    proc_terminate($proc, 2);
                }
            }
        }

        $status = proc_get_status($proc);
        if (! $status['running']) {
            break;
        }
        if (! $stopping && time() - $start > $timeoutSec) {
            say("Batas waktu {$timeoutSec} dtk tercapai — menghentikan claude");
            $err .= "\n[runner] batas waktu tercapai";
            $stopping = time();
            proc_terminate($proc, 2);
        }
        if ($stopping && time() - $stopping > 20) {
            proc_terminate($proc, 15); // SIGTERM
        }
    }
    $rest = (string) stream_get_contents($pipes[1]);
    $buf .= $rest;
    $all .= $rest;
    foreach (explode("\n", $buf) as $line) {
        $ev = json_decode($line, true);
        if (is_array($ev) && ($ev['type'] ?? '') === 'result') {
            $result = $ev;
        }
    }
    if ($result === null) {
        $whole = json_decode(trim($all), true); // --output-format json bisa dicetak sebagai satu objek multi-baris
        if (is_array($whole) && ($whole['type'] ?? '') === 'result') {
            $result = $whole;
        }
    }
    $err .= (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
    if ($code === -1 && isset($status['exitcode'])) {
        $code = (int) $status['exitcode'];
    }

    $text = strtolower(($result['result'] ?? '').' '.$err);
    if (str_contains($text, 'usage limit') || str_contains($text, 'limit reached') || preg_match('/limit.*resets?/', $text)) {
        $limited = true;
    }

    return [$result, $limited, $code, $err];
}

function tokens(?array $result): array
{
    $u = $result['usage'] ?? [];

    return [
        (int) ($u['input_tokens'] ?? 0) + (int) ($u['cache_creation_input_tokens'] ?? 0),
        (int) ($u['output_tokens'] ?? 0),
    ];
}

// ---------------------------------------------------------------- Peter: rencana

const PLAN_SCHEMA = [
    'type' => 'object',
    'required' => ['summary', 'project_type', 'features', 'estimate', 'steps'],
    'properties' => [
        'summary' => ['type' => 'string', 'description' => 'Ringkasan rencana 1–3 kalimat, bahasa Indonesia'],
        'project_type' => ['type' => 'string', 'enum' => ['static', 'php']],
        'features' => ['type' => 'array', 'items' => ['type' => 'string']],
        'estimate' => ['type' => 'string', 'maxLength' => 60, 'description' => 'Perkiraan pemakaian kuota, SINGKAT (maks. 60 karakter), mis. "±1 sesi 5 jam (ringan)"'],
        'estimate_tokens' => ['type' => 'integer'],
        'steps' => [
            'type' => 'array', 'minItems' => 1, 'maxItems' => 8,
            'items' => [
                'type' => 'object',
                'required' => ['agent', 'task_type', 'title', 'detail'],
                'properties' => [
                    'agent' => ['type' => 'string'],
                    'task_type' => ['type' => 'string'],
                    'title' => ['type' => 'string'],
                    'detail' => ['type' => 'string'],
                    'estimate_minutes' => ['type' => 'integer'],
                ],
            ],
        ],
    ],
];

/** @return string 'ok' | 'quota' | 'error' */
function planCommand(array $c): string
{
    say("Peter menyusun rencana #{$c['id']}: {$c['title']}");
    $desk = api('/jobdesk');
    $peter = api('/agents/peter/jobdesk');
    $team = collectTeam($desk);

    $prev = '';
    if (! empty($c['feedback']) || ! empty($c['previous_plan'])) {
        $prev = "\n\n## Rencana sebelumnya (DITOLAK, perbaiki)\n".json_encode($c['previous_plan'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ."\n\nPermintaan perubahan dari Rome: ".($c['feedback'] ?: '-');
    }

    $prompt = <<<TXT
Susun rencana kerja tim untuk perintah Rome berikut. Jangan menulis kode atau file apa pun — keluaranmu hanya rencana terstruktur.

## Perintah Rome (#{$c['id']})
{$c['body']}{$prev}

## Tim dan jenis tugas yang boleh untuk tiap agent
{$team}

## Aturan rencana
- project_type: "static" bila tidak perlu menyimpan data (HTML/CSS/JS saja); "php" bila perlu menyimpan data (PHP 8 + SQLite, tanpa framework).
- Langkah dikerjakan BERURUTAN satu per satu. Data/backend dulu, lalu tampilan, lalu QA.
- Langkah terakhir SELALU Natt dengan task_type "qa_testing".
- Untuk proyek static biasanya cukup Cafu (frontend_ui / ux) lalu Natt. Libatkan Raul/Enzo hanya bila ada backend.
- Setiap langkah HANYA boleh memakai task_type dari daftar agent tersebut.
- 2–6 langkah. "detail" = instruksi jelas untuk agent itu (apa yang dibuat, file utama, kriteria selesai), bahasa Indonesia.
- Semua teks bahasa Indonesia. Hemat kuota: jangan membuat langkah yang tidak perlu.
TXT;

    for ($try = 1; $try <= 2; $try++) {
        [$result, $limited, $code, $err] = claude([
            $prompt,
            '--output-format', 'json',
            '--json-schema', json_encode(PLAN_SCHEMA),
            '--append-system-prompt', (string) ($peter['system_prompt'] ?? ''),
            '--permission-mode', 'dontAsk',
        ], plannerDir(), fn () => true, 600);

        // --output-format json mencetak satu objek; claude() membaca baris "result".
        if ($limited) {
            say('Kuota habis saat Peter menyusun rencana — coba lagi nanti');
            hq('POST', '/quota', ['session_pct' => 0, 'session_reset_at' => resumeAt(($result['result'] ?? '').' '.$err)]);

            return 'quota';
        }
        $plan = $result['structured_output'] ?? null;
        if (! is_array($plan)) {
            say('Peter tidak menghasilkan rencana terstruktur (exit '.$code.'): '.short(($result['result'] ?? '').' '.$err));

            return 'error';
        }
        $plan['estimate'] = mb_substr((string) ($plan['estimate'] ?? ''), 0, 120);
        [$status, $body] = hq('POST', "/commands/{$c['id']}/plan", $plan);
        if ($status === 201) {
            say("Rencana #{$c['id']} terkirim — menunggu persetujuan Rome");

            return 'ok';
        }
        if ($status === 422 && $try === 1) {
            $prompt .= "\n\n## Rencana sebelumnya ditolak sistem karena:\n".json_encode($body['errors'] ?? $body, JSON_UNESCAPED_UNICODE)."\nPerbaiki dan kirim ulang.";

            continue;
        }

        return 'error';
    }

    return 'error';
}

function collectTeam(array $desk): string
{
    $types = $desk['task_types'] ?? [];
    $out = [];
    foreach ($desk['agents'] ?? [] as $a) {
        $allowed = implode(', ', array_map(fn ($k) => "{$k} (".($types[$k] ?? $k).')', $a['task_types'] ?? []));
        $out[] = "- {$a['slug']} — {$a['name']}, {$a['title']}: {$allowed}";
    }

    return implode("\n", $out);
}

function plannerDir(): string
{
    $dir = cfg('PROJECTS_DIR').'/_peter';
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

// ---------------------------------------------------------------- agent: tugas

const ALLOWED_TOOLS = 'Read,Edit,Write,Glob,Grep,TodoWrite,'
    .'Bash(php *),Bash(node *),Bash(npm *),Bash(npx *),Bash(composer *),Bash(sqlite3 *),'
    .'Bash(ls *),Bash(cat *),Bash(mkdir *),Bash(cp *),Bash(mv *),Bash(touch *),'
    .'Bash(git status *),Bash(git diff *),Bash(git log *),Bash(curl -s http://127.0.0.1*)';

function projectDir(array $cmd): string
{
    $dir = cfg('PROJECTS_DIR').'/'.preg_replace('/[^a-z0-9\-]/', '', strtolower($cmd['slug'] ?: $cmd['id'].'-proyek'));
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (! is_dir($dir.'/.git')) {
        git($dir, ['init', '-q']);
        git($dir, ['config', 'user.name', 'Romeverse Agent']);
        git($dir, ['config', 'user.email', 'agent@romeverse.space']);
        file_put_contents($dir.'/.gitignore', "data/*.sqlite\ndata/*.sqlite-*\nnode_modules/\n");
        git($dir, ['add', '-A']);
        git($dir, ['commit', '-q', '-m', "Proyek #{$cmd['id']}: {$cmd['title']}"]);
    }
    if ($cmd['project_type'] === 'php' && ! is_dir($dir.'/data')) {
        mkdir($dir.'/data', 0755, true);
    }

    return $dir;
}

function projectRules(array $cmd, bool $qa): string
{
    $url = $cmd['preview_url'] ?: '(belum ada)';
    $base = $cmd['project_type'] === 'php'
        ? <<<TXT
- Jenis proyek: PHP + SQLite. PHP 8, TANPA framework dan TANPA Composer.
- Titik masuk: index.php di root folder ini. API sederhana boleh di api/*.php.
- Database: SQLite lewat PDO di data/app.sqlite (buat tabel otomatis bila belum ada). Folder data/ tidak bisa diakses dari browser.
- Gunakan prepared statement untuk semua query. Escape output dengan htmlspecialchars.
- Jangan pakai fungsi exec/shell_exec/system di kode aplikasi.
TXT
        : <<<TXT
- Jenis proyek: web statis. HTML + CSS + JavaScript murni, tanpa langkah build.
- Titik masuk: index.html di root folder ini. Library dari CDN boleh (mis. Chart.js), selebihnya file lokal.
TXT;
    $qaRules = $qa ? <<<TXT

## Khusus QA (Natt)
- JANGAN mengubah kode aplikasi. Kamu hanya menguji dan melaporkan.
- Uji yang bisa diuji dari terminal: struktur file, `php -l` untuk tiap file PHP, skrip tes kecil di folder tests/ (boleh kamu buat) yang dijalankan dengan `php tests/…` atau `node tests/…`, serta cek isi HTML/JS (elemen penting, link, form).
- WAJIB tulis hasil ke file qa-report.json di root folder ini dengan format persis:
  {"passed": <angka>, "failed": <angka>, "failures": ["<nama tes>: <penjelasan singkat>", ...]}
TXT : '';

    return <<<TXT

## Aturan proyek (dari runner HQ)
- Folder kerjamu adalah folder saat ini. Jangan membaca atau menulis di luar folder ini.
{$base}
- Halaman dibuka di {$url} — pakai path RELATIF (mis. "css/style.css", "api/data.php"), jangan path yang diawali "/".
- Tampilan berbahasa Indonesia, responsif (ponsel & desktop), rapi.
- Jangan pernah menulis rahasia (token, password) ke file.
- Proses berjalan otomatis tanpa manusia: jangan bertanya, ambil keputusan yang masuk akal dan lanjutkan.
- Akhiri jawabanmu dengan ringkasan 2–4 kalimat bahasa Indonesia tentang apa yang kamu kerjakan.{$qaRules}
TXT;
}

function taskPrompt(array $t): string
{
    $c = $t['command'];
    $features = implode("\n", array_map(fn ($f) => "- {$f}", $c['plan']['features'] ?? []));
    $history = [];
    foreach ($t['history'] ?? [] as $h) {
        $line = '- '.ucfirst($h['agent']).": {$h['title']} [{$h['status']}]".(! empty($h['summary']) ? ' — '.short($h['summary'], 400) : '');
        if (! empty($h['tests'])) {
            $line .= ' (tes: '.($h['tests']['passed'] ?? 0).' lulus, '.($h['tests']['failed'] ?? 0).' gagal)';
        }
        $history[] = $line;
    }
    $history = $history ? implode("\n", $history) : '- (kamu yang pertama)';
    $resume = $t['attempts'] > 0 ? "\n\nCatatan: ini percobaan ke-".($t['attempts'] + 1).'. Sebagian pekerjaan mungkin sudah ada di folder ini — periksa dulu, lalu lanjutkan.' : '';

    return <<<TXT
# Tugas #{$t['id']}: {$t['title']}
Jenis tugas: {$t['task_type']} ({$t['task_type_label']})

## Instruksi dari Peter
{$t['brief']}

## Perintah asli Rome (#{$c['id']})
{$c['body']}

## Rencana proyek
{$c['plan']['summary']}
{$features}

## Yang sudah dikerjakan tim
{$history}{$resume}
TXT;
}

function runTask(array $t): void
{
    $id = $t['id'];
    [$code] = hq('POST', "/tasks/{$id}/start");
    if ($code !== 200) {
        say("Tidak bisa memulai tugas #{$id} (HTTP {$code})");

        return;
    }
    say("Mulai tugas #{$id} ({$t['agent']}): {$t['title']}");

    $dir = projectDir($t['command']);
    $desk = api('/agents/'.$t['agent'].'/jobdesk');
    $system = ($desk['system_prompt'] ?? '').projectRules($t['command'], (bool) $t['is_qa']);
    if ($t['is_qa'] && is_file($dir.'/qa-report.json')) {
        @unlink($dir.'/qa-report.json'); // laporan lama jangan terbaca ulang
    }

    $stopped = false;
    $lastCheck = time();
    $onEvent = function (array $ev) use ($id, $dir, &$stopped, &$lastCheck): bool {
        foreach (describe($ev, $dir) as [$kind, $msg]) {
            [$code] = hq('POST', "/tasks/{$id}/log", ['kind' => $kind, 'message' => $msg]);
            if ($code === 409) {
                $stopped = true;

                return false;
            }
        }
        if (time() - $lastCheck > 30) {
            $lastCheck = time();
            [, $s] = hq('GET', "/tasks/{$id}");
            if (($s['task']['status'] ?? 'running') !== 'running') {
                $stopped = true;

                return false;
            }
        }

        return true;
    };

    [$result, $limited, $exit, $err] = claude([
        taskPrompt($t),
        '--output-format', 'stream-json', '--verbose',
        '--append-system-prompt', $system,
        '--permission-mode', 'acceptEdits',
        '--permission-prompts', 'none',
        '--allowedTools', ALLOWED_TOOLS,
    ], $dir, $onEvent, (int) cfg('TASK_TIMEOUT_MINUTES') * 60);

    if ($stopped) {
        say("Tugas #{$id} dihentikan dari HQ");

        return;
    }

    [$in, $out] = tokens($result);

    if ($limited) {
        $at = resumeAt(($result['result'] ?? '').' '.$err);
        say("Kuota habis di tugas #{$id} — lanjut ±{$at}");
        hq('POST', "/tasks/{$id}/quota-wait", ['resume_at' => $at]);
        hq('POST', '/quota', ['session_pct' => 0, 'session_reset_at' => $at]);

        return;
    }

    // Simpan hasil ke git proyek & hitung file yang berubah.
    git($dir, ['add', '-A']);
    [$commitCode] = git($dir, ['commit', '-q', '-m', "Tugas #{$id} ({$t['agent']}): {$t['title']}"]);
    $files = [];
    if ($commitCode === 0) {
        [, $numstat] = git($dir, ['show', '--numstat', '--format=', 'HEAD']);
        foreach (array_filter(explode("\n", $numstat)) as $row) {
            $p = preg_split('/\t/', $row);
            if (count($p) === 3) {
                $files[] = ['path' => $p[2], 'add' => is_numeric($p[0]) ? (int) $p[0] : 0, 'del' => is_numeric($p[1]) ? (int) $p[1] : 0];
            }
        }
    }

    // Opsi B: simpan kode ke GitHub (sebelum finish, supaya tercatat di log tugas & laporan selesai).
    if ($commitCode === 0 || empty($t['command']['repo_url'])) {
        [$repoUrl, $msg] = pushProject($dir, $t['command']);
        if ($repoUrl || cfg('GITHUB_OWNER') !== '') {
            hq('POST', "/tasks/{$id}/log", ['kind' => $repoUrl ? 'ok' : 'fail', 'message' => $msg]);
            say($msg);
        }
        if ($repoUrl && $repoUrl !== ($t['command']['repo_url'] ?? null)) {
            hq('POST', "/commands/{$t['command']['id']}/repo", ['repo_url' => $repoUrl]);
        }
    }

    $tests = null;
    if ($t['is_qa']) {
        $qa = json_decode((string) @file_get_contents($dir.'/qa-report.json'), true);
        if (is_array($qa) && isset($qa['passed'], $qa['failed'])) {
            $tests = ['passed' => (int) $qa['passed'], 'failed' => (int) $qa['failed'], 'failures' => array_slice(array_map('strval', $qa['failures'] ?? []), 0, 30)];
        }
    }

    $ok = $result && empty($result['is_error']) && ($result['subtype'] ?? 'success') === 'success';
    $summary = short((string) ($result['result'] ?? ''), 3000) ?: short($err, 1000) ?: 'Tidak ada ringkasan.';
    hq('POST', "/tasks/{$id}/finish", array_filter([
        'status' => $ok ? 'done' : 'failed',
        'summary' => $summary,
        'result_url' => $t['command']['preview_url'] ?? null,
        'files' => $files ?: null,
        'tests' => $tests,
        'tokens_in' => $in,
        'tokens_out' => $out,
    ], fn ($v) => $v !== null));
    say("Tugas #{$id} ".($ok ? 'selesai' : 'GAGAL').' · '.count($files)." file · {$in}/{$out} token");
    if ($ok && $GLOBALS['quotaWasEmpty']) {
        hq('POST', '/quota', ['session_pct' => 100]);
        $GLOBALS['quotaWasEmpty'] = false;
    }
}

/** Ubah event stream-json menjadi baris log HQ: [jenis, pesan]. */
function describe(array $ev, string $dir): array
{
    if (($ev['type'] ?? '') !== 'assistant') {
        return [];
    }
    $rel = fn (string $p) => str_starts_with($p, $dir.'/') ? substr($p, strlen($dir) + 1) : $p;
    $out = [];
    foreach ($ev['message']['content'] ?? [] as $c) {
        if (($c['type'] ?? '') === 'text' && trim($c['text'] ?? '') !== '') {
            $out[] = ['think', short($c['text'], 400)];
        }
        if (($c['type'] ?? '') !== 'tool_use') {
            continue;
        }
        $in = $c['input'] ?? [];
        $out[] = match ($c['name'] ?? '') {
            'Read' => ['read', $rel((string) ($in['file_path'] ?? ''))],
            'Glob', 'Grep' => ['read', ($c['name']).' '.short((string) ($in['pattern'] ?? ''), 120)],
            'Write', 'Edit', 'MultiEdit', 'NotebookEdit' => ['write', $rel((string) ($in['file_path'] ?? $in['notebook_path'] ?? ''))],
            'Bash' => ['run', short((string) ($in['command'] ?? ''), 300)],
            'TodoWrite' => ['think', 'Menyusun daftar langkah'],
            default => ['info', (string) ($c['name'] ?? 'alat')],
        };
    }

    return $out;
}

// ---------------------------------------------------------------- loop utama

// php runner.php --push-all : push semua proyek yang sudah ada ke GitHub (sekali jalan, lalu keluar).
if (in_array('--push-all', $argv, true)) {
    foreach (glob(cfg('PROJECTS_DIR').'/*/.git', GLOB_ONLYDIR) ?: [] as $gitDir) {
        $dir = dirname($gitDir);
        $name = basename($dir);
        if (! preg_match('/^(\d+)-/', $name, $m)) {
            continue;
        }
        [$url, $msg] = pushProject($dir, ['id' => (int) $m[1], 'title' => $name]);
        say("{$name}: {$msg}");
        if ($url) {
            hq('POST', "/commands/{$m[1]}/repo", ['repo_url' => $url]);
        }
    }
    exit(0);
}

$GLOBALS['quotaWasEmpty'] = false;
$once = in_array('--once', $argv, true);
$pausedUntil = 0;
$planFailedAt = [];

say('Runner Romeverse HQ menyala · HQ '.cfg('HQ_URL').' · proyek '.cfg('PROJECTS_DIR'));
[$code, $boot] = hq('POST', '/runner/boot');
if ($code !== 200) {
    fwrite(STDERR, "Tidak bisa terhubung ke HQ (HTTP {$code}). Cek HQ_URL dan HQ_TOKEN.\n");
    exit(1);
}
if (! empty($boot['requeued'])) {
    say('Tugas diantrekan ulang: #'.implode(', #', $boot['requeued']));
}

while (true) {
    if (time() >= $pausedUntil) {
        // 1) Peter menyusun rencana untuk perintah baru / yang diminta ubah.
        [, $d] = hq('GET', '/commands/drafts');
        foreach ($d['commands'] ?? [] as $c) {
            $key = $c['id'].'|'.($c['feedback'] ?? '');
            if (($planFailedAt[$key] ?? 0) > time() - 600) {
                continue; // gagal < 10 menit lalu: jangan habiskan kuota mencoba terus
            }
            $r = planCommand($c);
            if ($r === 'quota') {
                $pausedUntil = time() + (int) cfg('QUOTA_RETRY_MINUTES') * 60;
                $GLOBALS['quotaWasEmpty'] = true;
                break;
            }
            if ($r === 'error') {
                $planFailedAt[$key] = time();
            }
        }

        // 2) Tugas berikutnya (satu per satu).
        if (time() >= $pausedUntil) {
            [, $n] = hq('GET', '/queue/next');
            if (! empty($n['task'])) {
                $t = $n['task'];
                if ($t['status'] === 'quota_wait') {
                    $GLOBALS['quotaWasEmpty'] = true;
                }
                runTask($t);
            }
        }
    }

    if ($once) {
        break;
    }
    sleep(max(5, (int) cfg('POLL_SECONDS')));
}
