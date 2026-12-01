import * as THREE from 'three';
import { CSS2DObject } from 'three/addons/renderers/CSS2DRenderer.js';
import { BODY, buildCharacter } from './characters.js';

const SPEED = 1.5; // m/detik
const STATUS_LABEL = { working: 'Bekerja', meeting: 'Meeting', break: 'Istirahat', idle: 'Idle', offline: 'Offline', quota: 'Menunggu kuota' };

const lerp = THREE.MathUtils.lerp;
const damp = (cur, target, rate, dt) => lerp(cur, target, 1 - Math.exp(-rate * dt));
function angleDamp(cur, target, rate, dt) {
    let d = ((target - cur + Math.PI) % (Math.PI * 2)) - Math.PI;
    if (d < -Math.PI) d += Math.PI * 2;
    return cur + d * (1 - Math.exp(-rate * dt));
}

/**
 * Satu agent di scene: karakter ber-rig + label nama.
 *
 * Pose dicampur dari tiga keadaan:
 *  - walk : kaki & tangan berayun, badan naik-turun
 *  - sit  : paha horizontal, lutut ditekuk; tinggi duduk dari titik (spot) ruang
 *  - aksi : mengetik di meja kerja, tangan di meja saat meeting, santai di lounge,
 *           menunjuk papan kanban (Peter), memegang clipboard (Natt)
 */
class AgentFigure {
    constructor(data, floorY, rooms, pathfinder) {
        this.data = data;
        this.rooms = rooms;
        this.pf = pathfinder;
        this.floorY = floorY;
        this.path = [];
        this.phase = Math.random() * 10;
        this.sit = 0;
        this.walk = 0;
        this.stride = 0;

        const ch = buildCharacter(data);
        this.rig = ch.rig;
        this.shirt = ch.topMat;

        const ring = new THREE.Mesh(
            new THREE.RingGeometry(0.34, 0.42, 36),
            new THREE.MeshBasicMaterial({ color: data.color, transparent: true, opacity: 0, depthWrite: false }),
        );
        ring.rotation.x = -Math.PI / 2;
        ring.position.y = 0.015;
        this.ring = ring;

        const el = document.createElement('div');
        el.className = 'agent-label';
        el.dataset.slug = data.slug;
        this.labelEl = el;
        this.renderLabel();
        this.label = new CSS2DObject(el);
        this.label.position.y = 2.0;

        const g = new THREE.Group();
        g.add(ch.root, ring, this.label);
        g.position.set(data.x, floorY, data.z);
        this.group = g;

        // langsung pada pose akhir di titik awal (duduk bila kursi)
        this.spot = this.spotAt(data.x, data.z);
        if (this.spot) {
            if (this.spot.rot !== null) g.rotation.y = this.spot.rot;
            this.sit = this.spot.seat > 0 ? 1 : 0;
        }
        this.applyStatus();
    }

    renderLabel() {
        const d = this.data;
        this.labelEl.innerHTML = `
            <span class="dot" style="background:${d.color}"></span>
            <span class="nm">${d.name}</span>
            <span class="rl">${d.short_role ?? ''}</span>
            <span class="st st-${d.status}">${STATUS_LABEL[d.status] ?? d.status}</span>`;
    }

    roomAt(x, z) {
        return this.rooms.find((r) => Math.abs(x - r.x) <= r.width / 2 && Math.abs(z - r.z) <= r.depth / 2);
    }

    /** Titik ruang di (x,z): arah hadap + tinggi dudukan. */
    spotAt(x, z) {
        for (const r of this.rooms) {
            for (const s of r.spots ?? []) {
                if (Math.abs(s[0] - x) < 0.25 && Math.abs(s[1] - z) < 0.25) {
                    return { room: r.key, rot: s[2] ?? null, seat: s[3] ?? 0 };
                }
            }
        }
        return null;
    }

