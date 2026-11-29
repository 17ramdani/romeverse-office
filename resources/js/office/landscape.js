import * as THREE from 'three';
import { box, cyl, instanced, seeded } from './helpers.js';

/**
 * Lanskap (papan Denah → "Lanskap"):
 * kolam pantul barat daya, dek kayu + lounger di tenggara, jalan setapak
 * batu dengan bollard, bedeng lavender & rumput hias, pagar tanaman (hedge).
 */
export function buildLandscape(scene, mats) {
    const L = scene.landscape;
    const group = new THREE.Group();
    const bollardHeads = [];
    const rand = seeded(11);

    // Tanah & rumput
    const ground = new THREE.Mesh(new THREE.PlaneGeometry(L.site.width + 40, L.site.depth + 40), mats.grass);
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    group.add(ground);
    const lawn = new THREE.Mesh(new THREE.PlaneGeometry(L.site.width, L.site.depth), mats.lawn);
    lawn.rotation.x = -Math.PI / 2;
    lawn.position.y = 0.005;
    lawn.receiveShadow = true;
    group.add(lawn);

    // Teras di bawah kanopi
    const t = L.terrace;
    group.add(box(t.width, 0.12, t.depth, mats.deck, t.x, 0, t.z, { cast: false }));

    // Kolam pantul
    const p = L.pool;
    const c = 0.35; // lebar coping batu
    group.add(box(p.width + c * 2, 0.25, c, mats.stone, p.x, 0, p.z - p.depth / 2 - c / 2, { cast: false }));
    group.add(box(p.width + c * 2, 0.25, c, mats.stone, p.x, 0, p.z + p.depth / 2 + c / 2, { cast: false }));
    group.add(box(c, 0.25, p.depth, mats.stone, p.x - p.width / 2 - c / 2, 0, p.z, { cast: false }));
    group.add(box(c, 0.25, p.depth, mats.stone, p.x + p.width / 2 + c / 2, 0, p.z, { cast: false }));
    group.add(box(p.width, 0.18, p.depth, mats.water, p.x, 0, p.z, { cast: false }));

    // Dek kayu + lounger + payung
    const d = L.deck;
    for (let i = 0; i < Math.floor(d.depth / 0.25); i++) {
        group.add(box(d.width, 0.1, 0.22, mats.deck, d.x, 0, d.z - d.depth / 2 + 0.125 + i * 0.25, { cast: false }));
    }
    for (let i = 0; i < d.loungers; i++) {
        const lx = d.x - d.width / 2 + 1.4 + i * 1.6;
        const g = new THREE.Group();
        g.add(box(0.7, 0.08, 1.9, mats.walnut, 0, 0.3, 0));
        g.add(box(0.66, 0.06, 1.3, mats.fabric, 0, 0.38, 0.25));
        const back = box(0.66, 0.06, 0.7, mats.fabric, 0, 0, 0);
        back.rotation.x = -0.9;
        back.position.set(0, 0.62, -0.6);
        g.add(back);
        g.position.set(lx, 0.1, d.z + 0.3);
        group.add(g);
    }
    if (d.umbrella) {
        const ux = d.x + d.width / 2 - 1.2;
        group.add(cyl(0.04, 0.04, 2.3, mats.steel, ux, 0.1, d.z - 1, 8));
        const canopy = new THREE.Mesh(new THREE.ConeGeometry(1.5, 0.5, 8), mats.fabric);
        canopy.position.set(ux, 2.4, d.z - 1);
        canopy.castShadow = true;
        group.add(canopy);
    }

    // Jalan setapak batu + bollard di kedua sisi
    const path = L.path;
    for (let z = path.from_z + 0.4; z < path.to_z; z += 0.8) {
        group.add(box(path.width - 0.2, 0.05, 0.6, mats.stone, path.x, 0, z, { cast: false }));
    }
    for (let z = path.from_z + 1; z < path.to_z; z += L.bollard_spacing) {
        for (const side of [-1, 1]) {
            const bx = path.x + side * (path.width / 2 + 0.35);
            group.add(cyl(0.08, 0.08, 0.75, mats.steel, bx, 0, z, 10));
            const head = cyl(0.07, 0.07, 0.06, mats.bulb, bx, 0.62, z, 10);
            head.castShadow = false;
            group.add(head);
            bollardHeads.push(head);
        }
    }

    // Bedeng tanaman: lavender (ungu) & rumput hias (kuning hijau)
    const lavGeo = new THREE.ConeGeometry(0.12, 0.5, 6);
    lavGeo.translate(0, 0.25, 0);
    const grassGeo = new THREE.ConeGeometry(0.16, 0.7, 5);
    grassGeo.translate(0, 0.35, 0);
    for (const bed of L.beds) {
        group.add(box(bed.width, 0.08, bed.depth, mats.soil, bed.x, 0, bed.z, { cast: false }));
        const items = [];
        const n = Math.floor(bed.width * bed.depth * 4);
        for (let i = 0; i < n; i++) {
            items.push({
                x: bed.x + (rand() - 0.5) * (bed.width - 0.3),
                y: 0.08,
                z: bed.z + (rand() - 0.5) * (bed.depth - 0.3),
                ry: rand() * Math.PI,
                sy: 0.7 + rand() * 0.6,
            });
        }
        const lav = bed.plant === 'lavender';
        group.add(instanced(lav ? lavGeo : grassGeo, lav ? mats.lavender : mats.ornamental, items));
    }

    // Pagar tanaman keliling dengan bukaan gerbang di ujung jalan setapak
    const hw = L.site.width / 2 - L.hedge.inset;
    const hd = L.site.depth / 2 - L.hedge.inset;
    const h = L.hedge.height;
    const gate = L.hedge.gate_width / 2;
    group.add(box(hw * 2, h, 0.8, mats.hedge, 0, 0, -hd));
    group.add(box(0.8, h, hd * 2, mats.hedge, -hw, 0, 0));
    group.add(box(0.8, h, hd * 2, mats.hedge, hw, 0, 0));
    const leftLen = path.x - gate + hw;
    const rightLen = hw - (path.x + gate);
    group.add(box(leftLen, h, 0.8, mats.hedge, -hw + leftLen / 2, 0, hd));
    group.add(box(rightLen, h, 0.8, mats.hedge, hw - rightLen / 2, 0, hd));

    // Pohon peneduh
    for (const [x, z] of L.trees) {
        const s = 0.8 + rand() * 0.5;
        group.add(cyl(0.15 * s, 0.22 * s, 2.4 * s, mats.trunk, x, 0, z, 8));
        for (let k = 0; k < 3; k++) {
            const crown = new THREE.Mesh(new THREE.IcosahedronGeometry((1.5 - k * 0.3) * s, 1), mats.leaf);
            crown.position.set(x + (rand() - 0.5) * 0.6, (2.6 + k * 0.9) * s, z + (rand() - 0.5) * 0.6);
            crown.castShadow = true;
            group.add(crown);
        }
    }

    return { group, bollardHeads, poolCenter: [p.x, 0.4, p.z], pathCenter: [path.x, 1, (path.from_z + path.to_z) / 2] };
}
