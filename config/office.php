<?php

/*
|--------------------------------------------------------------------------
| Romeverse AI Office — data desain
|--------------------------------------------------------------------------
|
| Semua angka di sini diambil dari canvas desain "Romeverse AI Office — 3D
| Virtual Office" (papan Hero, Denah & Material, Empat Ruang, Eksterior,
| Malam). Satuan: meter. Sumbu: x = barat(-) → timur(+), z = utara(-) →
| selatan(+). Titik (0,0) = pusat bangunan.
|
| Seeder memakai rooms/materials/agents untuk mengisi database. Bagian
| building, landscape dan lighting dibaca langsung oleh API /api/office.
|
*/

return [

    'name' => 'Romeverse · AI Agent HQ',

    // Token untuk Hermes / agent eksternal yang mengubah posisi & status agent.
    'api_token' => env('OFFICE_API_TOKEN'),

    // Domain monitoring HQ (login Rome). Lokal: hq.localhost
    'hq_domain' => env('HQ_DOMAIN', 'hq.romeverse.space'),

    // Fase 2: hasil kerja agent dibuka di <preview_url>/<nomor-nama>/ (folder /home/agent/projects/<nomor-nama>).
    'preview_url' => rtrim((string) env('PREVIEW_URL', 'https://preview.romeverse.space'), '/'),

    // Bot Telegram HQ (terpisah dari bot Hermes).
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'timezone' => 'Asia/Jakarta',

    // Mode malam 18:00–06:00 WIB (papan "Aerial Malam").
    'night' => ['start' => 18, 'end' => 6],

    'building' => [
        'width' => 28,          // 28 × 16 m (papan Hero)
        'depth' => 16,
        'wall_height' => 3.2,
        'cutaway_height' => 1.15, // dinding dipotong 1,15 m (papan Empat Ruang)
        'roof_overhang' => 2,     // atap menjorok 2 m sebagai kanopi teras
        'roof_thickness' => 0.35,
    ],

    'materials' => [
        // Palet material (papan Denah & Material)
        ['key' => 'concrete',   'name' => 'Beton ekspos',  'hex' => '#bdb8b0', 'usage' => 'dinding inti',            'roughness' => 0.9,  'metalness' => 0,   'opacity' => 1,    'is_palette' => true],
        ['key' => 'oak',        'name' => 'Oak natural',   'hex' => '#c59a6c', 'usage' => 'lantai kerja & lounge',   'roughness' => 0.7,  'metalness' => 0,   'opacity' => 1,    'is_palette' => true],
        ['key' => 'walnut',     'name' => 'Walnut',        'hex' => '#6b4630', 'usage' => 'meja & dinding sirip',    'roughness' => 0.6,  'metalness' => 0,   'opacity' => 1,    'is_palette' => true],
        ['key' => 'terrazzo',   'name' => 'Terrazzo',      'hex' => '#e9e4da', 'usage' => 'pantry & top meja',       'roughness' => 0.4,  'metalness' => 0,   'opacity' => 1,    'is_palette' => true],
        ['key' => 'steel',      'name' => 'Baja hitam',    'hex' => '#1c1e21', 'usage' => 'kusen & kolom',           'roughness' => 0.45, 'metalness' => 0.6, 'opacity' => 1,    'is_palette' => true],
        ['key' => 'glass',      'name' => 'Kaca bening',   'hex' => '#c3dbe4', 'usage' => 'fasad & partisi',         'roughness' => 0.05, 'metalness' => 0.1, 'opacity' => 0.22, 'is_palette' => true],
        ['key' => 'sage',       'name' => 'Sage',          'hex' => '#7c8f76', 'usage' => 'sofa & aksen',            'roughness' => 0.95, 'metalness' => 0,   'opacity' => 1,    'is_palette' => true],
        ['key' => 'terracotta', 'name' => 'Terracotta',    'hex' => '#bf6e4c', 'usage' => 'kursi lounge',            'roughness' => 0.9,  'metalness' => 0,   'opacity' => 1,    'is_palette' => true],

        // Material pendukung yang disebut di papan Empat Ruang & Eksterior
        ['key' => 'carpet',     'name' => 'Karpet abu gelap', 'hex' => '#3a3d42', 'usage' => 'lantai meeting',      'roughness' => 1,    'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
        ['key' => 'navy',       'name' => 'Navy',          'hex' => '#2b3a55', 'usage' => 'kursi meeting',           'roughness' => 0.9,  'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
        ['key' => 'bottle',     'name' => 'Hijau botol',   'hex' => '#24453a', 'usage' => 'backsplash pantry',       'roughness' => 0.3,  'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
        ['key' => 'stainless',  'name' => 'Stainless',     'hex' => '#c9ccd0', 'usage' => 'kulkas',                  'roughness' => 0.3,  'metalness' => 0.8, 'opacity' => 1,    'is_palette' => false],
        ['key' => 'roof',       'name' => 'Atap putih',    'hex' => '#f4f2ee', 'usage' => 'atap datar & kanopi',     'roughness' => 0.8,  'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
        ['key' => 'polished',   'name' => 'Beton poles',   'hex' => '#a9a59e', 'usage' => 'koridor & lobi',          'roughness' => 0.5,  'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
        ['key' => 'deck',       'name' => 'Dek kayu',      'hex' => '#9b7350', 'usage' => 'teras & dek',             'roughness' => 0.85, 'metalness' => 0,   'opacity' => 1,    'is_palette' => false],
    ],

    /*
     | Ruang (papan Denah): A Kerja & B Pantry di utara, koridor di tengah,
     | C Meeting, Lobi, D Lounge di selatan, teras & pintu masuk di sisi selatan.
     | x/z = pusat ruang, width = arah x, depth = arah z.
     | spots = titik agent: [x, z, arah hadap (radian, 0 = selatan/+z, M_PI = utara), tinggi
 |         dudukan (0 = berdiri, 0.5 = kursi, 0.75 = stool bar, 0.42 = sofa)].
     */
    'rooms' => [
        [
            'key' => 'work', 'door' => [-5.75, -1.5], 'code' => 'A', 'name' => 'Ruang Kerja', 'theme' => 'Fokus · oak & beton',
            'floor' => 'oak', 'x' => -5.5, 'z' => -4.75, 'width' => 17, 'depth' => 6.5,
            'description' => 'Lantai oak, 8 workstation dalam 2 klaster, dashboard sprint di dinding beton, kanban untuk Peter. Dinding sirip walnut memisahkan pantry.',
            'spots' => [[-9.6, -4.1, M_PI, 0.5], [-8.4, -4.1, M_PI, 0.5], [-9.6, -5.9, 0, 0.5], [-8.4, -5.9, 0, 0.5], [-3.6, -4.1, M_PI, 0.5], [-2.4, -4.1, M_PI, 0.5], [-3.6, -5.9, 0, 0.5], [-2.4, -5.9, 0, 0.5], [0.8, -6.8, M_PI, 0]],
        ],
        [
            'key' => 'pantry', 'door' => [5.75, -1.5], 'code' => 'B', 'name' => 'Pantry', 'theme' => 'Hangat · terrazzo & hijau botol',
            'floor' => 'terrazzo', 'x' => 8.5, 'z' => -4.75, 'width' => 11, 'depth' => 6.5,
            'description' => 'Lantai terrazzo, island walnut dengan 4 stool, backsplash hijau botol, kulkas stainless, sudut makan dengan bangku sage.',
            'spots' => [[5.9, -3.4, M_PI, 0.75], [6.9, -3.4, M_PI, 0.75], [7.9, -3.4, M_PI, 0.75], [12.1, -3.2, M_PI_2, 0.5], [12.1, -4.6, M_PI_2, 0.5]],
        ],
        [
            'key' => 'corridor', 'door' => null, 'code' => null, 'name' => 'Koridor', 'theme' => 'Sirkulasi',
            'floor' => 'polished', 'x' => 0, 'z' => -0.5, 'width' => 28, 'depth' => 2,
            'description' => 'Koridor tengah yang menghubungkan sayap utara dan selatan.',
            'spots' => [[-6, -0.5, null, 0], [0, -0.5, null, 0], [6, -0.5, null, 0]],
        ],
        [
            'key' => 'meeting', 'door' => [-4.75, 0.5], 'code' => 'C', 'name' => 'Ruang Meeting', 'theme' => 'Formal · walnut & navy',
            'floor' => 'carpet', 'x' => -8.25, 'z' => 4.25, 'width' => 11.5, 'depth' => 7.5,
            'description' => 'Karpet abu gelap, meja walnut 4,6 m untuk 9 orang, layar "Weekly Sync", lampu gantung kerucut, sirip kayu di fasad.',
            'spots' => [[-10.0, 3.3, 0, 0.5], [-9.0, 3.3, 0, 0.5], [-8.0, 3.3, 0, 0.5], [-7.0, 3.3, 0, 0.5], [-10.0, 5.1, M_PI, 0.5], [-9.0, 5.1, M_PI, 0.5], [-8.0, 5.1, M_PI, 0.5], [-7.0, 5.1, M_PI, 0.5], [-5.6, 4.2, -M_PI_2, 0.5]],
        ],
        [
            'key' => 'lobby', 'door' => [0.25, 0.5], 'code' => null, 'name' => 'Lobi', 'theme' => 'Penerimaan',
            'floor' => 'polished', 'x' => 0.25, 'z' => 4.25, 'width' => 5.5, 'depth' => 7.5,
            'description' => 'Lobi masuk dari teras selatan.',
            'spots' => [[0.2, 6.5, 0, 0], [-0.8, 5.2, M_PI_2, 0], [1.2, 5.2, -M_PI_2, 0]],
        ],
        [
            'key' => 'lounge', 'door' => [4.0, 0.5], 'code' => 'D', 'name' => 'Lounge Istirahat', 'theme' => 'Santai · sage & terracotta',
            'floor' => 'oak', 'x' => 8.5, 'z' => 4.25, 'width' => 11, 'depth' => 7.5,
            'description' => 'Sofa L sage, dua kursi terracotta, beanbag, rak buku, jendela besar ke taman timur. Dibatasi planter rendah dari lobi.',
            'spots' => [[7.4, 2.6, 0, 0.42], [8.6, 2.6, 0, 0.42], [9.25, 3.7, -M_PI_2, 0.42], [6.4, 4.1, M_PI_2, 0.45], [8.0, 5.6, M_PI, 0.45], [6.8, 6.4, M_PI, 0.3], [11.6, 6.4, M_PI_2, 0]],
        ],
    ],

    /*
     | Tim agent (papan Denah, "Posisi agent (default)").
     | spot = indeks di rooms.*.spots.
 | look = tampilan karakter: warna kulit, gaya & warna rambut, outfit sesuai role
 |        (blazer = PM, hoodie/flannel = backend, tee = frontend, polo + lanyard = QC),
 |        extras = aksesori (glasses, round_glasses, headphones, beard, stubble, watch,
 |        lanyard, clipboard, lashes).
     */
    'agents' => [
        ['slug' => 'peter', 'name' => 'Peter', 'role' => 'Project Manager',  'short_role' => 'PM',       'gender' => 'male',   'color' => '#7b5bd6', 'room' => 'work',   'spot' => 8, 'status' => 'working', 'task' => 'Update papan kanban sprint',
            'look' => [
            'skin' => '#e8b895', 'hair' => 'side_part', 'hair_color' => '#5a3a22', 'eyes' => '#3d6a8a',
            'outfit' => 'blazer', 'top' => '#26324a', 'shirt' => '#f4f1ea', 'accent' => '#7b5bd6',
            'pants' => '#4a4f58', 'shoes' => '#5b3a26', 'extras' => ['glasses'],
        ]],
        ['slug' => 'raul',  'name' => 'Raul',  'role' => 'Backend Developer', 'short_role' => 'Backend',  'gender' => 'male',   'color' => '#3c6fd1', 'room' => 'work',   'spot' => 0, 'status' => 'working', 'task' => 'Klaster meja A',
            'look' => [
            'skin' => '#b07a55', 'hair' => 'curly', 'hair_color' => '#1d1714', 'eyes' => '#2b1d14',
            'outfit' => 'hoodie', 'top' => '#3c6fd1', 'accent' => '#f1efea',
            'pants' => '#2f3e5c', 'shoes' => '#f0f0f0', 'extras' => ['headphones', 'beard'],
        ]],
        ['slug' => 'enzo',  'name' => 'Enzo',  'role' => 'Backend Developer', 'short_role' => 'Backend',  'gender' => 'male',   'color' => '#2f9e6b', 'room' => 'work',   'spot' => 1, 'status' => 'working', 'task' => 'Klaster meja A',
            'look' => [
            'skin' => '#d6a27c', 'hair' => 'buzz', 'hair_color' => '#2a2420', 'eyes' => '#4a3524',
            'outfit' => 'flannel', 'top' => '#2f9e6b', 'shirt' => '#22262b', 'accent' => '#1a5c3d',
            'pants' => '#3a4a66', 'shoes' => '#4a3626', 'extras' => ['stubble', 'watch'],
        ]],
        ['slug' => 'cafu',  'name' => 'Cafu',  'role' => 'Frontend Developer', 'short_role' => 'Frontend', 'gender' => 'male',   'color' => '#d9902f', 'room' => 'work',   'spot' => 4, 'status' => 'working', 'task' => 'Klaster meja B',
            'look' => [
            'skin' => '#8d5a3b', 'hair' => 'bun', 'hair_color' => '#14100e', 'eyes' => '#1f140d',
            'outfit' => 'tee', 'top' => '#d9902f', 'print' => '</>', 'accent' => '#1b1c1e',
            'pants' => '#c9b48f', 'shoes' => '#ffffff', 'extras' => ['round_glasses'],
        ]],
        ['slug' => 'natt',  'name' => 'Natt',  'role' => 'Quality Control',   'short_role' => 'QC',       'gender' => 'female', 'color' => '#d2557a', 'room' => 'pantry', 'spot' => 0, 'status' => 'break',   'task' => 'Coffee break',
            'look' => [
            'skin' => '#f0c9a8', 'hair' => 'ponytail', 'hair_color' => '#7a3b22', 'eyes' => '#4d6b3a',
            'outfit' => 'polo', 'top' => '#d2557a', 'accent' => '#ffffff',
            'pants' => '#2c2f36', 'shoes' => '#1c1e21', 'extras' => ['lanyard', 'clipboard', 'lashes'],
        ]],
    ],

    'statuses' => ['working', 'meeting', 'break', 'idle', 'offline', 'quota'],

    /*
     | Lanskap (papan Denah, "Lanskap"): kolam pantul barat daya, dek kayu
     | dengan lounger di tenggara, jalan setapak batu dengan bollard, bedeng
     | lavender & rumput hias di kedua sisi, pagar tanaman (hedge).
     */
    'landscape' => [
        'site' => ['width' => 56, 'depth' => 44],
        'terrace' => ['x' => 1, 'z' => 9, 'width' => 10, 'depth' => 2],
        'pool' => ['x' => -9.5, 'z' => 13.5, 'width' => 9, 'depth' => 5],
        'deck' => ['x' => 10, 'z' => 12.5, 'width' => 8, 'depth' => 5, 'loungers' => 3, 'umbrella' => true],
        'path' => ['x' => 1, 'from_z' => 10, 'to_z' => 21, 'width' => 2],
        'bollard_spacing' => 2.2,
        'beds' => [
            ['x' => -2.6, 'z' => 15.5, 'width' => 2, 'depth' => 10, 'plant' => 'lavender'],
            ['x' => 4.6,  'z' => 15.5, 'width' => 2, 'depth' => 10, 'plant' => 'grass'],
            ['x' => -16.5, 'z' => 0,   'width' => 2, 'depth' => 14, 'plant' => 'grass'],
            ['x' => 16.5,  'z' => 0,   'width' => 2, 'depth' => 14, 'plant' => 'lavender'],
        ],
        'hedge' => ['inset' => 1.2, 'height' => 1.1, 'gate_width' => 3],
        'trees' => [[-20, -14], [-8, -15], [6, -15], [19, -13], [-21, 6], [21, 4], [-17, 19], [18, 19]],
    ],

    'lighting' => [
        'interior_kelvin' => 2700,  // warm white 2700K
        'bollard_kelvin' => 3000,
        'pool_light' => '#7fd0e6',  // cyan lembut
        'day_sky' => '#bcd7ea',
        'night_sky' => '#0b0f1a',
    ],
];
