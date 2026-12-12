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
    const worldWidth = 24;
    const center = new THREE.Vector3(worldWidth / 2, 0.25, 4.45);
    const cameraOffset = new THREE.Vector3(-3.8, 17, 17);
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

    scene.add(new THREE.HemisphereLight(0xfffcf4, 0x9caaa6, 1.4));
    const sunlight = new THREE.DirectionalLight(0xfff3de, 1.9);
    sunlight.position.set(3, 15, 13);
    sunlight.target.position.copy(center);
    scene.add(sunlight.target);
    sunlight.castShadow = true;
    Object.assign(sunlight.shadow.camera, { left: -15, right: 15, top: 11, bottom: -11, far: 45 });
    sunlight.shadow.camera.updateProjectionMatrix();
    sunlight.shadow.mapSize.set(2048, 1024);
    sunlight.shadow.normalBias = 0.015;
    sunlight.shadow.intensity = 0.55;
    scene.add(sunlight);

    const materials = new Map();
    function material(color) {
        if (!materials.has(color)) {
            materials.set(color, new THREE.MeshLambertMaterial({ color }));
        }
        return materials.get(color);
    }

    const boxGeometry = new THREE.BoxGeometry(1, 1, 1);
    function box(x, z, width, depth, height, color, elevation = 0) {
        const mesh = new THREE.Mesh(boxGeometry, material(color));
        mesh.scale.set(width, height, depth);
        mesh.position.set(x + width / 2, elevation + height / 2, z + depth / 2);
        mesh.castShadow = height > 0.06;
        mesh.receiveShadow = true;
        scene.add(mesh);
        return mesh;
    }

    function sign(text, x, z, width, fontSize = 28, elevation = 0.8) {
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
        sprite.position.set(x, elevation, z);
        sprite.scale.set(width, width * 80 / canvas.width, 1);
        scene.add(sprite);
    }

    function inspectionVehicle(place) {
        const motor = place.id === '2';
        const x = place.x + place.width * (motor ? 0.22 : 0.5);
        const z = place.z + place.depth * 0.65;
        const wheelRadius = motor ? 0.12 : 0.14;
        const wheels = new THREE.CylinderGeometry(wheelRadius, wheelRadius, motor ? 0.07 : 0.1, 12);
        for (const axle of [-1, 1]) {
            for (const side of motor ? [0] : [-1, 1]) {
                const wheel = new THREE.Mesh(wheels, material('#364348'));
                if (motor) {
                    wheel.rotation.x = Math.PI / 2;
                } else {
                    wheel.rotation.z = Math.PI / 2;
                }
                wheel.position.set(x + (motor ? axle * 0.28 : side * 0.32), 0.10 + wheelRadius, z + (motor ? 0 : axle * 0.42));
                wheel.castShadow = true;
                scene.add(wheel);
            }
        }
        if (motor) {
            box(x - 0.25, z - 0.07, 0.49, 0.14, 0.12, '#598781', 0.23);
            box(x - 0.19, z - 0.075, 0.24, 0.15, 0.05, '#444f54', 0.35);
            box(x + 0.16, z - 0.02, 0.04, 0.04, 0.20, '#53636a', 0.31);
            box(x + 0.16, z - 0.11, 0.04, 0.22, 0.04, '#43525a', 0.50);
        } else {
            box(x - 0.31, z - 0.66, 0.62, 1.32, 0.24, '#91acb3', 0.22);
            box(x - 0.26, z - 0.37, 0.52, 0.73, 0.20, '#546d77', 0.46);
            box(x - 0.26, z - 0.27, 0.52, 0.51, 0.045, '#c0cdca', 0.66);
        }
    }

    const counterMeshes = new Map();
    function buildPlace(place) {
        const { id, x, z, width, depth } = place;
        const isDesk = (Number(id) >= 6 && Number(id) <= 21) || ['26', '27', '28', '3', '31', '32'].includes(id);
        const isInspectionBay = id === '1' || id === '2';
        const isDriveLane = id === '33' || id === '34';
        const baseColor = isInspectionBay || isDriveLane ? '#a3b1b2' : '#e5e6df';
        const floor = box(x, z, width, depth, 0.05, baseColor, 0.04);
        const surfaces = [floor];
        if (isDesk) {
            const deskZ = z + depth * 0.55;
            box(x + 0.06, deskZ, width - 0.12, depth * 0.3, 0.33, '#a69481', 0.09);
            surfaces.push(box(x + 0.02, deskZ - 0.02, width - 0.04, depth * 0.34, 0.06, '#f2e9db', 0.42));
            box(x + width * 0.48, deskZ + 0.08, 0.05, 0.05, 0.08, '#596875', 0.48);
            box(x + width * 0.35, deskZ + 0.06, width * 0.32, 0.045, 0.18, '#475761', 0.55);
            box(x + 0.02, z, width - 0.04, 0.06, 0.65, '#c5d3d3', 0.09);
            box(x + 0.05, z, width - 0.10, 0.08, 0.09, '#527879', 0.74);
            box(x + 0.09, deskZ + depth * 0.3, width - 0.18, 0.025, 0.06, '#567978', 0.29);
            if (id === '31' || id === '32') {
                for (const postX of [x + 0.09, x + width - 0.14]) {
                    box(postX, z + 0.06, 0.05, 0.05, 0.96, '#687e7c', 0.09);
                }
                box(x, z, width, depth * 0.46, 0.075, '#668e89', 1.05);
            }
        } else if (isInspectionBay) {
            for (const fraction of [0.15, 0.84]) {
                box(x + width * fraction, z + 0.1, 0.025, depth - 0.2, 0.01, '#fff8df', 0.09);
            }
            // Leave the front open so the inspection floor remains visible from above.
            for (const postX of [x + 0.12, x + width - 0.17]) {
                box(postX, z + 0.06, 0.05, 0.08, 0.79, '#526d70', 0.09);
            }
            box(x, z, width, depth * 0.32, 0.07, '#729591', 0.88);
            inspectionVehicle(place);
        } else if (isDriveLane) {
            for (const edge of [z, z + depth - 0.05]) {
                box(x, edge, width, 0.05, 0.09, '#c6ceca', 0.05);
            }
            for (let stripe = 0.25; stripe < width - 0.5; stripe += 0.85) {
                box(x + stripe, z + depth / 2, 0.42, 0.035, 0.012, '#fff9df', 0.095);
            }
        } else {
            box(x, z, width, 0.07, 0.58, '#c8d4d2', 0.09);
            box(x, z, 0.055, depth, 0.36, '#dbe1dc', 0.09);
            if (id === '25') {
                box(x + width * 0.18, z + 0.12, width * 0.64, 0.28, 0.65, '#769291', 0.09);
                box(x + width * 0.28, z + 0.4, width * 0.44, 0.02, 0.17, '#354751', 0.47);
            }
        }
        if (place.label) {
            const labelWidth = Math.min(width * 1.2, 0.17 * place.label.length + 0.32);
            const labelZ = isDriveLane ? z + depth / 2 : z + 0.08;
            const elevation = isDriveLane ? 0.15 : (isDesk || isInspectionBay ? 1.18 : 0.76);
            sign(place.label, x + width / 2, labelZ, labelWidth, 32, elevation);
        }
        counterMeshes.set(id, surfaces.map(mesh => ({ mesh, original: mesh.material })));
    }

    if (places.length) {
        box(0, 0, worldWidth, 8.9, 0.24, '#9eafad', -0.45);
        box(0, 0, worldWidth, 8.9, 0.25, '#d8dcd4', -0.21);
        box(1.57, 0.52, 17.36, 5.11, 0.11, '#afb9bb', -0.07);
        const floor = box(1.65, 0.60, 17.20, 4.95, 0.04, '#faf6ed', 0.006);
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
        tiles.repeat.set(34, 10);
        floor.material.map = tiles;
        box(1.65, 0.60, 17.2, 0.11, 1.16, '#c6d6d7');
        box(1.65, 0.60, 17.2, 0.14, 0.07, '#92aba9', 1.16);
        box(1.65, 0.60, 0.08, 4.95, 0.68, '#d8e0dc');
        box(18.77, 0.60, 0.08, 4.95, 0.68, '#d8e0dc');
        for (const [x, width] of [[1.65, 0.44], [3.09, 3.70], [7.79, 1.18], [10.13, 8.72]]) {
            box(x, 5.5, width, 0.09, 0.18, '#c7d3ce');
        }
        for (const [x, width] of [[2.09, 1], [6.79, 1], [8.97, 1.16]]) {
            box(x, 5.50, width, 0.25, 0.06, '#c2ccd0', 0.04);
            box(x, 5.75, width, 0.15, 0.03, '#ccd4d5', 0.04);
        }
        sign('MASUK BANK JATIM', 2.59, 5.92, 1.85);
        sign('PINTU MASUK', 9.55, 5.92, 1.55);
        sign('PINTU KELUAR', 7.29, 5.92, 1.55);
        sign('GEDUNG PELAYANAN', 10.25, 0.60, 3.4, 32, 1.48);
        sign('AREA LUAR', 21.5, 0.45, 2.0);
        places.forEach(buildPlace);
        for (const [x, z] of [[4.55, 3.32], [5.32, 3.32], [10, 3.17], [10.77, 3.17]]) {
            box(x + 0.06, z + 0.04, 0.06, 0.15, 0.16, '#56666c', 0.04);
            box(x + 0.50, z + 0.04, 0.06, 0.15, 0.16, '#56666c', 0.04);
            box(x, z, 0.62, 0.22, 0.06, '#849d9c', 0.20);
            box(x, z, 0.62, 0.05, 0.22, '#849d9c', 0.24);
        }
        for (const [x, z] of [[22.5, 1.88], [23.1, 2.08]]) {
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
        const halfWidth = Math.max(worldWidth / 2 + 1, 5.55 * aspect);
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
