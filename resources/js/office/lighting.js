import * as THREE from 'three';

/**
 * Siang: matahari tropis, bayangan tegas, langit biru muda.
 * Malam (18:00–06:00 WIB): langit navy, interior 2700K, bollard 3000K,
 * lampu kolam cyan lembut (papan "Aerial Malam").
 */
export function buildLighting(three, scene, parts) {
    const L = scene.lighting;

    const hemi = new THREE.HemisphereLight('#dfeaf5', '#5f6b48', 1.2);
    three.add(hemi);

    const sun = new THREE.DirectionalLight('#fff4e0', 3.2);
    sun.position.set(-18, 30, 16);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    const c = sun.shadow.camera;
    c.left = -30; c.right = 30; c.top = 26; c.bottom = -26; c.near = 1; c.far = 90;
    sun.shadow.bias = -0.0004;
    sun.shadow.normalBias = 0.02;
    three.add(sun);

    const warm = new THREE.Color().setHex(0xffd9a0); // ±2700K
    const interior = parts.interiorLights.map(([x, y, z]) => {
        const l = new THREE.PointLight(warm, 0, 14, 1.6);
        l.position.set(x, y, z);
        three.add(l);
        return l;
    });

    const canopy = new THREE.PointLight('#ffcf8a', 0, 12, 1.6);
    canopy.position.set(1, 2.8, 9);
    three.add(canopy);

    const pool = new THREE.PointLight(L.pool_light, 0, 9, 1.6);
    pool.position.set(...parts.poolCenter);
    three.add(pool);

    const path = new THREE.PointLight('#ffcf8a', 0, 12, 1.6);
    path.position.set(...parts.pathCenter);
    three.add(path);

    const daySky = new THREE.Color(L.day_sky);
    const nightSky = new THREE.Color(L.night_sky);

    function apply(isNight) {
        three.background = isNight ? nightSky : daySky;
        three.fog = new THREE.Fog(isNight ? nightSky : daySky, 60, 140);

        hemi.intensity = isNight ? 0.18 : 1.2;
        hemi.color.set(isNight ? '#6b7aa8' : '#dfeaf5');
        sun.intensity = isNight ? 0.35 : 3.2;
        sun.color.set(isNight ? '#8fa3d9' : '#fff4e0');

        for (const l of interior) l.intensity = isNight ? 14 : 0;
        canopy.intensity = isNight ? 7 : 0;
        pool.intensity = isNight ? 6 : 0;
        path.intensity = isNight ? 4 : 0;

        parts.mats.bulb.emissiveIntensity = isNight ? 2.5 : 0.15;
        parts.mats.water.emissiveIntensity = isNight ? 0.7 : 0;
        parts.mats.screen.emissiveIntensity = isNight ? 1.2 : 0.4;
        for (const m of parts.glow) m.emissiveIntensity = isNight ? 1 : 0.5;
        parts.mats.glass.emissive?.set(isNight ? '#3a2a16' : '#000000');
    }

    return { apply };
}
