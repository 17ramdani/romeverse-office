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
| PATCH | `/api/agents/{slug}` | Bearer | Pindah ruang / ganti status / tugas |

Body PATCH (semua opsional):

```json
{ "room": "meeting", "status": "meeting", "task": "Weekly Sync", "x": -9.0, "z": 3.3 }
```

- `room`: `work` · `pantry` · `corridor` · `meeting` · `lobby` · `lounge`
- `status`: `working` · `meeting` · `break` · `idle` · `offline`. Jika kosong, status mengikuti ruang
  (meeting → `meeting`, pantry/lounge → `break`, work → `working`).
- `x`, `z`: titik spesifik (meter). Jika kosong, agent mendapat kursi kosong pertama di ruang itu.

Contoh dari VPS Hermes:

```bash
curl -X PATCH https://kantor.romeverse.space/api/agents/raul \
  -H "Authorization: Bearer $OFFICE_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"room":"meeting","task":"Review endpoint /orders"}'
```

Uji tanpa Hermes:

```bash
php artisan office:move natt meeting --task="QA checklist"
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

## 6. Kontrol di halaman

- **Pencahayaan**: Siang · Malam · Auto WIB (tersimpan di browser)
- **Dinding**: Potongan 1,15 m (lihat interior) · Utuh + atap
- Klik agent (di scene atau di daftar Tim) → pilih ruang/status/tugas → **Pindahkan**
- Scroll untuk zoom sampai dekat (2,5 m) agar wajah agent terlihat

## 7. Tes

```bash
php artisan test --filter=OfficeTest
```

## 8. Langkah berikutnya yang wajar

1. Deploy ke VPS (Nginx + PHP-FPM), set `OFFICE_API_TOKEN`, sambungkan Hermes ke endpoint PATCH.
2. Ganti polling dengan Laravel Reverb (WebSocket) bila agent bergerak sangat sering.
3. Tambahkan login (Breeze) bila halaman akan dibuka publik — saat ini panel "Pindahkan" terbuka untuk siapa pun
   yang bisa membuka halaman.
