import * as THREE from 'three';

/**
 * Pembuat karakter agent.
 *
 * Tubuh dibuat sebagai "rig" sederhana: setiap sendi adalah Group yang bisa
 * diputar, jadi agent bisa berjalan (kaki & tangan berayun), duduk (paha
 * horizontal, lutut ditekuk) dan mengetik (siku ditekuk ke meja).
 *
 *   root
 *    └ pelvis (tinggi pinggul)
 *        ├ hipL/hipR → kneeL/kneeR → sepatu
 *        └ torso → neck → head (wajah, rambut, aksesori)
 *                └ shoulderL/R → elbowL/R → tangan
 *
 * Semua ukuran meter. Arah depan karakter = +z.
 */

export const BODY = {
    thigh: 0.43,
    shin: 0.43,
    foot: 0.07,
    get hipHeight() {
        return this.thigh + this.shin + this.foot; // ±0,93 m
    },
};

const HEAD_R = 0.125;

const matCache = new Map();
function mat(color, opts = {}) {
    const key = color + JSON.stringify(opts);
    if (!matCache.has(key)) matCache.set(key, new THREE.MeshStandardMaterial({ color, roughness: 0.75, ...opts }));
    return matCache.get(key);
}

function mesh(geo, material, x = 0, y = 0, z = 0) {
    const m = new THREE.Mesh(geo, material);
    m.position.set(x, y, z);
    m.castShadow = true;
    return m;
}

/** Kapsul vertikal yang menggantung dari titik sendi ke bawah sepanjang `len`. */
function limb(radius, len, material) {
    const m = mesh(new THREE.CapsuleGeometry(radius, Math.max(0.01, len - radius * 2), 6, 12), material);
    m.position.y = -len / 2;
    return m;
}

function canvasTexture(w, h, draw) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    draw(c.getContext('2d'), w, h);
    const t = new THREE.CanvasTexture(c);
    t.colorSpace = THREE.SRGBColorSpace;
    return t;
}

function plaid(base, line) {
    const tex = canvasTexture(128, 128, (ctx, w, h) => {
        ctx.fillStyle = base;
        ctx.fillRect(0, 0, w, h);
        ctx.globalAlpha = 0.55;
        ctx.fillStyle = line;
        for (let i = 0; i < w; i += 32) {
            ctx.fillRect(i, 0, 10, h);
            ctx.fillRect(0, i, w, 10);
        }
        ctx.globalAlpha = 0.35;
        ctx.fillStyle = '#ffffff';
        for (let i = 16; i < w; i += 32) {
            ctx.fillRect(i, 0, 2, h);
            ctx.fillRect(0, i, w, 2);
        }
    });
    tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(2, 2);
    return new THREE.MeshStandardMaterial({ map: tex, roughness: 0.9 });
}

