import * as THREE from 'three';

/**
 * Helper kecil untuk membangun bentuk. Semua satuan meter.
 * box(w, h, d) diletakkan dengan ALAS di y (bukan pusatnya), jadi
 * "y" selalu = ketinggian bawah benda dari lantai.
 */
export function box(w, h, d, material, x = 0, y = 0, z = 0, { cast = true, receive = true } = {}) {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material);
    mesh.position.set(x, y + h / 2, z);
    mesh.castShadow = cast;
    mesh.receiveShadow = receive;
    return mesh;
}

export function cyl(rTop, rBottom, h, material, x = 0, y = 0, z = 0, segments = 20) {
    const mesh = new THREE.Mesh(new THREE.CylinderGeometry(rTop, rBottom, h, segments), material);
    mesh.position.set(x, y + h / 2, z);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

/** Dinding setinggi 1 m yang bisa di-scale.y → dipakai untuk mode potongan / utuh. */
export function wall(w, d, material, x, z, registry, y = 0) {
    const geo = new THREE.BoxGeometry(w, 1, d);
    geo.translate(0, 0.5, 0);
    const mesh = new THREE.Mesh(geo, material);
    mesh.position.set(x, y, z);
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    registry.push(mesh);
    return mesh;
}

/** Tekstur kanvas untuk layar (dashboard sprint, "Weekly Sync"). */
export function screenTexture(draw, w = 1024, h = 576) {
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    draw(ctx, w, h);
    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    return tex;
}

/** Instanced mesh dari daftar matriks — untuk sirip kayu, lavender, rumput. */
export function instanced(geometry, material, transforms) {
    const mesh = new THREE.InstancedMesh(geometry, material, transforms.length);
    const m = new THREE.Matrix4();
    const q = new THREE.Quaternion();
    const s = new THREE.Vector3();
    const p = new THREE.Vector3();
    transforms.forEach((t, i) => {
        p.set(t.x, t.y, t.z);
        q.setFromEuler(new THREE.Euler(0, t.ry ?? 0, 0));
        s.set(t.sx ?? 1, t.sy ?? 1, t.sz ?? 1);
        m.compose(p, q, s);
        mesh.setMatrixAt(i, m);
    });
    mesh.castShadow = true;
    mesh.receiveShadow = true;
    return mesh;
}

/** Random deterministik agar taman selalu sama setiap dimuat. */
export function seeded(seed = 7) {
    let s = seed;
    return () => {
        s = (s * 16807) % 2147483647;
        return (s - 1) / 2147483646;
    };
}
