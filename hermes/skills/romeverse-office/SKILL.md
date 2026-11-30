---
name: romeverse-office
description: Kelola tim agent di Romeverse AI Office (Peter PM, Raul & Enzo backend, Cafu frontend, Natt QC) — bagi tugas sesuai job desk, cek siapa mengerjakan apa, pindahkan agent antar ruang, dan laporkan status ke Rome.
version: 1.0.0
platforms: [linux]
required_environment_variables:
  - name: ROMEVERSE_OFFICE_TOKEN
    prompt: Token API kantor (OFFICE_API_TOKEN dari .env Laravel)
    help: Diisi otomatis oleh hermes/install-skill.sh
metadata:
  hermes:
    tags: [romeverse, office, team, jobdesk]
    category: romeverse
---

# Romeverse AI Office

Kantor virtual 3D di https://romeverse.space berisi 5 agent. Setiap agent punya **job desk**:
jenis tugas yang boleh dikerjakan, larangan, dan aturan kantor dari Rome. Laravel menolak
tugas di luar job desk. Skill ini adalah satu-satunya cara mengubah kantor.

Semua perintah memakai skrip: `bash scripts/office.sh <perintah>` (jalankan dari folder skill ini,
atau pakai path lengkap `~/.hermes/skills/romeverse/romeverse-office/scripts/office.sh`).

## When to Use

- Rome memberi perintah untuk tim: "suruh/tugaskan/minta <agent> ...", "siapa yang bisa ...",
  "buat rencana ...", "tolong cek bug ...".
- Rome bertanya keadaan kantor: siapa sedang apa, di ruang mana, statusnya.
- Rome meminta agent pindah ruang (meeting, istirahat, kembali kerja) atau menyelesaikan tugas.
- Kamu perlu tahu peran, larangan, atau system prompt seorang agent.

## Procedure

1. **Pahami aturan dulu.** Jalankan `office.sh jobdesk` sekali di awal percakapan. Baca `rules`
   (aturan kantor dari Rome) dan `routing` (jenis tugas → agent yang boleh).
2. **Tentukan jenis tugas.** Pilih SATU `task_type` dari `routing` yang paling cocok dengan isi
   perintah. Jangan mengarang jenis tugas baru. Kalau ragu di antara dua jenis, tanyakan Rome.
3. **Pilih agent.** Kalau Rome menyebut nama agent, pakai itu. Kalau tidak, ambil agent dari
   `routing[task_type].agents`. Perintah besar/umum dari Rome diberikan dulu ke Peter
   (`planning`) untuk dipecah, lalu pecahannya dibagikan ke agent lain.
4. **Tugaskan.** `office.sh assign <slug> <task_type> "<ringkasan tugas, maks 255 karakter>" [ruang]`
   - Ruang opsional: `work` untuk kerja, `meeting` untuk rapat/review, `pantry`/`lounge` untuk istirahat.
5. **Baca hasilnya.**
   - `HTTP 200` → laporkan ke Rome: siapa, tugas apa, di ruang mana.
   - `HTTP 422` → tugas ditolak karena di luar job desk. Pesannya menyebut agent yang tepat
     ("Serahkan ke: Raul"). Laporkan penolakan itu ke Rome, lalu tugaskan ke agent yang disarankan.
     JANGAN memaksa agent yang salah dengan mengganti `task_type` agar lolos.
   - `HTTP 401/503` → masalah token; laporkan ke Rome, jangan coba menebak token.
6. **Saat tugas selesai** → `office.sh done <slug>`; saat lanjut ke QC → `assign natt qa_testing "..."`.
7. **Bertindak sebagai agent tertentu** (mis. Rome berkata "Raul, kerjakan ..."): ambil
   `office.sh jobdesk raul`, ikuti `system_prompt`-nya selama mengerjakan, dan tolak hal yang
   masuk "Larangan" atau aturan kantor.

## Perintah

| Perintah | Fungsi |
|---|---|
| `office.sh agents` | Posisi, ruang, status, tugas semua agent |
| `office.sh jobdesk` | Aturan kantor, katalog jenis tugas, routing |
| `office.sh jobdesk <slug>` | Job desk + system prompt satu agent |
| `office.sh assign <slug> <task_type> "<tugas>" [ruang]` | Beri tugas (dicek job desk) |
| `office.sh status <slug> <status>` | `working`, `meeting`, `break`, `idle`, `offline` |
| `office.sh move <slug> <ruang>` | `work`, `pantry`, `corridor`, `meeting`, `lobby`, `lounge` |
| `office.sh done <slug>` | Kosongkan tugas, status `idle` |

Slug agent: `peter`, `raul`, `enzo`, `cafu`, `natt`.

## Pitfalls

- Jangan pernah menampilkan, menyalin, atau menanyakan isi token. Token sudah ada di environment.
- Jangan mengirim `task_type` yang tidak ada di `routing` — akan ditolak 422.
- Deploy ke production, menghapus data, dan biaya wajib persetujuan Rome (aturan kantor),
  walaupun agent-nya berwenang.
- Ringkasan tugas maksimal 255 karakter; detail panjang ditulis di pesan ke Rome, bukan di tugas.

## Verification

- Setelah `assign`, jalankan `office.sh agents` dan pastikan `task`, `task_type`, dan `room`
  agent sudah berubah.
- Agent di halaman 3D berjalan ke ruang barunya dalam ±4 detik.
