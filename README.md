# Romeverse AI Office — versi Laravel

Kantor virtual 3D untuk tim agent AI (Peter, Raul, Enzo, Cafu, Natt), dibangun ulang dari canvas desain
**"Romeverse AI Office — 3D Virtual Office"**: paviliun kaca 28 × 16 m, empat ruang bertema, taman dengan
kolam/dek/bollard, mode siang/malam otomatis WIB.

Stack: **Laravel 13 · PHP 8.3 · SQLite (default) · Three.js 0.187 · Vite**

---

## 1. Cara kerja (konsep dulu)

```
 canvas desain ──► config/office.php ──► OfficeSeeder ──► database (materials, rooms, agents)
                                                              │
                              OfficeScene::payload()  ◄───────┘
                                     │
          ┌──────────────────────────┼──────────────────────────┐
          ▼                          ▼                          ▼
  GET /  (Blade + Three.js)   GET /api/office, /api/agents   PATCH /api/agents/{slug}
  render bangunan & agent     dipoll halaman tiap 4 detik    ◄── Hermes (Bearer token)
```

- **Data desain** (ukuran ruang, material + hex, posisi agent, lanskap) ada di satu tempat: `config/office.php`.
- **Database** menyimpan yang bisa berubah: posisi, ruang, status dan tugas agent, plus log aktivitas.
- **Frontend** tidak punya data sendiri: semua dibangun dari payload JSON Laravel.
- **Hermes** cukup memanggil satu endpoint. Halaman 3D melihat perubahan di poll berikutnya, lalu figur agent
  berjalan sendiri lewat pintu → koridor → pintu ruang tujuan.