// ---------------------------------------------------------------- wajah
function buildFace(head, look, female) {
    const skin = mat(look.skin);
    const hairMat = mat(look.hair_color);
    const zf = HEAD_R * 0.9;

    // mata: putih + iris + pupil
    for (const s of [-1, 1]) {
        const eye = mesh(new THREE.SphereGeometry(0.021, 14, 10), mat('#fbfaf7', { roughness: 0.3 }), s * 0.044, 0.012, zf);
        eye.scale.set(1, 0.85, 0.6);
        const iris = mesh(new THREE.SphereGeometry(0.0125, 12, 8), mat(look.eyes ?? '#3a2a1e', { roughness: 0.2 }), s * 0.044, 0.011, zf + 0.011);
        const pupil = mesh(new THREE.SphereGeometry(0.006, 8, 6), mat('#0b0b0c', { roughness: 0.1 }), s * 0.044, 0.011, zf + 0.019);
        const shine = mesh(new THREE.SphereGeometry(0.0028, 6, 4), mat('#ffffff', { emissive: '#ffffff', emissiveIntensity: 0.6 }), s * 0.044 + 0.004, 0.016, zf + 0.022);
        head.add(eye, iris, pupil, shine);

        // alis
        const brow = mesh(new THREE.BoxGeometry(0.046, 0.011, 0.012), hairMat, s * 0.045, 0.055, zf + 0.004);
        brow.rotation.z = s * (female ? -0.12 : -0.06);
        head.add(brow);

        // bulu mata (karakter perempuan)
        if (female && (look.extras ?? []).includes('lashes')) {
            const lash = mesh(new THREE.BoxGeometry(0.04, 0.006, 0.006), mat('#151012'), s * 0.044, 0.03, zf + 0.012);
            lash.rotation.z = s * -0.15;
            head.add(lash);
        }

        // telinga
        const ear = mesh(new THREE.SphereGeometry(0.03, 10, 8), skin, s * (HEAD_R + 0.002), 0.0, 0.0);
        ear.scale.set(0.45, 1, 0.8);
        head.add(ear);
    }

    // hidung
    const nose = mesh(new THREE.SphereGeometry(0.019, 10, 8), mat(shade(look.skin, -0.06)), 0, -0.018, HEAD_R * 0.98);
    nose.scale.set(0.9, 1.1, 1.2);
    head.add(nose);

    // mulut: busur senyum
    const mouth = mesh(new THREE.TorusGeometry(0.028, 0.0055, 6, 16, Math.PI), mat(female ? '#b5485c' : '#8e4a3e'), 0, -0.052, HEAD_R * 0.93);
    mouth.rotation.z = Math.PI;
    head.add(mouth);

    // pipi merona tipis
    if (female) {
        for (const s of [-1, 1]) {
            const blush = mesh(new THREE.CircleGeometry(0.018, 12), mat('#e79a9a', { transparent: true, opacity: 0.45 }), s * 0.07, -0.025, HEAD_R * 0.86);
            blush.rotation.y = s * 0.55;
            head.add(blush);
        }
    }
}

// ---------------------------------------------------------------- rambut
function cap(r, color, { front = 0.55, tilt = -0.35 } = {}) {
    const m = mesh(new THREE.SphereGeometry(r, 28, 18, 0, Math.PI * 2, 0, Math.PI * front), mat(color, { roughness: 0.9 }));
    m.rotation.x = tilt; // condong ke belakang: garis rambut di dahi, menutup belakang kepala
    m.scale.y = 1.12;   // ikuti bentuk kepala yang sedikit lonjong
    return m;
}

