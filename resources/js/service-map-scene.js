import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

export function createServiceScene({ host, pins, places, locations, route }, onContextLost) {
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5));
    renderer.setClearColor('#eff3f5');
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.shadowMap.autoUpdate = false;
    renderer.domElement.setAttribute('aria-hidden', 'true');
    host.append(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.OrthographicCamera(-14, 14, 7, -7, 0.1, 100);
    const worldWidth = Math.max(22.5, ...locations.map((location) => location.x + 2));
    const center = new THREE.Vector3(worldWidth / 2, 0, 3.1);
    const cameraOffset = new THREE.Vector3(5.8, 15, 16);
    camera.position.copy(center).add(cameraOffset);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.target.copy(center);
    controls.enablePan = false;
    controls.minPolarAngle = Math.PI / 6;
    controls.maxPolarAngle = Math.PI / 2.6;
    controls.minAzimuthAngle = -Math.PI / 8;
    controls.maxAzimuthAngle = Math.PI / 8;
    controls.minZoom = 1;
    controls.maxZoom = 5;
    controls.update();

    scene.add(new THREE.HemisphereLight(0xffffff, 0xb5aaa2, 1.8));
    const sunlight = new THREE.DirectionalLight(0xfff3de, 1.9);
    sunlight.position.set(5, 16, 10);
    sunlight.target.position.copy(center);
    scene.add(sunlight.target);
    sunlight.castShadow = true;
    Object.assign(sunlight.shadow.camera, { left: -13, right: 13, top: 8, bottom: -8, far: 45 });
    sunlight.shadow.camera.updateProjectionMatrix();
    sunlight.shadow.mapSize.set(2048, 1024);
    sunlight.shadow.normalBias = 0.015;
    scene.add(sunlight);

    const materials = new Map();
    function material(color) {
        if (!materials.has(color)) {
            materials.set(color, new THREE.MeshLambertMaterial({ color }));
        }
        return materials.get(color);
    }

    function box(x, z, width, depth, height, color, elevation = 0) {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(width, height, depth), material(color));
        mesh.position.set(x + width / 2, elevation + height / 2, z + depth / 2);
        mesh.castShadow = height > 0.06;
        mesh.receiveShadow = true;
        scene.add(mesh);
        return mesh;
    }

    function sign(text, x, z, width, fontSize = 28) {
        const canvas = document.createElement('canvas');
        canvas.width = 512;
        canvas.height = 80;
        const context = canvas.getContext('2d');
        context.font = `600 ${fontSize}px sans-serif`;
        canvas.width = Math.ceil(context.measureText(text).width) + 24;
        context.font = `600 ${fontSize}px sans-serif`;
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillStyle = '#2c424e';
        context.fillText(text, canvas.width / 2, 40);
        const texture = new THREE.CanvasTexture(canvas);
        const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: texture, depthTest: false }));
        sprite.position.set(x, 0.8, z);
        sprite.scale.set(width, width * 80 / canvas.width, 1);
        scene.add(sprite);
    }

    const counterMeshes = new Map();
    function buildPlace(place) {
        const { id, x, z, width, depth } = place;
        const isDesk = (Number(id) >= 6 && Number(id) <= 21) || ['26', '27', '28', '3'].includes(id);
        const isInspectionBay = id === '1' || id === '2';
        const baseColor = isInspectionBay ? '#bbc5c9' : '#e5e6df';
        const floor = box(x, z, width, depth, 0.05, baseColor, 0.04);
        const surfaces = [floor];
        if (isDesk) {
            const deskZ = z + depth * 0.55;
            box(x + 0.06, deskZ, width - 0.12, depth * 0.3, 0.33, '#a69481', 0.09);
            surfaces.push(box(x + 0.02, deskZ - 0.02, width - 0.04, depth * 0.34, 0.06, '#f2e9db', 0.42));
            box(x + width * 0.48, deskZ + 0.08, 0.05, 0.05, 0.08, '#596875', 0.48);
            box(x + width * 0.35, deskZ + 0.06, width * 0.32, 0.045, 0.18, '#475761', 0.55);
            box(x + 0.02, z, width - 0.04, 0.06, 0.65, '#c5d3d3', 0.09);
        } else if (isInspectionBay) {
            for (const fraction of [0.15, 0.84]) {
                box(x + width * fraction, z + 0.1, 0.025, depth - 0.2, 0.01, '#fff8df', 0.09);
            }
        } else {
            box(x, z, width, 0.07, 0.58, '#c8d4d2', 0.09);
            box(x, z, 0.055, depth, 0.36, '#dbe1dc', 0.09);
            if (id === '25') {
                box(x + width * 0.18, z + 0.12, width * 0.64, 0.28, 0.65, '#769291', 0.09);
                box(x + width * 0.28, z + 0.4, width * 0.44, 0.02, 0.17, '#354751', 0.47);
            }
        }
        counterMeshes.set(id, surfaces.map(mesh => ({ mesh, original: mesh.material })));
    }

    if (places.length) {
        box(0, 0, 22, 6.3, 0.13, '#b3c2c3', -0.34);
        box(0, 0, 22, 6.3, 0.06, '#d8dcd4', -0.21);
        box(0.26, 0.99, 17.58, 3.72, 0.18, '#afb9bb', -0.18);
        const floor = box(0.36, 1.08, 17.08, 3.5, 0.04, '#faf6ed');
        const tile = document.createElement('canvas');
        tile.width = tile.height = 64;
        const paint = tile.getContext('2d');
        paint.fillStyle = '#fcfaf5';
        paint.fillRect(0, 0, 64, 64);
        paint.strokeStyle = '#d0ccc2';
        paint.strokeRect(0, 0, 64, 64);
        const tiles = new THREE.CanvasTexture(tile);
        tiles.colorSpace = THREE.SRGBColorSpace;
        tiles.wrapS = tiles.wrapT = THREE.RepeatWrapping;
        tiles.repeat.set(34, 7);
        floor.material.map = tiles;
        box(0.30, 1.02, 17.2, 0.09, 1.02, '#c6d6d7');
        box(0.30, 1.02, 0.08, 3.5, 0.68, '#d8e0dc');
        box(17.44, 1.02, 0.08, 3.5, 0.68, '#d8e0dc');
        for (const [x, width] of [[0.36, 5.45], [6.81, 1.41], [9.37, 8.07]]) {
            box(x, 4.51, width, 0.09, 0.18, '#c7d3ce');
        }
        for (const [x, width] of [[5.81, 1], [8.22, 1.15]]) {
            box(x, 4.5, width, 0.48, 0.08, '#c2ccd0', -0.08);
            box(x, 4.98, width, 0.15, 0.05, '#ccd4d5', -0.13);
        }
        sign('PINTU MASUK', 8.75, 5.6, 2.1);
        sign('PINTU KELUAR', 6.3, 5.6, 2.1);
        sign('GEDUNG PELAYANAN', 8.8, 0.2, 4.7);
        sign('AREA LUAR', 20, 0.2, 3);
        places.forEach(buildPlace);
        for (const [x, z] of [[2.75, 2.79], [3.5, 2.79], [11.1, 2.79], [11.85, 2.79]]) {
            box(x + 0.06, z + 0.04, 0.06, 0.15, 0.16, '#56666c', 0.04);
            box(x + 0.50, z + 0.04, 0.06, 0.15, 0.16, '#56666c', 0.04);
            box(x, z, 0.62, 0.22, 0.06, '#849d9c', 0.20);
            box(x, z, 0.62, 0.05, 0.22, '#849d9c', 0.24);
        }
        for (const [x, z] of [[20.4, 1.13], [21, 0.99]]) {
            box(x - 0.04, z - 0.04, 0.08, 0.08, 0.55, '#887964', -0.15);
            const canopy = new THREE.Mesh(new THREE.IcosahedronGeometry(0.32, 1), material('#99b29a'));
            canopy.position.set(x, 0.53, z);
            canopy.castShadow = true;
            scene.add(canopy);
        }
        renderer.shadowMap.needsUpdate = true;
    }

    const arrows = [];
    for (const step of route) {
        const points = step.path.map(point => new THREE.Vector3(point.x, 0.12, point.z));
        for (let i = 1; i < points.length; i++) {
            const direction = points[i].clone().sub(points[i - 1]);
            const length = direction.length();
            if (length > 0) {
                const head = i === points.length - 1 ? Math.min(length, 0.18) : 0;
                const arrow = new THREE.ArrowHelper(direction.normalize(), points[i - 1], length, '#637d93', head, head);
                arrows.push({ arrow, index: step.index });
                scene.add(arrow);
            }
        }
    }

    let frame = 0;
    let disposed = false;
    let transition = null;
    let activeIndex = 0;
    const projected = new THREE.Vector3();

    function render() {
        if (disposed) {
            return;
        }
        renderer.render(scene, camera);
        locations.forEach((location, index) => {
            projected.set(location.x, 1.15, location.z).project(camera);
            const pin = pins.querySelectorAll('[data-map-pin]')[index];
            const left = (projected.x + 1) * host.clientWidth / 2;
            const top = (1 - projected.y) * host.clientHeight / 2;
            pin.style.transform = `translate(${left}px, ${top}px) translate(-50%, -50%)`;
            pin.hidden = Math.abs(projected.x) > 1 || Math.abs(projected.y) > 1 || projected.z > 1;
        });
    }

    function stopTransition() {
        cancelAnimationFrame(frame);
        transition = null;
    }

    function moveTo(target, zoom, animate) {
        stopTransition();
        const startTarget = controls.target.clone();
        const startPosition = camera.position.clone();
        const endPosition = target.clone().add(camera.position.clone().sub(controls.target));
        const startZoom = camera.zoom;
        const duration = animate && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 450 : 0;
        transition = performance.now();

        function tick(now) {
            const progress = duration ? Math.min((now - transition) / duration, 1) : 1;
            const eased = 1 - Math.pow(1 - progress, 3);
            controls.target.lerpVectors(startTarget, target, eased);
            camera.position.lerpVectors(startPosition, endPosition, eased);
            camera.zoom = startZoom + (zoom - startZoom) * eased;
            camera.updateProjectionMatrix();
            controls.update();
            render();
            if (progress < 1) {
                frame = requestAnimationFrame(tick);
            }
        }
        frame = requestAnimationFrame(tick);
    }

    function resize() {
        const width = host.clientWidth;
        const height = host.clientHeight;
        const aspect = width / Math.max(height, 1);
        const halfWidth = Math.max(worldWidth / 2 + 1, 3.9 * aspect);
        camera.left = -halfWidth;
        camera.right = halfWidth;
        camera.top = halfWidth / aspect;
        camera.bottom = -halfWidth / aspect;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height);
        render();
    }

    function contextLost(event) {
        event.preventDefault();
        onContextLost();
    }
    controls.addEventListener('change', render);
    controls.addEventListener('start', stopTransition);
    renderer.domElement.addEventListener('webglcontextlost', contextLost);
    const observer = new ResizeObserver(resize);
    observer.observe(host);
    resize();

    return {
        select(index, focus) {
            activeIndex = index;
            const location = route[activeIndex].location;
            counterMeshes.forEach((surfaces, id) => {
                const active = id === location.placeId || location.placeIds.includes(id);
                surfaces.forEach(({ mesh, original }) => {
                    mesh.material = active ? material('#1677ff') : original;
                });
            });
            arrows.forEach(item => item.arrow.setColor(item.index === index ? '#1677ff' : '#637d93'));
            if (focus && location.mapped) {
                moveTo(new THREE.Vector3(location.x, 0, location.z), host.clientWidth < 600 ? 3.2 : 2, true);
            } else if (focus) {
                moveTo(center, 1, true);
            }
            render();
        },
        overview() {
            moveTo(center, 1, true);
        },
        zoom(factor) {
            moveTo(controls.target.clone(), Math.max(1, Math.min(5, camera.zoom * factor)), true);
        },
        dispose() {
            disposed = true;
            stopTransition();
            observer.disconnect();
            controls.dispose();
            renderer.domElement.removeEventListener('webglcontextlost', contextLost);
            const geometries = new Set();
            const sceneMaterials = new Set(materials.values());
            scene.traverse((object) => {
                if (object.geometry) {
                    geometries.add(object.geometry);
                }
                if (object.material) {
                    sceneMaterials.add(object.material);
                }
            });
            geometries.forEach((geometry) => geometry.dispose());
            sceneMaterials.forEach((item) => {
                item.map?.dispose();
                item.dispose();
            });
            sunlight.shadow.dispose();
            renderer.dispose();
            renderer.domElement.remove();
        },
    };
}
