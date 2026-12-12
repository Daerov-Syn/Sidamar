export function createFlatMap({ host, pins, places, locations, route }) {
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    host.append(canvas);
    const context = canvas.getContext('2d');
    const worldWidth = 24;
    const overviewCenter = { x: worldWidth / 2, z: 4.45 };
    let activeIndex = 0;
    let zoom = 1;
    let center = overviewCenter;

    function draw() {
        const width = host.clientWidth;
        const height = host.clientHeight;
        const ratio = Math.min(devicePixelRatio || 1, 1.5);
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        canvas.style.width = `${width}px`;
        canvas.style.height = `${height}px`;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.fillStyle = '#edf5fc';
        context.fillRect(0, 0, width, height);
        const scale = Math.min(width / worldWidth, height / 10) * zoom;
        const project = (x, z) => [width / 2 + (x - center.x) * scale, height / 2 + (z - center.z) * scale];

        function rectangle(x, z, w, d, color, border = '#c3d8eb') {
            const [left, top] = project(x, z);
            context.fillStyle = color;
            context.fillRect(left, top, w * scale, d * scale);
            context.strokeStyle = border;
            context.lineWidth = 1;
            context.strokeRect(left, top, w * scale, d * scale);
        }

        function label(text, x, z, color = '#526c87', maxWidth = width) {
            const [left, top] = project(x, z);
            context.font = '600 12px Inter, sans-serif';
            context.textAlign = 'center';
            context.fillStyle = color;
            context.fillText(text, left, top, maxWidth);
        }

        if (places.length) {
            rectangle(1.65, 0.60, 17.2, 4.95, '#ffffff');
            label('GEDUNG PELAYANAN', 10.25, 0.45);
            label('AREA LUAR', 21.5, 0.55);
            label('Masuk Bank Jatim', 2.56, 5.85);
            label('Pintu masuk', 9.52, 5.85, '#0b4da2');
            label('Pintu keluar', 7.30, 5.85);
            places.forEach((place) => {
                const location = route[activeIndex]?.location;
                const active = location?.placeId === place.id || location?.placeIds.includes(place.id);
                rectangle(place.x, place.z, place.width, place.depth, active ? '#1677ff' : '#e0edf8');
                label(place.label || place.id, place.x + place.width / 2, place.z + place.depth / 2, active ? '#ffffff' : '#526c87', place.width * scale);
            });
        }

        route.forEach((step) => {
            if (!step.path.length) {
                return;
            }
            const points = step.path.map(point => project(point.x, point.z));
            context.strokeStyle = step.index === activeIndex ? '#1677ff' : '#637d93';
            context.lineWidth = 2;
            context.beginPath();
            context.moveTo(...points[0]);
            points.slice(1).forEach(point => context.lineTo(...point));
            context.stroke();
            const [x, y] = points.at(-1);
            const [previousX, previousY] = points.at(-2);
            const angle = Math.atan2(y - previousY, x - previousX);
            context.beginPath();
            context.moveTo(x - 8 * Math.cos(angle - 0.5), y - 8 * Math.sin(angle - 0.5));
            context.lineTo(x, y);
            context.lineTo(x - 8 * Math.cos(angle + 0.5), y - 8 * Math.sin(angle + 0.5));
            context.stroke();
        });

        locations.forEach((location, index) => {
            const pin = pins.querySelectorAll('[data-map-pin]')[index];
            const [left, top] = project(location.x, location.z);
            pin.style.transform = `translate(${left}px, ${top}px) translate(-50%, -50%)`;
            pin.hidden = left < 0 || left > width || top < 0 || top > height;
        });
    }

    const observer = new ResizeObserver(draw);
    observer.observe(host);
    draw();

    return {
        select(index, focus) {
            activeIndex = index;
            if (focus && route[index].location.mapped) {
                center = route[index].location;
                zoom = host.clientWidth < 600 ? 2.8 : 1.7;
            } else if (focus) {
                center = overviewCenter;
                zoom = 1;
            }
            draw();
        },
        overview() {
            center = overviewCenter;
            zoom = 1;
            draw();
        },
        zoom(factor) {
            zoom = Math.max(1, Math.min(4, zoom * factor));
            draw();
        },
        dispose() {
            observer.disconnect();
            canvas.remove();
        },
    };
}