function buildHair(head, look) {
    const c = look.hair_color;
    const hm = mat(c, { roughness: 0.9 });
    const g = new THREE.Group();

    switch (look.hair) {
        case 'side_part': {
            // Peter: belah samping rapi + jambul
            g.add(cap(HEAD_R * 1.07, c, { front: 0.52, tilt: -0.3 }));
            const quiff = mesh(new THREE.SphereGeometry(0.07, 16, 12), hm, -0.025, 0.115, 0.045);
            quiff.scale.set(1.55, 0.55, 1.05);
            quiff.rotation.z = 0.12;
            const side = mesh(new THREE.SphereGeometry(0.06, 12, 10), hm, 0.075, 0.08, 0.02);
            side.scale.set(0.8, 0.6, 1.3);
            g.add(quiff, side);
            break;
        }
        case 'curly': {
            // Raul: rambut keriting bervolume
            g.add(cap(HEAD_R * 1.06, c, { front: 0.55, tilt: -0.4 }));
            const curl = new THREE.SphereGeometry(0.042, 10, 8);
            for (let i = 0; i < 34; i++) {
                const th = (i / 34) * Math.PI * 2 * 3.1;
                const ph = 0.15 + (i / 34) * 1.15;
                const r = HEAD_R * 1.1;
                const x = Math.sin(ph) * Math.cos(th) * r;
                const z = Math.sin(ph) * Math.sin(th) * r - 0.02;
                const y = Math.cos(ph) * r + 0.02;
                if (z > 0.07 && y < 0.07) continue; // jangan menutup wajah
                g.add(mesh(curl, hm, x, y, z));
            }
            break;
        }
        case 'buzz': {
            // Enzo: cepak
            g.add(cap(HEAD_R * 1.03, c, { front: 0.5, tilt: -0.3 }));
            break;
        }
        case 'bun': {
            // Cafu: undercut + man bun
            g.add(cap(HEAD_R * 1.025, shade(c, 0.1), { front: 0.56, tilt: -0.3 })); // sisi tipis
            const top = mesh(new THREE.SphereGeometry(HEAD_R * 1.07, 20, 12, 0, Math.PI * 2, 0, Math.PI * 0.32), hm, 0, 0.012, -0.01);
            top.rotation.x = -0.25;
            top.scale.y = 1.12;
            const bun = mesh(new THREE.SphereGeometry(0.055, 14, 12), hm, 0, 0.165, -0.06);
            const tie = mesh(new THREE.TorusGeometry(0.03, 0.009, 6, 14), mat('#c79a6a'), 0, 0.137, -0.05);
            tie.rotation.x = Math.PI / 2 - 0.5;
            g.add(top, bun, tie);
            break;
        }
        case 'ponytail': {
            // Natt: kuncir kuda + poni samping
            g.add(cap(HEAD_R * 1.07, c, { front: 0.6, tilt: -0.28 }));
            const bangs = mesh(new THREE.SphereGeometry(0.075, 16, 10), hm, 0.03, 0.085, 0.07);
            bangs.scale.set(1.4, 0.55, 0.75);
            bangs.rotation.z = -0.35;
            const tie = mesh(new THREE.TorusGeometry(0.03, 0.01, 6, 14), mat('#d2557a'), 0, 0.07, -0.13);
            tie.rotation.x = 0.9;
            const tail = mesh(new THREE.CapsuleGeometry(0.042, 0.2, 6, 12), hm, 0, -0.06, -0.17);
            tail.rotation.x = 0.35;
            tail.scale.set(1, 1, 0.8);
            const tip = mesh(new THREE.SphereGeometry(0.03, 10, 8), hm, 0, -0.19, -0.2);
            g.add(bangs, tie, tail, tip);
            break;
        }
        default:
            g.add(cap(HEAD_R * 1.06, c));
    }

    const extras = look.extras ?? [];
    if (extras.includes('beard') || extras.includes('stubble')) {
        const beard = extras.includes('beard');
        const b = mesh(
            new THREE.SphereGeometry(HEAD_R * (beard ? 1.05 : 1.012), 24, 12, 0, Math.PI, Math.PI * 0.52, Math.PI * 0.33),
            mat(beard ? c : shade(look.skin, -0.18), { roughness: 1, transparent: !beard, opacity: beard ? 1 : 0.55 }),
        );
        g.add(b);
        if (beard) {
            const mustache = mesh(new THREE.BoxGeometry(0.07, 0.014, 0.02), hm, 0, -0.035, HEAD_R * 0.97);
            g.add(mustache);
        }
    }

    head.add(g);
}

// ---------------------------------------------------------------- aksesori kepala
function buildHeadExtras(head, look) {
    const extras = look.extras ?? [];
    const frame = mat('#1c1e21', { metalness: 0.4, roughness: 0.4 });
    const lens = mat('#cfe3ee', { transparent: true, opacity: 0.25, roughness: 0.05 });

    if (extras.includes('glasses') || extras.includes('round_glasses')) {
        const round = extras.includes('round_glasses');
        for (const s of [-1, 1]) {
            const rim = round
                ? mesh(new THREE.TorusGeometry(0.03, 0.0045, 8, 20), round ? mat('#b08a4a', { metalness: 0.7, roughness: 0.3 }) : frame, s * 0.046, 0.012, HEAD_R * 1.04)
                : mesh(new THREE.TorusGeometry(0.03, 0.0055, 4, 4), frame, s * 0.046, 0.012, HEAD_R * 1.04);
            if (!round) {
                rim.rotation.z = Math.PI / 4;
                rim.scale.set(1.25, 0.85, 1);
            }
            const glass = mesh(new THREE.CircleGeometry(0.028, 16), lens, s * 0.046, 0.012, HEAD_R * 1.035);
            const temple = mesh(new THREE.BoxGeometry(0.006, 0.006, 0.12), frame, s * 0.075, 0.016, HEAD_R * 0.55);
            head.add(rim, glass, temple);
        }
        head.add(mesh(new THREE.BoxGeometry(0.03, 0.005, 0.005), frame, 0, 0.02, HEAD_R * 1.05));
    }
}

