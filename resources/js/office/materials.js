import * as THREE from 'three';

/**
 * Ubah daftar material dari database (/api/office → materials) menjadi
 * material Three.js. Kaca memakai MeshPhysicalMaterial transparan.
 * Ditambah beberapa material "efek" (layar, lampu, air) yang tidak
 * perlu disimpan di database.
 */
export function buildMaterials(list) {
    const mats = {};

    for (const [key, m] of Object.entries(list)) {
        if (key === 'glass') {
            mats[key] = new THREE.MeshPhysicalMaterial({
                color: m.hex,
                roughness: m.roughness,
                metalness: m.metalness,
                transparent: true,
                opacity: m.opacity,
                transmission: 0,
                depthWrite: false,
                side: THREE.DoubleSide,
            });
        } else {
            mats[key] = new THREE.MeshStandardMaterial({
                color: m.hex,
                roughness: m.roughness,
                metalness: m.metalness,
            });
        }
    }

    // Material pelengkap (bukan bagian palet desain)
    mats.white = new THREE.MeshStandardMaterial({ color: '#f1efea', roughness: 0.8 });
    mats.screen = new THREE.MeshStandardMaterial({ color: '#0e1116', roughness: 0.3, emissive: '#1b2a44', emissiveIntensity: 0.6 });
    mats.bulb = new THREE.MeshStandardMaterial({ color: '#fff2d6', emissive: '#ffd9a0', emissiveIntensity: 0 });
    mats.grass = new THREE.MeshStandardMaterial({ color: '#6f8f4e', roughness: 1 });
    mats.lawn = new THREE.MeshStandardMaterial({ color: '#7d9a56', roughness: 1 });
    mats.hedge = new THREE.MeshStandardMaterial({ color: '#3f6334', roughness: 1 });
    mats.leaf = new THREE.MeshStandardMaterial({ color: '#4f7a3c', roughness: 0.95, flatShading: true });
    mats.trunk = new THREE.MeshStandardMaterial({ color: '#6b5440', roughness: 1 });
    mats.lavender = new THREE.MeshStandardMaterial({ color: '#8a6fc2', roughness: 0.9 });
    mats.ornamental = new THREE.MeshStandardMaterial({ color: '#b8b06a', roughness: 1 });
    mats.soil = new THREE.MeshStandardMaterial({ color: '#5a4636', roughness: 1 });
    mats.stone = new THREE.MeshStandardMaterial({ color: '#cfcac1', roughness: 0.9 });
    mats.water = new THREE.MeshStandardMaterial({ color: '#5aa7c4', roughness: 0.08, metalness: 0.2, emissive: '#7fd0e6', emissiveIntensity: 0 });
    mats.skin = new THREE.MeshStandardMaterial({ color: '#c99a76', roughness: 0.8 });
    mats.hair = new THREE.MeshStandardMaterial({ color: '#2b211b', roughness: 0.9 });
    mats.pants = new THREE.MeshStandardMaterial({ color: '#2c2f36', roughness: 0.9 });
    mats.fabric = new THREE.MeshStandardMaterial({ color: '#ece6da', roughness: 1 });
    mats.book = [ '#bf6e4c', '#7c8f76', '#2b3a55', '#e0c58a', '#6b4630' ].map(
        (c) => new THREE.MeshStandardMaterial({ color: c, roughness: 0.9 }),
    );

    return mats;
}