    /**
     * Titik "masuk" sebuah tempat duduk: di belakang kursi (atau di depan/samping
     * bila belakangnya terhalang, mis. sofa). Agent berjalan ke sini dulu, lalu
     * melangkah ke kursi dan duduk.
     */
    approach(x, z, spot) {
        if (!spot || !spot.seat || spot.rot === null) return null;
        const fx = Math.sin(spot.rot);
        const fz = Math.cos(spot.rot);
        const tries = [[-fx, -fz], [fx, fz], [fz, -fx], [-fz, fx]];
        for (const [dx, dz] of tries) {
            const ax = x + dx * 0.6;
            const az = z + dz * 0.6;
            if (!this.pf || this.pf.isFree(ax, az)) return [ax, az];
        }
        return null;
    }

    /** Rute: bangun dari kursi → A* mengitari dinding & furnitur → masuk ke kursi tujuan. */
    planRoute(toX, toZ) {
        const p = this.group.position;
        const fromSpot = this.spot;
        const toSpot = this.spotAt(toX, toZ);
        const pts = [];

        const leave = this.approach(p.x, p.z, fromSpot);
        if (leave) pts.push(leave);
        const start = leave ?? [p.x, p.z];

        const enter = this.approach(toX, toZ, toSpot);
        const goal = enter ?? [toX, toZ];

        if (this.pf) pts.push(...this.pf.find(start[0], start[1], goal[0], goal[1]));
        else pts.push(goal);
        if (enter) pts.push([toX, toZ]);

        this.path = pts.map(([x, z]) => new THREE.Vector3(x, this.floorY, z));
        this.spot = toSpot;
    }

    update(data) {
        const moved = Math.abs(data.x - this.data.x) > 0.01 || Math.abs(data.z - this.data.z) > 0.01;
        this.data = data;
        this.renderLabel();
        this.applyStatus();
        if (moved) this.planRoute(data.x, data.z);
    }

    applyStatus() {
        this.labelEl.classList.toggle('offline', this.data.status === 'offline');
    }

    setSelected(on) {
        this.ring.material.opacity = on ? 0.9 : 0;
        this.labelEl.classList.toggle('selected', on);
    }