// ---------------------------------------------------------------- pakaian
function buildTorso(torso, neckY, look, female) {
    const top = look.outfit === 'flannel' ? plaid(look.top, look.accent ?? '#1a1a1a') : mat(look.top);
    const zf = 0.103; // permukaan depan dada
    const skin = mat(look.skin);

    // badan (sedikit pipih ke depan-belakang)
    const body = mesh(new THREE.CapsuleGeometry(0.16, 0.3, 8, 18), top, 0, 0.3, 0);
    body.scale.set(female ? 0.96 : 1.06, 1, 0.64);
    torso.add(body);

    const extras = look.extras ?? [];
    switch (look.outfit) {
        case 'blazer': {
            // PM: blazer navy, kemeja putih, dasi warna agent
            const shirt = mat(look.shirt ?? '#f4f1ea');
            const v = new THREE.Shape();
            v.moveTo(-0.065, 0.24);
            v.lineTo(0.065, 0.24);
            v.lineTo(0, 0.02);
            v.closePath();
            const vee = mesh(new THREE.ShapeGeometry(v), shirt, 0, 0.27, zf + 0.004);
            const tie = mesh(new THREE.BoxGeometry(0.036, 0.19, 0.008), mat(look.accent), 0, 0.37, zf + 0.009);
            const knot = mesh(new THREE.BoxGeometry(0.03, 0.03, 0.014), mat(shade(look.accent, -0.1)), 0, 0.485, zf + 0.008);
            torso.add(vee, tie, knot);
            for (const s of [-1, 1]) {
                const collar = mesh(new THREE.BoxGeometry(0.05, 0.035, 0.03), shirt, s * 0.04, neckY - 0.03, 0.06);
                collar.rotation.z = s * 0.5;
                const lapel = mesh(new THREE.BoxGeometry(0.035, 0.18, 0.01), mat(shade(look.top, -0.05)), s * 0.06, 0.4, zf + 0.006);
                lapel.rotation.z = s * -0.32;
                torso.add(collar, lapel);
            }
            for (const by of [0.22, 0.13]) torso.add(mesh(new THREE.SphereGeometry(0.009, 8, 6), mat('#111214'), 0, by, zf + 0.004));
            // saku dada + pocket square
            torso.add(mesh(new THREE.BoxGeometry(0.05, 0.015, 0.01), mat(look.accent), -0.075, 0.43, zf + 0.002));
            break;
        }
        case 'hoodie': {
            // Backend: hoodie, kantong depan, tali, tudung
            const dark = mat(shade(look.top, -0.12));
            torso.add(mesh(new THREE.BoxGeometry(0.2, 0.09, 0.02), dark, 0, 0.14, zf - 0.002));
            const hood = mesh(new THREE.TorusGeometry(0.08, 0.03, 10, 20, Math.PI * 1.4), mat(shade(look.top, -0.04)), 0, neckY - 0.05, -0.04);
            hood.rotation.set(Math.PI / 2 - 0.35, 0, Math.PI * 0.8);
            hood.scale.set(1.15, 1, 0.9);
            torso.add(hood);
            for (const s of [-1, 1]) {
                torso.add(mesh(new THREE.CylinderGeometry(0.004, 0.004, 0.12, 6), mat(look.accent ?? '#ffffff'), s * 0.03, 0.44, zf + 0.004));
            }
            break;
        }
        case 'flannel': {
            // Backend: kemeja flanel terbuka di atas kaos gelap
            const tee = mesh(new THREE.BoxGeometry(0.11, 0.46, 0.02), mat(look.shirt ?? '#22262b'), 0, 0.27, zf - 0.004);
            torso.add(tee);
            for (const s of [-1, 1]) {
                const collar = mesh(new THREE.BoxGeometry(0.06, 0.03, 0.04), top, s * 0.055, neckY - 0.035, 0.055);
                collar.rotation.z = s * 0.6;
                torso.add(collar);
            }
            break;
        }
        case 'tee': {
            // Frontend: kaos dengan print "</>"
            const print = canvasTexture(256, 160, (ctx, w, h) => {
                ctx.clearRect(0, 0, w, h);
                ctx.fillStyle = look.accent ?? '#1b1c1e';
                ctx.font = '700 96px "Space Grotesk", monospace';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(look.print ?? '</>', w / 2, h / 2 + 6);
            });
            const plane = mesh(new THREE.PlaneGeometry(0.15, 0.094), new THREE.MeshStandardMaterial({ map: print, transparent: true, roughness: 0.9 }), 0, 0.33, zf + 0.004);
            plane.castShadow = false;
            const neck = mesh(new THREE.TorusGeometry(0.055, 0.01, 6, 18), mat(shade(look.top, -0.1)), 0, neckY - 0.045, 0.015);
            neck.rotation.x = Math.PI / 2 - 0.3;
            torso.add(plane, neck);
            break;
        }
        case 'polo': {
            // QC: polo dengan kerah + kancing
            for (const s of [-1, 1]) {
                const collar = mesh(new THREE.BoxGeometry(0.06, 0.028, 0.045), mat('#f6f2ee'), s * 0.045, neckY - 0.04, 0.05);
                collar.rotation.z = s * 0.45;
                torso.add(collar);
            }
            torso.add(mesh(new THREE.BoxGeometry(0.022, 0.1, 0.01), mat(shade(look.top, -0.08)), 0, 0.47, zf + 0.002));
            for (const by of [0.49, 0.44]) torso.add(mesh(new THREE.SphereGeometry(0.006, 8, 6), mat('#ffffff'), 0, by, zf + 0.008));
            break;
        }
    }

    // ID card QC
    if (extras.includes('lanyard')) {
        const strap = mat('#2b3a55');
        for (const s of [-1, 1]) {
            const st = mesh(new THREE.BoxGeometry(0.012, 0.2, 0.004), strap, s * 0.04, 0.42, zf + 0.012);
            st.rotation.z = s * 0.28;
            torso.add(st);
        }
        const card = mesh(new THREE.BoxGeometry(0.06, 0.085, 0.006), mat('#ffffff'), 0, 0.27, zf + 0.014);
        const stripe = mesh(new THREE.BoxGeometry(0.06, 0.02, 0.007), mat(look.top), 0, 0.3, zf + 0.015);
        torso.add(card, stripe);
    }

    // leher
    torso.add(mesh(new THREE.CylinderGeometry(0.048, 0.055, 0.1, 14), skin, 0, neckY, 0));
    return top;
}