## 2. Instalasi

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build            # atau `npm run dev` saat mengembangkan
php artisan serve        # buka http://localhost:8000
```

Atur token Hermes di `.env`:

```bash
php -r "echo bin2hex(random_bytes(24)).PHP_EOL;"   # salin hasilnya
# .env
OFFICE_API_TOKEN=hasil_di_atas
```

## 3. Struktur file

| File | Isi |
|---|---|
| `config/office.php` | Semua data dari canvas: bangunan, 15 material, 6 ruang (+ titik duduk & pintu), 5 agent, lanskap, cahaya |
| `database/migrations/2026_11_29_000001_create_office_tables.php` | Tabel `materials`, `rooms`, `agents`, `agent_activities` |
| `database/seeders/OfficeSeeder.php` | Mengisi database dari config (aman dijalankan ulang) |
| `app/Services/OfficeScene.php` | Merakit payload JSON scene + logika malam 18:00–06:00 WIB |
| `app/Actions/UpdateAgent.php` | Satu pintu untuk memindah agent (dipakai web, API, artisan) |
| `app/Http/Controllers/Api/OfficeApiController.php` | Endpoint API |
| `app/Http/Middleware/OfficeApiToken.php` | Cek Bearer token untuk endpoint tulis |
| `resources/views/office.blade.php` | Halaman + panel HUD |
| `resources/js/office/*.js` | Scene Three.js: `building`, `furniture`, `landscape`, `characters`, `agents`, `pathfinding`, `lighting`, `main` |

## 4. API

| Method | URL | Auth | Fungsi |
|---|---|---|---|
| GET | `/api/office` | – | Seluruh scene |
| GET | `/api/agents` | – | Daftar agent (posisi, ruang, status, tugas) |
| GET | `/api/agents/{slug}` | – | Detail agent + 20 aktivitas terakhir |
| GET | `/api/jobdesk` | – | Aturan kantor, katalog jenis tugas, tabel routing jenis tugas → agent |
| GET | `/api/agents/{slug}/jobdesk` | – | Job desk satu agent + `system_prompt` siap pakai untuk Hermes |
| PATCH | `/api/agents/{slug}` | Bearer | Pindah ruang / ganti status / tugas |

Body PATCH (semua opsional):

```json
{ "room": "meeting", "status": "meeting", "task": "Review endpoint /orders", "task_type": "code_review", "x": -9.0, "z": 3.3 }
```

- `room`: `work` · `pantry` · `corridor` · `meeting` · `lobby` · `lounge`
- `status`: `working` · `meeting` · `break` · `idle` · `offline`. Jika kosong, status mengikuti ruang
  (meeting → `meeting`, pantry/lounge → `break`, work → `working`).
- `task_type`: **wajib bila mengirim `task`**, dan harus ada di job desk agent. Jika tidak, API membalas
  `422` dengan saran agent yang tepat, mis. *Tugas "Autentikasi, otorisasi & keamanan" di luar job desk Natt.
  Serahkan ke: Raul.*
- `x`, `z`: titik spesifik (meter). Jika kosong, agent mendapat kursi kosong pertama di ruang itu.

Contoh dari VPS Hermes:

```bash
curl -X PATCH https://kantor.romeverse.space/api/agents/raul \
  -H "Authorization: Bearer $OFFICE_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"room":"meeting","task":"Review endpoint /orders","task_type":"code_review"}'
```

Uji tanpa Hermes:

```bash
php artisan office:move natt meeting --task="QA checklist" --type=qa_testing
```

## 5. Karakter agent

Setiap agent punya tampilan sendiri di `config/office.php` → `agents.*.look` (disimpan di kolom `agents.appearance`):

| Agent | Rambut | Outfit (sesuai role) | Aksesori |
|---|---|---|---|
| Peter · PM | belah samping, cokelat | blazer navy, kemeja putih, dasi ungu | kacamata kotak |
| Raul · Backend | keriting hitam | hoodie biru | headphone di leher, jenggot |
| Enzo · Backend | cepak | flanel hijau terbuka + kaos gelap | jam tangan, brewok tipis |
| Cafu · Frontend | undercut + man bun | kaos oranye bergambar `</>`, chino | kacamata bulat |
| Natt · QC | kuncir kuda auburn | polo pink | ID card, clipboard |

Gerakan: karakter memakai rig sendi (`resources/js/office/characters.js`), jadi bisa **berjalan**, **duduk**
(kursi, stool bar, sofa, beanbag), **mengetik** di meja kerja, meletakkan tangan di meja saat meeting, dan
**menunjuk papan kanban**. Rute jalan dicari dengan A* (`pathfinding.js`) supaya agent mengitari dinding dan
furnitur, lalu masuk ke kursi dari belakang.

Titik duduk tiap ruang ada di `rooms.*.spots` dengan format `[x, z, arah hadap, tinggi dudukan]`.

Memperbarui proyek yang sudah berjalan:

```bash
php artisan migrate                         # menambah kolom agents.appearance
php artisan db:seed --class=OfficeSeeder    # isi tampilan & titik duduk (posisi agent tidak direset)
npm run build
```

## 6. Job desk

Semua job desk ada di `config/jobdesk.php` (disalin ke kolom `agents.job` oleh seeder):

| Agent | Fokus | Jenis tugas yang boleh |
|---|---|---|
| Peter · PM | Rencana sprint, pembagian tugas, laporan ke Rome | planning, coordination, requirements, reporting, documentation |
| Raul · Backend lead | Database, model, API inti, keamanan | backend_api, database, security, unit_test, code_review, documentation |
| Enzo · Backend | Integrasi Hermes, queue, performa, server staging | integration, queue_job, performance, devops, backend_api, unit_test, code_review, documentation |
| Cafu · Frontend | Blade, CSS, scene 3D, UX | frontend_ui, three_d, ux, unit_test, code_review, documentation |
| Natt · QC | Checklist uji, pengujian, bug report | test_plan, qa_testing, bug_report, documentation |

Setiap job desk juga berisi tanggung jawab, rutinitas, **larangan**, hasil kerja, KPI dan alur serah terima.
Aturan kantor dari Rome (`rules`) berlaku untuk semua agent.

Alur dengan Hermes:
1. Saat agent dinyalakan, Hermes mengambil `GET /api/agents/{slug}/jobdesk` dan memakai `system_prompt` sebagai instruksi agent itu.
2. Saat Rome memberi perintah, Hermes (lewat Peter) melihat `GET /api/jobdesk` → `routing` untuk memilih agent yang tepat.
3. Hermes mengirim `PATCH /api/agents/{slug}` dengan `task` + `task_type`. Tugas di luar job desk ditolak oleh Laravel.

Setelah mengubah `config/jobdesk.php`: `php artisan db:seed --class=OfficeSeeder`.

## 7. Kontrol di halaman

- **Pencahayaan**: Siang · Malam · Auto WIB (tersimpan di browser)
- **Dinding**: Potongan 1,15 m (lihat interior) · Utuh + atap
- Kantor 3D di romeverse.space **publik tanpa login dan hanya untuk dilihat**. Klik agent → tab **Status** (ruang, status,
  jenis tugas, isi tugas) dan tab **Job desk**. Semua kendali ada di HQ (bagian 12).
- Tombol − / + di tiap panel (atau tombol H) untuk menyembunyikan dan menampilkan panel
- Scroll untuk zoom sampai dekat (2,5 m) agar wajah agent terlihat

## 8. Tes

```bash
php artisan test
```

## 9. Deploy ke VPS aaPanel (romeverse.space)

```
Laptop (Windows) ──git push──► GitHub (repo private) ──git pull──► VPS aaPanel
                                                              /www/wwwroot/romeverse.space
                                                              Nginx → public/  ·  PHP 8.3  ·  SQLite
                                                              Hermes (localhost) ──► /api
```

Halaman `/` (kantor 3D) publik dan hanya untuk dilihat. Login hanya di HQ (`hq.romeverse.space`); buat akun: `php artisan office:admin`.
API `/api/*` untuk Hermes memakai `OFFICE_API_TOKEN`.

**Pertama kali (via SSH sebagai root):**

```bash
cd /www/wwwroot
git clone git@github.com:<akun>/romeverse-office.git romeverse.space
cd romeverse.space
git config --global --add safe.directory /www/wwwroot/romeverse.space
composer install --no-dev --optimize-autoloader
cp .env.example .env            # lalu edit: APP_ENV=production, APP_DEBUG=false, APP_URL=https://romeverse.space, OFFICE_API_TOKEN=...
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=OfficeSeeder --force
php artisan office:admin
npm ci && npm run build
php artisan optimize
chown -R www:www storage bootstrap/cache database public/build
```

Di aaPanel: Website → romeverse.space → Site directory → Running directory `/public`;
URL rewrite → `laravel5`; PHP 8.3; SSL → Let's Encrypt (setelah DNS mengarah ke VPS ini).

**Update berikutnya:** push dari laptop, lalu di VPS: `cd /www/wwwroot/romeverse.space && bash deploy.sh`.

## 10. Hermes (skill romeverse-office)

```
Rome ──Telegram──► Hermes ──skill romeverse-office──► scripts/office.sh ──HTTPS lokal──► /api (token)
```

- `hermes/skills/romeverse-office/SKILL.md` — instruksi untuk Hermes: baca job desk, pilih jenis tugas,
  tugaskan agent, tangani penolakan 422.
- `hermes/skills/romeverse-office/scripts/office.sh` — perintah `agents`, `jobdesk`, `assign`, `status`,
  `move`, `done`. Token dibaca dari env `ROMEVERSE_OFFICE_TOKEN`, tidak pernah dicetak.
- `hermes/install-skill.sh` — (root) salin skill ke `~hermes/.hermes/skills/romeverse/`, isi token dari
  `.env` Laravel ke `~hermes/.hermes/.env`, lalu uji koneksi.

```bash
cd /www/wwwroot/romeverse.space && git pull && bash hermes/install-skill.sh
```

## 11. Langkah berikutnya

Fase 2: runner Claude Code (`claude -p`) di VPS yang memakai API runner HQ (bagian 12). Fase 3: tim penuh + antrean kuota + preview hasil.

## 12. HQ — hq.romeverse.space (Fase 1)

Pusat kendali khusus Rome (login), satu project Laravel dengan kantor 3D (database & agent yang sama).

```
Rome ──perintah──▶ HQ / Telegram ──▶ Peter menyusun rencana ──▶ Rome setujui ──▶ tugas antre
                                                                              │ satu per satu
runner (Fase 2) ◀── GET /api/hq/queue/next ◀──────────────────────────────────┘
runner ──start/log/finish/quota-wait──▶ HQ ──▶ kantor 3D bergerak + Telegram + laporan
```

**Halaman**: Dashboard (live tiap 4 dtk) · Perintah · Rencana (Setujui / Minta ubah / Tolak) · Papan tugas ·
Detail tugas (log proses, file, hasil tes Natt, Hentikan / Ulangi) · Laporan harian & per proyek · Agent (kinerja + job desk) ·
Pengaturan (Telegram, token API, akun).

**.env**

```
HQ_DOMAIN=hq.romeverse.space        # lokal: hq.localhost
TELEGRAM_BOT_TOKEN=                 # bot BARU dari @BotFather (bukan bot Hermes)
TELEGRAM_WEBHOOK_SECRET=            # string acak panjang, mis. hasil: openssl rand -hex 24
```

**Perintah artisan**

| Perintah | Fungsi |
|---|---|
| `php artisan office:admin email@…` | buat/ubah akun login HQ |
| `php artisan hq:telegram-webhook` | daftarkan webhook bot (`--remove` untuk hapus) |
| `php artisan hq:plan {id} --demo` | isi rencana contoh (uji coba sebelum runner ada) |
| `php artisan hq:daily-report` | ringkasan harian + Telegram (terjadwal 23:00 WIB) |

Jadwal butuh cron: `* * * * * cd /www/wwwroot/romeverse.space && php artisan schedule:run >> /dev/null 2>&1`

**Telegram**: `/status`, `/setuju 42`, `/tolak 42 alasan`, `/stop 17`, `/help`, teks biasa = perintah baru.
Bot hanya menjawab chat yang sudah dipasangkan lewat Pengaturan → Pasangkan Telegram (`/start KODE`, berlaku 15 menit).

**API runner** (Bearer `OFFICE_API_TOKEN` atau token dari Pengaturan):

| Method | Endpoint | Isi |
|---|---|---|
| GET | `/api/hq/commands/drafts` | perintah yang menunggu rencana Peter |
| POST | `/api/hq/commands/{id}/plan` | `summary`, `features[]`, `estimate`, `estimate_tokens`, `steps[{agent, task_type, title, estimate_minutes}]` — dicek job desk |
| GET | `/api/hq/queue/next` | tugas berikutnya (satu per satu, berurutan per perintah) |
| POST | `/api/hq/tasks/{id}/start` | mulai; agent pindah ruang di kantor 3D |
| POST | `/api/hq/tasks/{id}/log` | `kind` (think/read/write/run/ok/fail/info), `message` |
| POST | `/api/hq/tasks/{id}/finish` | `status` done/failed, `summary`, `files[]`, `tests{passed,failed,failures[]}`, `tokens_in/out`, `result_url` |
| POST | `/api/hq/tasks/{id}/quota-wait` | `resume_at` — status "Menunggu kuota", dilanjutkan setelah reset |
| POST | `/api/hq/quota` | `session_pct`, `session_reset_at`, `weekly_pct`, `weekly_reset_at` (sisa %) |
| POST | `/api/hq/reports` | `type` daily/project, `title`, `body`, `stats` |

Keamanan: token bot, token API, dan password jangan pernah dikirim lewat chat atau screenshot. Isi tugas tampil publik di kantor 3D — jangan menulis rahasia di perintah.

## 13. Runner agent — Fase 2 (agent benar-benar bekerja)

```
HQ (antrean) ◀──API + token──▶ runner.php (user Linux "agent", systemd)
                                   │ claude -p …  (Claude Code, login akun Claude Pro)
                                   ▼
                         /home/agent/projects/<nomor-nama>/   (git, satu commit per tugas)
                                   │
                         https://preview.romeverse.space/<nomor-nama>/
```

- **Peter** menyusun rencana otomatis (`claude -p --json-schema`): jenis proyek `static` (HTML/CSS/JS) atau `php`
  (PHP 8 + SQLite di `data/app.sqlite`), langkah per agent + instruksi detail. HQ tetap memeriksa job desk.
- **Agent** mengerjakan tugas satu per satu di folder proyek dengan instruksi job desk-nya; setiap baca/tulis/perintah
  dikirim ke log HQ secara langsung. Hasil di-commit ke git proyek.
- **Natt** menguji dan menulis `qa-report.json`. Tes gagal → tugas perbaikan otomatis untuk developer terakhir + tes
  ulang (maks. 2 putaran).
- **Kuota** habis (sinyal `rate_limit` dari Claude Code) → tugas "Menunggu kuota", dilanjutkan otomatis.
  Persentase kuota di HQ hanya sinyal habis/pulih, bukan angka resmi.
- **Keamanan**: runner dan PHP preview berjalan sebagai user `agent` (tanpa sudo, tidak bisa membaca `.env` HQ);
  Claude Code hanya boleh mengedit di folder proyek dan menjalankan perintah yang diizinkan (`php`, `node`, `npm`, …).

| File | Isi |
|---|---|
| `runner/runner.php` | Runner (1 file, tanpa Composer) |
| `runner/runner.env.example` | Konfigurasi → `/home/agent/runner/runner.env` |
| `runner/install.sh` | Pasang/perbarui: user agent, folder, systemd, PHP-FPM preview |
| `runner/romeverse-runner.service` | Service runner |
| `runner/php-fpm-agent.conf`, `runner/romeverse-preview-php.service` | PHP-FPM terpisah untuk preview |
| `runner/nginx-preview.conf` | Potongan konfigurasi nginx untuk `preview.romeverse.space` |

`.env` HQ: `PREVIEW_URL=https://preview.romeverse.space`. Log runner: `journalctl -u romeverse-runner -f`.
Perbarui runner setelah `git pull`: `bash runner/install.sh`.

### Opsi B — kode hasil kerja otomatis ke GitHub

Setiap tugas selesai → runner commit lalu push ke `https://github.com/<GITHUB_OWNER>/<nomor-nama>` (repo dibuat
otomatis, private). Link "Kode di GitHub" muncul di HQ dan di pesan Telegram "Selesai".

- Pakai **organisasi GitHub khusus** (mis. `romeverse-lab`), bukan akun pribadi: token di VPS hanya bisa menyentuh
  repo di organisasi itu, tidak bisa menyentuh `romeverse-office`.
- Token: fine-grained, Resource owner = organisasi tersebut, All repositories, izin **Administration** dan
  **Contents** (Read & write). Isi `GITHUB_OWNER` dan `GITHUB_TOKEN` di `/home/agent/runner/runner.env`.
- Token dikirim ke git lewat variabel lingkungan, tidak tersimpan di `.git/config` proyek.
- Database (`data/*.sqlite`) tidak ikut di-push.
