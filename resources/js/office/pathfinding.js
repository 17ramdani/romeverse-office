/**
 * Pencarian jalan A* di atas grid lantai 0,25 m.
 *
 * building.js dan furniture.js mendaftarkan "penghalang" (dinding, meja,
 * island, sofa, dll.) sebagai persegi panjang. Grid menandai sel yang
 * terhalang (diperbesar sebesar radius badan agent), lalu A* mencari jalan
 * dan jalurnya dirapikan (string pulling) supaya gerakan tidak zig-zag.
 */
const CELL = 0.25;
const AGENT_RADIUS = 0.24;

export class Pathfinder {
    constructor(bounds, blockers) {
        this.b = bounds; // {x1,z1,x2,z2}
        this.cols = Math.ceil((bounds.x2 - bounds.x1) / CELL);
        this.rows = Math.ceil((bounds.z2 - bounds.z1) / CELL);
        this.blocked = new Uint8Array(this.cols * this.rows);
        for (const r of blockers) this.mark(r);
    }

    mark(r) {
        const pad = AGENT_RADIUS;
        const [c1, r1] = this.cell(r.x1 - pad, r.z1 - pad);
        const [c2, r2] = this.cell(r.x2 + pad, r.z2 + pad);
        for (let j = Math.max(0, r1); j <= Math.min(this.rows - 1, r2); j++) {
            for (let i = Math.max(0, c1); i <= Math.min(this.cols - 1, c2); i++) this.blocked[j * this.cols + i] = 1;
        }
    }

    cell(x, z) {
        return [Math.floor((x - this.b.x1) / CELL), Math.floor((z - this.b.z1) / CELL)];
    }

    center(i, j) {
        return [this.b.x1 + (i + 0.5) * CELL, this.b.z1 + (j + 0.5) * CELL];
    }

    inside(i, j) {
        return i >= 0 && j >= 0 && i < this.cols && j < this.rows;
    }

    free(i, j) {
        return this.inside(i, j) && !this.blocked[j * this.cols + i];
    }

    isFree(x, z) {
        const [i, j] = this.cell(x, z);
        return this.free(i, j);
    }

    /** Sel bebas terdekat (untuk titik awal/akhir yang jatuh di penghalang). */
    nearestFree(i, j) {
        if (this.free(i, j)) return [i, j];
        for (let r = 1; r < 12; r++) {
            for (let dj = -r; dj <= r; dj++) {
                for (let di = -r; di <= r; di++) {
                    if (Math.max(Math.abs(di), Math.abs(dj)) === r && this.free(i + di, j + dj)) return [i + di, j + dj];
                }
            }
        }
        return [i, j];
    }

    /** Garis lurus dari a ke b tidak melewati sel terhalang? */
    clear(ax, az, bx, bz) {
        const d = Math.hypot(bx - ax, bz - az);
        const n = Math.ceil(d / (CELL * 0.5));
        for (let k = 0; k <= n; k++) {
            const t = n ? k / n : 0;
            if (!this.isFree(ax + (bx - ax) * t, az + (bz - az) * t)) return false;
        }
        return true;
    }

    /** @returns {Array<[number, number]>} titik-titik jalan (tanpa titik awal) */
    find(ax, az, bx, bz) {
        const [si, sj] = this.nearestFree(...this.cell(ax, az));
        const [gi, gj] = this.nearestFree(...this.cell(bx, bz));
        const cols = this.cols;
        const start = sj * cols + si;
        const goal = gj * cols + gi;
        const g = new Float32Array(cols * this.rows).fill(Infinity);
        const came = new Int32Array(cols * this.rows).fill(-1);
        const closed = new Uint8Array(cols * this.rows);
        const open = [[0, start]];
        g[start] = 0;
        const h = (k) => Math.hypot((k % cols) - gi, Math.floor(k / cols) - gj);
        const dirs = [[1, 0, 1], [-1, 0, 1], [0, 1, 1], [0, -1, 1], [1, 1, Math.SQRT2], [1, -1, Math.SQRT2], [-1, 1, Math.SQRT2], [-1, -1, Math.SQRT2]];

        while (open.length) {
            // antrian prioritas sederhana (grid kecil, cukup cepat)
            let best = 0;
            for (let k = 1; k < open.length; k++) if (open[k][0] < open[best][0]) best = k;
            const [, cur] = open.splice(best, 1)[0];
            if (cur === goal) break;
            if (closed[cur]) continue;
            closed[cur] = 1;
            const ci = cur % cols;
            const cj = Math.floor(cur / cols);
            for (const [di, dj, cost] of dirs) {
                const ni = ci + di;
                const nj = cj + dj;
                if (!this.free(ni, nj)) continue;
                if (di && dj && (!this.free(ci + di, cj) || !this.free(ci, cj + dj))) continue; // jangan potong sudut
                const nk = nj * cols + ni;
                const ng = g[cur] + cost;
                if (ng < g[nk]) {
                    g[nk] = ng;
                    came[nk] = cur;
                    open.push([ng + h(nk), nk]);
                }
            }
        }

        if (came[goal] === -1 && goal !== start) return [[bx, bz]]; // tidak ketemu: jalan lurus

        const cells = [];
        for (let k = goal; k !== -1 && k !== start; k = came[k]) cells.push(this.center(k % cols, Math.floor(k / cols)));
        cells.reverse();
        cells.push([bx, bz]);

        // string pulling: lompati titik selama garis lurus masih bebas
        const out = [];
        let fx = ax;
        let fz = az;
        let i = 0;
        while (i < cells.length) {
            let j = cells.length - 1;
            while (j > i && !this.clear(fx, fz, cells[j][0], cells[j][1])) j--;
            out.push(cells[j]);
            [fx, fz] = cells[j];
            i = j + 1;
        }
        return out;
    }
}