// ---------------------------------------------------------------- lengan & kaki
function buildArm(side, look, topMat) {
    const shoulder = new THREE.Group();
    const elbow = new THREE.Group();
    const skin = mat(look.skin);
    const shortSleeve = look.outfit === 'tee' || look.outfit === 'polo';
    const upper = 0.29;
    const fore = 0.27;

    shoulder.add(mesh(new THREE.SphereGeometry(0.068, 14, 10), topMat, 0, -0.01, 0)); // bahu
    if (shortSleeve) {
        shoulder.add(mesh(new THREE.CapsuleGeometry(0.06, 0.06, 6, 12), topMat, 0, -0.07, 0));
        shoulder.add(limb(0.045, upper, skin));
    } else {
        shoulder.add(limb(0.054, upper, topMat));
    }

    elbow.position.y = -upper;
    shoulder.add(elbow);
    const rolledOrShort = shortSleeve || look.outfit === 'flannel';
    elbow.add(mesh(new THREE.SphereGeometry(rolledOrShort ? 0.044 : 0.052, 12, 8), rolledOrShort ? skin : topMat)); // siku

    const rolled = look.outfit === 'flannel';
    if (shortSleeve || rolled) {
        elbow.add(limb(0.042, fore, skin));
        if (rolled) elbow.add(mesh(new THREE.CylinderGeometry(0.052, 0.052, 0.05, 12), topMat, 0, -0.02, 0));
    } else {
        elbow.add(limb(0.048, fore - 0.04, topMat));
        // manset kemeja putih di balik blazer
        if (look.outfit === 'blazer') elbow.add(mesh(new THREE.CylinderGeometry(0.046, 0.046, 0.03, 12), mat(look.shirt ?? '#f4f1ea'), 0, -fore + 0.05, 0));
    }

    const hand = mesh(new THREE.SphereGeometry(0.046, 12, 10), skin, 0, -fore - 0.02, 0.005);
    hand.scale.set(0.85, 1.1, 0.7);
    elbow.add(hand);

    const extras = look.extras ?? [];
    if (side === 'L' && extras.includes('watch')) {
        const watch = mesh(new THREE.CylinderGeometry(0.046, 0.046, 0.025, 14), mat('#1c1e21', { metalness: 0.5 }), 0, -fore + 0.04, 0);
        const face = mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.006, 12), mat('#c9ccd0', { metalness: 0.8 }), 0, -fore + 0.04, 0.046);
        face.rotation.x = Math.PI / 2;
        elbow.add(watch, face);
    }
    if (side === 'L' && extras.includes('clipboard')) {
        const board = new THREE.Group();
        board.add(mesh(new THREE.BoxGeometry(0.2, 0.27, 0.012), mat('#8a6a48')));
        board.add(mesh(new THREE.BoxGeometry(0.17, 0.22, 0.004), mat('#fbfaf7'), 0, -0.015, 0.008));
        board.add(mesh(new THREE.BoxGeometry(0.07, 0.025, 0.02), mat('#9aa0a8', { metalness: 0.7 }), 0, 0.13, 0.008));
        for (let i = 0; i < 4; i++) board.add(mesh(new THREE.BoxGeometry(0.12, 0.008, 0.002), mat(i === 0 ? '#2f9e6b' : '#c7c2b8'), 0.01, 0.05 - i * 0.04, 0.011));
        board.position.set(0.06, -fore - 0.04, 0.09);
        board.rotation.set(-1.2, 0, 0.15);
        elbow.add(board);
    }

    return { shoulder, elbow };
}

