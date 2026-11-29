import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { CSS2DObject, CSS2DRenderer } from 'three/addons/renderers/CSS2DRenderer.js';
import { buildMaterials } from './materials.js';
import { buildBuilding, setWallMode } from './building.js';
import { buildFurniture } from './furniture.js';
import { buildLandscape } from './landscape.js';
import { buildLighting } from './lighting.js';
import { AgentLayer, STATUS_LABEL } from './agents.js';
import { Pathfinder } from './pathfinding.js';

/**
 * Alur:
 * 1. Laravel menyisipkan payload scene (OfficeScene::payload) ke window.__OFFICE__
 * 2. Modul-modul membangun bangunan, furnitur, taman, cahaya dari payload itu
 * 3. Agent dipoll dari /api/agents tiap 4 detik → Hermes cukup PATCH API,
 *    figurnya akan berjalan sendiri ke ruang baru.
 */
export function startOffice(root, data) {
    const state = {
        lightMode: localStorageGet('office.light') ?? 'auto', // auto | day | night
        wallMode: localStorageGet('office.walls') ?? 'cut',   // cut | full
        night: data.clock.is_night,
    };

    // ---------- renderer ----------
    const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.0;
    root.appendChild(renderer.domElement);

    const labels = new CSS2DRenderer();
    labels.domElement.className = 'label-layer';
    root.appendChild(labels.domElement);

    const three = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 400);
    camera.position.set(24, 26, 32);

    const controls = new OrbitControls(camera, labels.domElement);
    controls.target.set(0, 0, 2);
    controls.enableDamping = true;
    controls.maxPolarAngle = Math.PI * 0.47;
    controls.minDistance = 2.5; // cukup dekat untuk melihat wajah agent
    controls.maxDistance = 90;

    // ---------- bangun scene dari data Laravel ----------
    const mats = buildMaterials(data.materials);
    const building = buildBuilding(data, mats);
    const furniture = buildFurniture(mats, building.floorY);
    const landscape = buildLandscape(data, mats);
    three.add(landscape.group, building.group, furniture.group);

    const lighting = buildLighting(three, data, {
        mats,
        interiorLights: furniture.interiorLights,
        glow: furniture.glow,
        poolCenter: landscape.poolCenter,
        pathCenter: landscape.pathCenter,
    });

    // Label ruang (A · Ruang Kerja, dst.)
    const roomLabels = [];
    for (const r of data.rooms) {
        if (r.key === 'corridor') continue;
        const el = document.createElement('div');
        el.className = 'room-label';
        el.textContent = r.code ? `${r.code} · ${r.name}` : r.name;
        const obj = new CSS2DObject(el);
        obj.position.set(r.x - r.width / 2 + 1.8, 0.3, r.z + r.depth / 2 - 0.6); // sudut barat daya ruang
        three.add(obj);
        roomLabels.push(obj);
    }

    const W = data.building.width / 2;
    const D = data.building.depth / 2;
    const pathfinder = new Pathfinder({ x1: -W + 0.1, z1: -D + 0.1, x2: W - 0.1, z2: D - 0.1 }, [...building.blockers, ...furniture.blockers]);
    const agents = new AgentLayer(mats, building.floorY, data.rooms, pathfinder);
    agents.sync(data.agents);
    three.add(agents.group);

    // ---------- HUD ----------
    const hud = bindHud(root, data, {
        onLight(mode) {
            state.lightMode = mode;
            localStorageSet('office.light', mode);
            refreshLight();
        },
        onWalls(mode) {
            state.wallMode = mode;
            localStorageSet('office.walls', mode);
            applyWalls(mode);
        },
        onSelect(slug) {
            select(slug, true);
        },
        async onSave(slug, payload) {
            const res = await fetch(`/office/agents/${slug}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (!res.ok) {
                const first = json.errors ? Object.values(json.errors)[0]?.[0] : null;
                throw new Error(first ?? json.message ?? 'Gagal menyimpan');
            }
            replaceAgent(json.agent);
            return json.agent;
        },
    });

    // Mode utuh: atap menutup interior, label disembunyikan (daftar tim tetap bisa dipakai).
    function applyWalls(mode) {
        setWallMode(building, data, mode);
        hud.setWalls(mode);
        root.classList.toggle('walls-full', mode === 'full');
    }

    function refreshLight() {
        const night = state.lightMode === 'auto' ? isNightNow(data.clock) : state.lightMode === 'night';
        state.night = night;
        lighting.apply(night);
        hud.setLight(state.lightMode, night);
    }

    function replaceAgent(a) {
        const i = data.agents.findIndex((x) => x.slug === a.slug);
        if (i >= 0) data.agents[i] = a;
        agents.sync([a]);
        hud.renderAgents(data.agents, agents.selected);
    }

    function select(slug, focus = false) {
        agents.select(slug);
        const a = data.agents.find((x) => x.slug === slug);
        hud.showAgent(a ?? null);
        hud.renderAgents(data.agents, slug);
        if (a && focus) {
            const fig = agents.figures.get(slug);
            focusTarget.copy(fig.group.position);
            focusTarget.y += 0.9;
        }
    }

    // klik figur agent di scene
    const ray = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let downAt = null;
    labels.domElement.addEventListener('pointerdown', (e) => (downAt = [e.clientX, e.clientY]));
    labels.domElement.addEventListener('pointerup', (e) => {
        if (!downAt || Math.hypot(e.clientX - downAt[0], e.clientY - downAt[1]) > 5) return;
        const rect = renderer.domElement.getBoundingClientRect();
        pointer.set(((e.clientX - rect.left) / rect.width) * 2 - 1, -((e.clientY - rect.top) / rect.height) * 2 + 1);
        ray.setFromCamera(pointer, camera);
        const hit = ray.intersectObjects(agents.meshes(), false)[0];
        if (hit) select(hit.object.userData.agent, true);
    });
    root.addEventListener('click', (e) => {
        const lbl = e.target.closest('.agent-label');
        if (lbl) select(lbl.dataset.slug, true);
    });

    // ---------- polling agent (perubahan dari Hermes / artisan) ----------
    async function poll() {
        try {
            const res = await fetch('/api/agents', { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const { agents: list } = await res.json();
            let changed = false;
            for (const a of list) {
                const cur = data.agents.find((x) => x.slug === a.slug);
                if (!cur || cur.updated_at !== a.updated_at) changed = true;
            }
            if (changed) {
                data.agents = list;
                agents.sync(list);
                hud.renderAgents(list, agents.selected);
                if (agents.selected) hud.showAgent(list.find((x) => x.slug === agents.selected), true);
            }
        } catch {
            /* offline sementara, coba lagi nanti */
        }
    }
    setInterval(poll, 4000);
    setInterval(() => {
        hud.setClock(data.clock);
        if (state.lightMode === 'auto' && isNightNow(data.clock) !== state.night) refreshLight();
    }, 15000);

    // ---------- loop ----------
    const focusTarget = controls.target.clone();
    const clock = new THREE.Clock();
    function resize() {
        const w = root.clientWidth;
        const h = root.clientHeight;
        renderer.setSize(w, h);
        labels.setSize(w, h);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }
    window.addEventListener('resize', resize);
    resize();

    applyWalls(state.wallMode);
    refreshLight();
    hud.setClock(data.clock);
    hud.renderAgents(data.agents, null);

    renderer.setAnimationLoop(() => {
        const dt = Math.min(clock.getDelta(), 0.1);
        const t = clock.elapsedTime;
        agents.tick(dt, t);
        controls.target.lerp(focusTarget, 0.06);
        controls.update();
        renderer.render(three, camera);
        labels.render(three, camera);
    });

    // Akses debug dari console browser: office.select('peter')
    window.office = { three, camera, controls, data, select, agents, focusTarget };
}

// ===================================================================
// HUD (panel HTML di atas canvas) — markup ada di resources/views/office.blade.php
// ===================================================================
function bindHud(root, data, handlers) {
    const $ = (s) => root.querySelector(s);
    const lightBtns = root.querySelectorAll('[data-light]');
    const wallBtns = root.querySelectorAll('[data-walls]');
    lightBtns.forEach((b) => b.addEventListener('click', () => handlers.onLight(b.dataset.light)));
    wallBtns.forEach((b) => b.addEventListener('click', () => handlers.onWalls(b.dataset.walls)));

    // ---- sembunyikan / tampilkan panel (tombol di tiap panel, atau tombol H) ----
    const toggles = root.querySelectorAll('[data-toggle]');
    const setPanel = (name, open) => {
        const panel = root.querySelector(`[data-panel="${name}"]`);
        const btn = panel.querySelector('[data-toggle]');
        panel.classList.toggle('collapsed', !open);
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', `${open ? 'Sembunyikan' : 'Tampilkan'} panel ${name === 'team' ? 'tim' : 'kontrol'}`);
        localStorageSet(`office.panel.${name}`, open ? 'open' : 'closed');
    };
    toggles.forEach((btn) => {
        const name = btn.dataset.toggle;
        setPanel(name, localStorageGet(`office.panel.${name}`) !== 'closed');
        btn.addEventListener('click', () => setPanel(name, btn.getAttribute('aria-expanded') !== 'true'));
    });
    window.addEventListener('keydown', (e) => {
        if (e.key.toLowerCase() !== 'h' || e.ctrlKey || e.metaKey || e.altKey) return;
        if (e.target.closest('input, select, textarea')) return; // jangan ganggu saat mengetik tugas
        const anyOpen = [...toggles].some((b) => b.getAttribute('aria-expanded') === 'true');
        toggles.forEach((b) => setPanel(b.dataset.toggle, !anyOpen));
    });

    const list = $('#agent-list');
    const panel = $('#agent-panel');
    const form = $('#agent-form');
    const roomSel = form.elements.room;
    const statusSel = form.elements.status;
    const typeSel = form.elements.task_type;
    const agentName = (slug) => data.agents.find((a) => a.slug === slug)?.name ?? slug;

    // ---- tab Tugas / Job desk ----
    const tabs = [...panel.querySelectorAll('[role="tab"]')];
    const selectTab = (tab, focus = false) => {
        for (const t of tabs) {
            const on = t === tab;
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;
            $('#' + t.getAttribute('aria-controls')).hidden = !on;
        }
        if (focus) tab.focus();
    };
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => selectTab(t));
        t.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                selectTab(tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length], true);
            }
        });
    });

    const fillList = (el, items, render = (x) => x) => {
        el.innerHTML = '';
        for (const item of items ?? []) {
            const li = document.createElement('li');
            li.innerHTML = render(item);
            el.appendChild(li);
        }
    };
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);

    function renderJob(a) {
        const job = a.job ?? {};
        $('#job-summary').textContent = job.summary ?? 'Job desk belum diisi.';
        fillList($('#job-resp'), job.responsibilities, esc);
        fillList($('#job-types'), job.task_types, (k) => esc(data.task_types?.[k] ?? k));
        fillList($('#job-forbidden'), job.forbidden, esc);
        fillList($('#job-routine'), job.routine, esc);
        fillList($('#job-outputs'), job.outputs, esc);
        fillList($('#job-kpi'), job.kpi, esc);
        fillList($('#job-handoff'), job.handoff, (h) => `<strong>${esc(agentName(h.to))}</strong> · ${esc(h.when)}`);

        // pilihan jenis tugas hanya yang ada di job desk agent ini
        typeSel.innerHTML = '';
        for (const k of job.task_types ?? Object.keys(data.task_types ?? {})) typeSel.add(new Option(data.task_types?.[k] ?? k, k));
    }

    for (const r of data.rooms) roomSel.add(new Option(r.code ? `${r.code} · ${r.name}` : r.name, r.key));
    for (const s of data.statuses) statusSel.add(new Option(STATUS_LABEL[s] ?? s, s));

    let current = null;
    $('#agent-close').addEventListener('click', () => {
        panel.hidden = true;
        handlers.onSelect(null);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!current) return;
        const msg = $('#agent-msg');
        msg.textContent = 'Menyimpan…';
        try {
            const a = await handlers.onSave(current.slug, {
                room: roomSel.value,
                status: statusSel.value,
                task: form.elements.task.value,
                task_type: form.elements.task.value ? typeSel.value : null,
            });
            current = a;
            msg.classList.remove('error');
            msg.textContent = `${a.name} berjalan ke ${roomName(a.room)}.`;
        } catch (err) {
            msg.classList.add('error');
            msg.textContent = err.message;
        }
    });

    function roomName(key) {
        return data.rooms.find((r) => r.key === key)?.name ?? key;
    }

    return {
        setLight(mode, night) {
            lightBtns.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.light === mode)));
            root.classList.toggle('is-night', night);
        },
        setWalls(mode) {
            wallBtns.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.walls === mode)));
        },
        setClock(clock) {
            const t = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', timeZone: clock.timezone }).format(new Date());
            $('#clock').textContent = `${t} WIB`;
        },
        renderAgents(agents, selected) {
            list.innerHTML = '';
            for (const a of agents) {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'agent-row' + (a.slug === selected ? ' active' : '');
                btn.innerHTML = `<span class="dot" style="background:${a.color}"></span>
                    <span class="who"><strong>${a.name}</strong> · ${a.short_role ?? a.role}</span>
                    <span class="where">${roomName(a.room)} · ${STATUS_LABEL[a.status] ?? a.status}</span>`;
                btn.addEventListener('click', () => handlers.onSelect(a.slug));
                li.appendChild(btn);
                list.appendChild(li);
            }
        },
        showAgent(a, keepForm = false) {
            current = a;
            if (!a) {
                panel.hidden = true;
                return;
            }
            panel.hidden = false;
            const changed = $('#agent-name').textContent !== a.name;
            $('#agent-name').textContent = a.name;
            $('#agent-role').textContent = a.job?.title ?? a.role;
            if (changed || !keepForm) renderJob(a);
            $('#agent-dot').style.background = a.color;
            if (!keepForm || !form.contains(document.activeElement)) {
                roomSel.value = a.room;
                statusSel.value = a.status;
                if (a.task_type) typeSel.value = a.task_type;
                form.elements.task.value = a.task ?? '';
                $('#agent-msg').classList.remove('error');
                $('#agent-msg').textContent = '';
            }
        },
    };
}

function isNightNow(clock) {
    const h = Number(new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hour12: false, timeZone: clock.timezone }).format(new Date()));
    return h >= clock.night.start || h < clock.night.end;
}

function localStorageGet(k) {
    try {
        return window.localStorage.getItem(k);
    } catch {
        return null;
    }
}
function localStorageSet(k, v) {
    try {
        window.localStorage.setItem(k, v);
    } catch {
        /* abaikan */
    }
}
