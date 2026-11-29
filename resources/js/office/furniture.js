import * as THREE from 'three';
import { box, cyl, screenTexture } from './helpers.js';

/**
 * Isi empat ruang sesuai papan "Empat ruang, empat karakter":
 *  01 Ruang Kerja  · 8 workstation dalam 2 klaster, dashboard sprint, kanban
 *  02 Pantry       · island walnut + top terrazzo, 4 stool, backsplash hijau botol, kulkas, bangku sage
 *  03 Meeting      · meja walnut 4,6 m, 9 kursi navy, layar "Weekly Sync", lampu gantung kerucut
 *  04 Lounge       · sofa L sage, 2 kursi terracotta, beanbag, meja kopi bundar, rak buku, planter
 */
export function buildFurniture(mats, floorY) {
    const group = new THREE.Group();
    const glow = [];      // material layar/lampu yang lebih terang di malam hari
    const interiorLights = []; // posisi lampu interior (dipakai pencahayaan malam)
    const blockers = [];       // penghalang untuk pathfinding (meja, island, sofa, ...)
    const block = (cx, cz, w, d) => blockers.push({ x1: cx - w / 2, z1: cz - d / 2, x2: cx + w / 2, z2: cz + d / 2 });
    const y = floorY;

    // ---------- komponen ----------
    const desk = (x, z, rot = 0) => {
        const g = new THREE.Group();
        g.add(box(1.2, 0.04, 0.7, mats.walnut, 0, 0.72, 0));
        for (const [lx, lz] of [[-0.56, -0.3], [0.56, -0.3], [-0.56, 0.3], [0.56, 0.3]]) {
            g.add(box(0.04, 0.72, 0.04, mats.steel, lx, 0, lz));
        }
        const mon = box(0.62, 0.38, 0.03, mats.screen, 0, 0.9, 0.18);
        g.add(mon);
        g.add(box(0.06, 0.14, 0.06, mats.steel, 0, 0.76, 0.2));
        g.add(box(0.42, 0.02, 0.14, mats.steel, 0, 0.76, -0.1)); // keyboard
        g.position.set(x, y, z);
        g.rotation.y = rot;
        return g;
    };

    const chair = (x, z, rot, mat) => {
        const g = new THREE.Group();
        g.add(box(0.46, 0.06, 0.46, mat, 0, 0.44, 0));
        g.add(box(0.46, 0.46, 0.06, mat, 0, 0.5, 0.2));
        g.add(cyl(0.03, 0.03, 0.44, mats.steel, 0, 0, 0, 8));
        g.add(cyl(0.24, 0.24, 0.03, mats.steel, 0, 0, 0, 16));
        g.position.set(x, y, z);
        g.rotation.y = rot;
        return g;
    };

    const plant = (x, z, s = 1) => {
        const g = new THREE.Group();
        g.add(cyl(0.18 * s, 0.14 * s, 0.4 * s, mats.concrete, 0, 0, 0, 14));
        const leaves = new THREE.Mesh(new THREE.IcosahedronGeometry(0.38 * s, 1), mats.leaf);
        leaves.position.y = 0.75 * s;
        leaves.castShadow = true;
        g.add(leaves);
        g.position.set(x, y, z);
        return g;
    };

    const pendant = (x, z, h = 2.4) => {
        const shade = new THREE.Mesh(new THREE.ConeGeometry(0.24, 0.3, 24, 1, true), mats.steel);
        shade.position.set(x, y + h, z);
        shade.material.side = THREE.DoubleSide;
        const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.07, 12, 8), mats.bulb);
        bulb.position.set(x, y + h - 0.12, z);
        const cord = cyl(0.005, 0.005, 3.0 - h - 0.15, mats.steel, x, y + h + 0.15, z, 4);
        group.add(shade, bulb, cord);
    };

    // =============== 01 · RUANG KERJA (x -14..3, z -8..-1.5) ===============
    for (const cx of [-9, -3]) {
        // klaster 2×2 berhadapan → 4 workstation per klaster, total 8
        for (const dx of [-0.6, 0.6]) {
            group.add(desk(cx + dx, -4.6, Math.PI));   // monitor di sisi utara
            group.add(desk(cx + dx, -5.4, 0));         // monitor di sisi selatan
            group.add(chair(cx + dx, -4.1, 0, mats.steel));
            group.add(chair(cx + dx, -5.9, Math.PI, mats.steel));
        }
        group.add(box(0.02, 0.35, 1.4, mats.glass, cx, y + 0.76, -5)); // sekat tengah
        block(cx, -5, 2.4, 1.5);
        pendant(cx, -5, 2.5);
        interiorLights.push([cx, 2.4, -5]);
    }

    // Dashboard sprint di dinding beton (menghadap ruang kerja)
    const sprintTex = screenTexture((ctx, w, h) => {
        ctx.fillStyle = '#0e1116';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#c79a6a';
        ctx.font = '600 44px Inter, sans-serif';
        ctx.fillText('SPRINT 14 · Romeverse', 48, 80);
        ctx.fillStyle = '#8a8f98';
        ctx.font = '28px Inter, sans-serif';
        ctx.fillText('Burndown · 5 agent aktif', 48, 124);
        const bars = [0.92, 0.84, 0.77, 0.64, 0.58, 0.47, 0.36, 0.3, 0.18];
        bars.forEach((v, i) => {
            ctx.fillStyle = i < 6 ? '#3c6fd1' : '#2f9e6b';
            ctx.fillRect(60 + i * 100, h - 60 - v * 320, 64, v * 320);
        });
    });
    const sprintMat = new THREE.MeshStandardMaterial({ map: sprintTex, emissive: '#ffffff', emissiveMap: sprintTex, emissiveIntensity: 0.55 });
    glow.push(sprintMat);
    const sprint = new THREE.Mesh(new THREE.PlaneGeometry(2.6, 1.46), sprintMat);
    sprint.position.set(-9, y + 1.35, -1.64);
    sprint.rotation.y = Math.PI; // menghadap utara (ke ruang kerja)
    group.add(sprint);
    group.add(box(0.08, 0.62, 0.08, mats.steel, -9, 0, -1.66)); // tiang
    block(-9, -1.66, 0.3, 0.2);

    // Papan kanban Peter
    const kanban = new THREE.Group();
    kanban.add(box(2.2, 1.2, 0.05, mats.white, 0, 0.7, 0));
    const lanes = [['#e0c58a', 4], ['#7fb0e6', 3], ['#9fd6b0', 2]];
    lanes.forEach(([c, n], li) => {
        const m = new THREE.MeshStandardMaterial({ color: c, roughness: 0.9 });
        for (let i = 0; i < n; i++) kanban.add(box(0.5, 0.18, 0.02, m, -0.7 + li * 0.7, 1.55 - i * 0.24, 0.035, { cast: false }));
    });
    kanban.add(box(0.05, 0.7, 0.05, mats.steel, -1, 0, 0));
    kanban.add(box(0.05, 0.7, 0.05, mats.steel, 1, 0, 0));
    kanban.position.set(0.8, y, -7.55);
    block(0.8, -7.55, 2.2, 0.2);
    group.add(kanban);

    group.add(plant(-13.3, -7.3, 1.2), plant(-13.3, -2.2), plant(2.4, -2.2));

    // =============== 02 · PANTRY (x 3..14, z -8..-1.5) ===============
    // island walnut + top terrazzo, 4 stool di sisi selatan
    group.add(box(3.2, 0.88, 0.9, mats.walnut, 7.4, y, -4.4));
    group.add(box(3.4, 0.05, 1.1, mats.terrazzo, 7.4, y + 0.88, -4.4));
    block(7.4, -4.4, 3.4, 1.1);
    for (const sx of [5.9, 6.9, 7.9, 8.9]) {
        group.add(cyl(0.2, 0.2, 0.05, mats.walnut, sx, y + 0.7, -3.4, 16));
        group.add(cyl(0.025, 0.025, 0.7, mats.steel, sx, y, -3.4, 6));
        group.add(cyl(0.18, 0.18, 0.02, mats.steel, sx, y, -3.4, 14));
    }
    // counter dapur sepanjang dinding utara + backsplash hijau botol
    group.add(box(7, 0.9, 0.65, mats.walnut, 7.6, y, -7.55));
    group.add(box(7, 0.04, 0.68, mats.terrazzo, 7.6, y + 0.9, -7.55));
    block(7.6, -7.55, 7, 0.7);
    const splash = box(7, 0.7, 0.04, mats.bottle, 7.6, y + 0.94, -7.86, { cast: false });
    group.add(splash);
    group.add(box(0.6, 0.35, 0.4, mats.steel, 6, y + 0.94, -7.6)); // mesin kopi
    // kulkas stainless
    group.add(box(0.85, 2.0, 0.75, mats.stainless, 12.6, y, -7.45));
    block(12.6, -7.45, 0.85, 0.75);
    // sudut makan: bangku sage di dinding timur + meja
    group.add(box(0.6, 0.45, 2.2, mats.sage, 13.45, y, -3.9));
    group.add(box(0.12, 0.5, 2.2, mats.sage, 13.72, y + 0.45, -3.9));
    group.add(box(0.8, 0.04, 1.7, mats.terrazzo, 12.8, y + 0.72, -3.9));
    group.add(cyl(0.05, 0.05, 0.72, mats.steel, 12.8, y, -3.9, 8));
    block(13.1, -3.9, 1.4, 2.2); // meja + bangku sage
    group.add(chair(12.1, -3.2, -Math.PI / 2, mats.walnut));
    group.add(chair(12.1, -4.6, -Math.PI / 2, mats.walnut));
    for (const px of [6.4, 8.4]) pendant(px, -4.4, 2.3);
    interiorLights.push([7.4, 2.4, -4.4]);
    group.add(plant(13.3, -2.1));

    // =============== 03 · RUANG MEETING (x -14..-2.5, z 0.5..8) ===============
    group.add(box(4.6, 0.06, 1.2, mats.walnut, -8.5, y + 0.72, 4.2));
    group.add(box(0.12, 0.72, 0.8, mats.walnut, -10.4, y, 4.2));
    group.add(box(0.12, 0.72, 0.8, mats.walnut, -6.6, y, 4.2));
    block(-8.5, 4.2, 4.6, 1.2);
    for (const cx of [-10, -9, -8, -7]) {
        group.add(chair(cx, 3.3, Math.PI, mats.navy));   // sisi utara menghadap selatan
        group.add(chair(cx, 5.1, 0, mats.navy));         // sisi selatan menghadap utara
    }
    group.add(chair(-5.6, 4.2, -Math.PI / 2 + Math.PI, mats.navy)); // kursi ke-9 di ujung timur
    // Layar presentasi "Weekly Sync" di dinding barat
    const syncTex = screenTexture((ctx, w, h) => {
        ctx.fillStyle = '#12151b';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#f3efe8';
        ctx.font = '700 86px "Space Grotesk", Inter, sans-serif';
        ctx.fillText('Weekly Sync', 64, 200);
        ctx.fillStyle = '#c79a6a';
        ctx.font = '36px Inter, sans-serif';
        ctx.fillText('Peter · Raul · Enzo · Cafu · Natt', 64, 270);
        ctx.fillStyle = '#8a8f98';
        ctx.font = '30px Inter, sans-serif';
        ['1. Status sprint', '2. Blocker backend', '3. QA checklist'].forEach((t, i) => ctx.fillText(t, 64, 360 + i * 52));
    });
    const syncMat = new THREE.MeshStandardMaterial({ map: syncTex, emissive: '#ffffff', emissiveMap: syncTex, emissiveIntensity: 0.55 });
    glow.push(syncMat);
    const sync = new THREE.Mesh(new THREE.PlaneGeometry(2.4, 1.35), syncMat);
    sync.position.set(-13.7, y + 1.3, 4.2);
    sync.rotation.y = Math.PI / 2;
    group.add(sync);
    group.add(box(0.5, 0.6, 1.6, mats.walnut, -13.55, y, 4.2)); // kredensa
    block(-13.55, 4.2, 0.5, 1.6);
    for (const px of [-9.8, -8.5, -7.2]) pendant(px, 4.2, 2.1);
    interiorLights.push([-8.5, 2.3, 4.2]);
    group.add(plant(-13.3, 7.3));

    // =============== LOBI (x -2.5..3, z 0.5..8) ===============
    group.add(box(2.4, 0.01, 1.4, mats.sage, 1, y, 7.0, { cast: false })); // keset
    group.add(box(1.8, 0.42, 0.5, mats.oak, 0.2, y, 2.0));                 // bangku tunggu
    block(0.2, 2.0, 1.8, 0.5);
    group.add(plant(-2.0, 1.1, 1.3));

    // =============== 04 · LOUNGE (x 3..14, z 0.5..8) ===============
    // planter rendah sebagai pembatas dari lobi
    group.add(box(0.5, 0.55, 5.6, mats.concrete, 3.25, y, 4.4));
    block(3.25, 4.4, 0.5, 5.6);
    for (let pz = 1.9; pz <= 6.9; pz += 0.7) {
        const l = new THREE.Mesh(new THREE.IcosahedronGeometry(0.28, 0), mats.leaf);
        l.position.set(3.25, y + 0.75, pz);
        l.castShadow = true;
        group.add(l);
    }
    // sofa L sage
    const sofa = new THREE.Group();
    sofa.add(box(3.4, 0.42, 0.9, mats.sage, 0, 0, 0));          // dudukan panjang
    sofa.add(box(3.4, 0.45, 0.22, mats.sage, 0, 0.42, -0.34));  // sandaran
    sofa.add(box(0.9, 0.42, 1.6, mats.sage, 1.25, 0, 1.25));    // kaki L
    sofa.add(box(0.22, 0.45, 2.5, mats.sage, 1.6, 0.42, 0.8));  // sandaran L
    sofa.position.set(8.0, y, 2.4);
    block(8.0, 2.15, 3.4, 0.5);  // sandaran sofa panjang
    block(9.7, 3.25, 0.3, 2.5);  // sandaran kaki L
    group.add(sofa);
    // meja kopi bundar
    group.add(cyl(0.55, 0.55, 0.04, mats.walnut, 8.0, y + 0.4, 4.0, 32));
    group.add(cyl(0.06, 0.2, 0.4, mats.steel, 8.0, y, 4.0, 12));
    block(8.0, 4.0, 1.0, 1.0);
    // dua kursi terracotta
    const armchair = (x, z, rot) => {
        const g = new THREE.Group();
        g.add(box(0.8, 0.4, 0.8, mats.terracotta, 0, 0.05, 0));
        g.add(box(0.8, 0.45, 0.16, mats.terracotta, 0, 0.45, 0.32));
        g.add(box(0.12, 0.25, 0.8, mats.terracotta, -0.34, 0.45, 0));
        g.add(box(0.12, 0.25, 0.8, mats.terracotta, 0.34, 0.45, 0));
        g.position.set(x, y, z);
        g.rotation.y = rot;
        return g;
    };
    group.add(armchair(6.4, 4.1, -Math.PI / 2));
    group.add(armchair(8.0, 5.6, 0));
    // beanbag
    const bean = new THREE.Mesh(new THREE.SphereGeometry(0.42, 20, 14), mats.terracotta);
    bean.scale.set(1, 0.6, 1);
    bean.position.set(6.8, y + 0.25, 6.4);
    bean.castShadow = true;
    group.add(bean);
    // rak buku di dinding koridor
    group.add(box(2.6, 1.9, 0.38, mats.walnut, 12.2, y, 0.82));
    block(12.2, 0.82, 2.6, 0.38);
    for (let s = 0; s < 4; s++) {
        for (let i = 0; i < 9; i++) {
            const bw = 0.08 + ((i * 7 + s * 3) % 5) * 0.02;
            group.add(box(bw, 0.3, 0.26, mats.book[(i + s) % 5], 11.1 + i * 0.26, y + 0.12 + s * 0.46, 0.92, { cast: false }));
        }
    }
    group.add(plant(13.3, 7.3, 1.2), plant(10.6, 1.4));
    pendant(8.0, 4.0, 2.2);
    interiorLights.push([8.6, 2.4, 4.0]);

    return { group, glow, interiorLights, blockers };
}