function buildLeg(look) {
    const hip = new THREE.Group();
    const knee = new THREE.Group();
    const pants = mat(look.pants);
    hip.add(limb(0.072, BODY.thigh, pants));
    knee.position.y = -BODY.thigh;
    hip.add(knee);
    knee.add(mesh(new THREE.SphereGeometry(0.064, 12, 10), pants)); // lutut
    knee.add(limb(0.058, BODY.shin, pants));
    const shoe = mesh(new THREE.BoxGeometry(0.105, BODY.foot, 0.24), mat(look.shoes), 0, -BODY.shin - BODY.foot / 2, 0.045);
    const sole = mesh(new THREE.BoxGeometry(0.108, 0.018, 0.245), mat(shade(look.shoes, -0.25)), 0, -BODY.shin - BODY.foot + 0.009, 0.045);
    knee.add(shoe, sole);
    return { hip, knee };
}

// ---------------------------------------------------------------- headphone
function buildNeckExtras(torso, neckY, look) {
    if (!(look.extras ?? []).includes('headphones')) return;
    const dark = mat('#1c1e21', { roughness: 0.5 });
    const band = mesh(new THREE.TorusGeometry(0.11, 0.013, 8, 24, Math.PI * 1.25), dark, 0, neckY - 0.04, -0.01);
    band.rotation.set(Math.PI / 2 + 0.25, 0, Math.PI * 0.125 + Math.PI);
    torso.add(band);
    for (const s of [-1, 1]) {
        const cup = mesh(new THREE.CylinderGeometry(0.042, 0.042, 0.03, 16), dark, s * 0.095, neckY - 0.06, 0.06);
        cup.rotation.set(0.4, 0, Math.PI / 2 + s * 0.35);
        const pad = mesh(new THREE.CylinderGeometry(0.03, 0.03, 0.006, 12), mat(look.top), s * 0.075, neckY - 0.055, 0.066);
        pad.rotation.copy(cup.rotation);
        torso.add(cup, pad);
    }
}

