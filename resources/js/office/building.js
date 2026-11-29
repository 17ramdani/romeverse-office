import * as THREE from 'three';
import { box, cyl, instanced, wall } from './helpers.js';

const SLAB = 0.15; // tinggi pelat lantai di atas tanah

/**
 * Paviliun satu lantai 28 × 16 m: dinding kaca penuh, inti beton ekspos,
 * dinding sirip walnut, atap datar kantilever dengan plafon kayu.
 *
 * Mengembalikan:
 *  - group  : semua mesh bangunan
 *  - tall   : mesh yang tingginya ikut mode potongan/utuh (scale.y)
 *  - roof   : group atap (disembunyikan saat mode potongan)
 *  - bulbs  : material lampu yang menyala saat malam
 */
export function buildBuilding(scene, mats) {
    const { building: b, rooms } = scene;
    const group = new THREE.Group();
    const tall = [];
    const blockers = []; // persegi penghalang untuk pathfinding agent
    const W = b.width / 2;
    const D = b.depth / 2;

    // Pelat lantai beton
    group.add(box(b.width + 0.4, SLAB, b.depth + 0.4, mats.concrete, 0, 0, 0, { cast: false }));

    // Lantai per ruang, materialnya dari database (rooms.floor)
    for (const r of rooms) {
        const mat = mats[r.floor] ?? mats.polished;
        const floor = box(r.width - 0.02, 0.02, r.depth - 0.02, mat, r.x, SLAB, r.z, { cast: false });
        floor.userData.room = r.key;
        group.add(floor);
    }

    const wallY = SLAB + 0.02;

    // --- Fasad kaca keliling + kusen baja --------------------------------
    const glassT = 0.03;
    const addGlassRun = (x1, x2, z, alongX = true) => {
        const len = Math.abs(x2 - x1);
        const mid = (x1 + x2) / 2;
        const pane = alongX
            ? wall(len, glassT, mats.glass, mid, z, tall, wallY)
            : wall(glassT, len, mats.glass, z, mid, tall, wallY);
        pane.castShadow = false;
        group.add(pane);
        // kusen vertikal tiap ±2 m
        const n = Math.max(1, Math.round(len / 2));
        for (let i = 0; i <= n; i++) {
            const t = x1 + ((x2 - x1) * i) / n;
            const m = alongX
                ? wall(0.07, 0.07, mats.steel, t, z, tall, wallY)
                : wall(0.07, 0.07, mats.steel, z, t, tall, wallY);
            group.add(m);
        }
    };

    addGlassRun(-W, W, -D);                 // utara
    addGlassRun(-W, -0.5, D);               // selatan, kiri pintu
    addGlassRun(2.5, W, D);                 // selatan, kanan pintu
    addGlassRun(-D, D, -W, false);          // barat
    addGlassRun(-D, D, W, false);           // timur

    // Kusen pintu masuk (ambang atas baja hanya terlihat di mode utuh)
    group.add(wall(0.12, 0.12, mats.steel, -0.5, D, tall, wallY));
    group.add(wall(0.12, 0.12, mats.steel, 2.5, D, tall, wallY));

    // --- Dinding inti beton ekspos (koridor tengah) ----------------------
    const concreteRun = (x1, x2, z) => {
        group.add(wall(x2 - x1, 0.2, mats.concrete, (x1 + x2) / 2, z, tall, wallY));
        blockers.push({ x1, z1: z - 0.1, x2, z2: z + 0.1 });
    };
    // z = -1.5 : batas Ruang Kerja / Pantry dengan koridor (pintu di -6.5..-5 dan 5..6.5)
    concreteRun(-W, -6.5, -1.5);
    concreteRun(-5, 5, -1.5);
    concreteRun(6.5, W, -1.5);
    // z = 0.5 : batas koridor dengan Meeting (pintu -5.5..-4) & Lounge (lobi terbuka)
    concreteRun(-W, -5.5, 0.5);
    concreteRun(-4, -2.5, 0.5);
    concreteRun(5, W, 0.5);

    // --- Dinding sirip walnut: Ruang Kerja | Pantry (x = 3) -------------
    const finGeo = new THREE.BoxGeometry(0.06, 1, 0.12);
    finGeo.translate(0, 0.5, 0);
    const fins = [];
    for (let z = -D + 0.15; z < -1.6; z += 0.18) fins.push({ x: 3, y: wallY, z });
    const finWall = instanced(finGeo, mats.walnut, fins);
    finWall.userData.heightScaled = true;
    tall.push(finWall);
    group.add(finWall);
    group.add(box(0.12, 0.08, 6.5, mats.walnut, 3, wallY, -4.75)); // rel bawah
    blockers.push({ x1: 2.94, z1: -D, x2: 3.06, z2: -1.6 });

    // --- Partisi kaca Meeting | Lobi (x = -2.5) --------------------------
    const partition = wall(glassT, 7.3, mats.glass, -2.5, 4.25, tall, wallY);
    partition.castShadow = false;
    group.add(partition);
    for (const z of [0.6, 2.4, 4.25, 6.1, 7.9]) group.add(wall(0.06, 0.06, mats.steel, -2.5, z, tall, wallY));
    blockers.push({ x1: -2.53, z1: 0.5, x2: -2.47, z2: D });

    // --- Sirip kayu vertikal di fasad selatan ruang meeting -------------
    const facadeFins = [];
    for (let x = -W + 0.3; x < -2.8; x += 0.35) facadeFins.push({ x, y: SLAB, z: D + 0.35 });
    const finGeo2 = new THREE.BoxGeometry(0.08, 1, 0.3);
    finGeo2.translate(0, 0.5, 0);
    const facade = instanced(finGeo2, mats.walnut, facadeFins);
    facade.userData.heightScaled = true;
    tall.push(facade);
    group.add(facade);

    // --- Atap datar kantilever + plafon kayu ----------------------------
    const roof = new THREE.Group();
    const o = b.roof_overhang;
    const roofY = SLAB + b.wall_height;
    roof.add(box(b.width + o * 2, b.roof_thickness, b.depth + o * 2, mats.roof, 0, roofY, 0));
    const ceiling = box(b.width + o * 2 - 0.1, 0.02, b.depth + o * 2 - 0.1, mats.oak, 0, roofY - 0.02, 0, { cast: false });
    roof.add(ceiling);
    // Kolom baja ramping di tepi kanopi selatan
    for (let x = -W - o + 0.4; x <= W + o - 0.3; x += 4) {
        roof.add(cyl(0.06, 0.06, b.wall_height, mats.steel, x, SLAB, D + o - 0.3, 10));
    }
    // Downlight kanopi
    const bulbs = [];
    for (let x = -12; x <= 12; x += 3) {
        const d = cyl(0.12, 0.12, 0.03, mats.bulb, x, roofY - 0.05, D + 1, 16);
        d.castShadow = false;
        roof.add(d);
        bulbs.push(d);
    }
    group.add(roof);

    return { group, tall, roof, bulbs, blockers, floorY: SLAB + 0.02 };
}

/** Terapkan mode tinggi dinding: potongan 1,15 m atau utuh. */
export function setWallMode(buildingParts, scene, mode) {
    const h = mode === 'full' ? scene.building.wall_height - 0.02 : scene.building.cutaway_height;
    for (const m of buildingParts.tall) m.scale.y = h;
    buildingParts.roof.visible = mode === 'full';
}