    tick(dt, t) {
        const g = this.group;
        const r = this.rig;
        const moving = this.path.length > 0;

        // ---- berdiri dulu sebelum mulai jalan, baru melangkah
        if (moving && this.sit < 0.05) {
            const target = this.path[0];
            const dir = target.clone().sub(g.position);
            dir.y = 0;
            const dist = dir.length();
            const step = SPEED * dt;
            if (dist <= step) {
                g.position.copy(target);
                this.path.shift();
            } else {
                dir.normalize();
                g.position.addScaledVector(dir, step);
                g.rotation.y = angleDamp(g.rotation.y, Math.atan2(dir.x, dir.z), 10, dt);
            }
            this.stride += dt * 7.5;
        } else if (!moving && this.spot?.rot !== null && this.spot?.rot !== undefined) {
            g.rotation.y = angleDamp(g.rotation.y, this.spot.rot, 6, dt);
        }

        const seat = this.spot?.seat ?? 0;
        this.sit = damp(this.sit, !moving && seat > 0 ? 1 : 0, 5, dt);
        this.walk = damp(this.walk, moving && this.sit < 0.05 ? 1 : 0, 8, dt);

        const sit = this.sit;
        const walk = this.walk;
        const sw = Math.sin(this.stride);
        const status = this.data.status;
        const extras = this.data.look?.extras ?? [];

        // ---- tinggi pinggul
        const seatPelvis = Math.max(seat, 0.28) + 0.075;
        r.pelvis.position.y = lerp(BODY.hipHeight, seatPelvis, sit) + walk * Math.abs(Math.cos(this.stride)) * 0.035;
        r.pelvis.position.z = lerp(0, -0.06, sit);

        // ---- kaki: tekuk lutut agar telapak menyentuh lantai saat duduk
        const drop = seatPelvis - BODY.foot;
        const alpha = Math.acos(Math.min(1, Math.max(0, drop / BODY.shin)));
        const sitKnee = Math.PI / 2 - (seat > 0.6 ? -0.25 : alpha); // stool bar: kaki menggantung lebih tertekuk
        r.hipL.rotation.x = lerp(sw * 0.55 * walk, -Math.PI / 2, sit);
        r.hipR.rotation.x = lerp(-sw * 0.55 * walk, -Math.PI / 2, sit);
        r.kneeL.rotation.x = lerp(Math.max(0, -Math.cos(this.stride)) * 0.7 * walk, sitKnee, sit);
        r.kneeR.rotation.x = lerp(Math.max(0, Math.cos(this.stride)) * 0.7 * walk, sitKnee, sit);
        r.hipL.rotation.z = lerp(0, -0.06, sit);
        r.hipR.rotation.z = lerp(0, 0.06, sit);

        // ---- tangan
        let shL = -sw * 0.45 * walk;
        let shR = sw * 0.45 * walk;
        let elL = -0.2 * walk - 0.08;
        let elR = -0.2 * walk - 0.08;
        let armOut = 0.08;

        if (!moving) {
            if (sit > 0.5 && status === 'working') {
                // mengetik
                shL = shR = -0.55;
                elL = -1.05 + Math.sin(t * 14 + this.phase) * 0.06;
                elR = -1.05 + Math.sin(t * 14 + this.phase + 1.7) * 0.06;
            } else if (sit > 0.5 && (status === 'meeting' || seat >= 0.7)) {
                // tangan di meja meeting / counter pantry
                shL = shR = -0.6;
                elL = elR = -0.75;
            } else if (sit > 0.5) {
                // santai di lounge: tangan di pangkuan
                shL = shR = -0.35;
                elL = elR = -0.9;
                armOut = 0.12;
            } else if (status === 'working' && this.spot?.seat === 0 && this.spot?.room === 'work') {
                // berdiri di papan kanban: menunjuk sesekali
                const point = Math.max(0, Math.sin(t * 0.7 + this.phase));
                shR = -0.3 - point * 1.4;
                elR = -0.4 + point * 0.25;
            } else {
                // idle berdiri: sedikit bergoyang
                shL = Math.sin(t * 1.3 + this.phase) * 0.04;
                shR = -Math.sin(t * 1.3 + this.phase) * 0.04;
            }
        }
        // Natt memegang clipboard di tangan kiri saat berdiri
        if (extras.includes('clipboard') && sit < 0.5) {
            shL = lerp(shL, -0.15, 0.8);
            elL = -1.25;
        }

        r.shoulderL.rotation.x = damp(r.shoulderL.rotation.x, shL, 10, dt);
        r.shoulderR.rotation.x = damp(r.shoulderR.rotation.x, shR, 10, dt);
        r.elbowL.rotation.x = damp(r.elbowL.rotation.x, elL, 10, dt);
        r.elbowR.rotation.x = damp(r.elbowR.rotation.x, elR, 10, dt);
        r.shoulderL.rotation.z = armOut;
        r.shoulderR.rotation.z = -armOut;

        // ---- badan & kepala: napas, menoleh pelan
        r.torso.rotation.x = lerp(walk * 0.06, status === 'working' ? 0.12 : -0.04, sit);
        r.torso.scale.y = 1 + Math.sin(t * 2.2 + this.phase) * 0.006;
        r.head.rotation.y = moving ? 0 : Math.sin(t * 0.35 + this.phase) * 0.25;
        r.head.rotation.x = sit > 0.5 && status === 'working' ? 0.12 : 0;

        this.label.position.y = lerp(2.0, seatPelvis + 1.1, sit);
    }
}

export class AgentLayer {
    constructor(mats, floorY, rooms, pathfinder = null) {
        this.floorY = floorY;
        this.rooms = rooms;
        this.pf = pathfinder;
        this.group = new THREE.Group();
        this.figures = new Map();
        this.selected = null;
    }

    sync(list) {
        for (const a of list) {
            const fig = this.figures.get(a.slug);
            if (fig) fig.update(a);
            else {
                const f = new AgentFigure(a, this.floorY, this.rooms, this.pf);
                this.figures.set(a.slug, f);
                this.group.add(f.group);
            }
        }
    }

    select(slug) {
        this.selected = slug;
        for (const [s, f] of this.figures) f.setSelected(s === slug);
    }

    meshes() {
        const out = [];
        for (const f of this.figures.values()) f.group.traverse((o) => o.isMesh && o.userData.agent && out.push(o));
        return out;
    }

    tick(dt, t) {
        for (const f of this.figures.values()) f.tick(dt, t);
    }
}

export { STATUS_LABEL };