// ================================================================ publik
export function buildCharacter(data) {
    const look = data.look ?? defaultLook(data);
    const female = data.gender === 'female';

    const root = new THREE.Group();
    const pelvis = new THREE.Group();
    pelvis.position.y = BODY.hipHeight;
    root.add(pelvis);

    // panggul
    const hips = mesh(new THREE.CapsuleGeometry(0.13, 0.08, 6, 14), mat(look.pants), 0, 0.02, 0);
    hips.rotation.z = Math.PI / 2;
    hips.scale.set(1, female ? 1.05 : 1, 0.7);
    pelvis.add(hips);
    const belt = mesh(new THREE.CylinderGeometry(0.152, 0.152, 0.03, 18), mat(shade(look.pants, -0.3)), 0, 0.08, 0);
    belt.scale.set(1, 1, 0.66);
    pelvis.add(belt);

    const torso = new THREE.Group();
    torso.position.y = 0.06;
    pelvis.add(torso);
    const neckY = 0.62;
    const topMat = buildTorso(torso, neckY, look, female);
    buildNeckExtras(torso, neckY, look);

    const head = new THREE.Group();
    head.position.y = neckY + 0.15;
    torso.add(head);
    const skull = mesh(new THREE.SphereGeometry(HEAD_R, 28, 20), mat(look.skin));
    skull.scale.set(female ? 0.95 : 1, 1.1, 1);
    head.add(skull);
    const jaw = mesh(new THREE.SphereGeometry(HEAD_R * 0.82, 20, 14), mat(look.skin), 0, -0.045, 0.012);
    jaw.scale.set(female ? 0.9 : 1, 0.85, 0.95);
    head.add(jaw);
    buildFace(head, look, female);
    buildHair(head, look);
    buildHeadExtras(head, look);

    const shoulderW = female ? 0.19 : 0.205;
    const armL = buildArm('L', look, topMat);
    const armR = buildArm('R', look, topMat);
    armL.shoulder.position.set(shoulderW, 0.52, 0);
    armR.shoulder.position.set(-shoulderW, 0.52, 0);
    torso.add(armL.shoulder, armR.shoulder);

    const legL = buildLeg(look);
    const legR = buildLeg(look);
    legL.hip.position.set(0.085, 0, 0);
    legR.hip.position.set(-0.085, 0, 0);
    pelvis.add(legL.hip, legR.hip);

    root.traverse((o) => {
        if (o.isMesh) o.userData.agent = data.slug;
    });

    return {
        root,
        topMat,
        rig: {
            pelvis,
            torso,
            head,
            shoulderL: armL.shoulder,
            shoulderR: armR.shoulder,
            elbowL: armL.elbow,
            elbowR: armR.elbow,
            hipL: legL.hip,
            hipR: legR.hip,
            kneeL: legL.knee,
            kneeR: legR.knee,
        },
    };
}

function defaultLook(data) {
    return {
        skin: '#d6a27c',
        hair: data.gender === 'female' ? 'ponytail' : 'side_part',
        hair_color: '#2b211b',
        outfit: 'tee',
        top: data.color,
        pants: '#2c2f36',
        shoes: '#1c1e21',
        extras: [],
    };
}

/** Gelapkan (negatif) / terangkan (positif) warna hex. */
function shade(hex, amt) {
    const c = new THREE.Color(hex);
    const hsl = {};
    c.getHSL(hsl);
    c.setHSL(hsl.h, hsl.s, Math.min(1, Math.max(0, hsl.l + amt)));
    return '#' + c.getHexString();
}
