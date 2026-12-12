// Coordinates and room names are read from the project's existing floor-plan asset.
export function readFloorPlan(markup) {
    const document = new DOMParser().parseFromString(markup, 'text/html');

    // Only explicitly drawn links with named endpoints represent verified walking paths.
    const links = [...document.querySelectorAll('#plan polyline[data-from][data-to]')];
    return [...document.querySelectorAll('#plan .place')].map((element) => {
        const rectangle = element.querySelector('.top');
        const coordinates = element.getAttribute('transform').match(/translate\(([\d.]+)[ ,]+([\d.]+)\)/);

        return {
            id: element.dataset.id,
            label: element.dataset.label,
            paths: links.filter(link => link.dataset.from === element.dataset.id).map(link => ({
                to: link.dataset.to,
                points: Array.from(link.points, point => ({ x: point.x / 100, z: point.y / 100 })),
            })),
            name: element.getAttribute('aria-label'),
            x: Number(coordinates[1]) / 100,
            z: Number(coordinates[2]) / 100,
            width: Number(rectangle.getAttribute('width')) / 100,
            depth: Number(rectangle.getAttribute('height')) / 100,
        };
    });
}

export function locateStep(step, places) {
    const code = (step.kode_loket || '').trim().toUpperCase();
    if (code === 'CF' || code === 'FISIK') {
        const physicalAreas = places.filter((place) => ['1', '2'].includes(place.id));
        if (physicalAreas.length === 2) {
            return {
                ...physicalAreas.find(place => place.id === '2'),
                id: 'physical-areas',
                placeIds: physicalAreas.map((place) => place.id),
                name: 'Area Cek Fisik Roda 2 / Roda 4',
            };
        }
    }
    // Only unambiguous correspondences present in the supplied plan are mapped.
    const locationIds = {
        'VER-CF': '3',
        ERI: '31',
        KAS: '9',
        KSR: '9',
        Q: '10',
        L: '11',
        FISKAL: '14',
        'MUTASI-KELUAR': '15',
        DUPLIKAT: '16',
        KB: '17',
        'MUTASI-MASUK': '18',
        'BBN-2': '19',
        C: '19',
        B: '20',
        BRI: '21',
        A: '21',
        PEMANDU: '27',
        FORM: '28',
    };
    let locationId = locationIds[code];

    if (code === 'P' && /STNK/.test(step.teks) && !/BPKB/.test(step.teks)) {
        locationId = '7';
    }

    return places.find((place) => place.id === locationId) || null;
}

export function buildRoute(steps, places) {
    const locations = new Map();
    let previousPlace;
    const route = steps.map((step, index) => {
        const place = locateStep(step, places);
        const code = (step.kode_loket || '').trim().toUpperCase();
        const key = place ? `place-${place.id}` : `unplaced-${code || index}`;

        if (!locations.has(key)) {
            locations.set(key, {
                key,
                placeId: place?.id,
                placeIds: place?.placeIds || [],
                name: place?.name || step.teks,
                pinLabel: place?.id === 'physical-areas' ? place.label || place.name : place?.name || step.teks,
                x: place ? place.x + place.width / 2 : null,
                z: place ? place.z + place.depth / 2 : null,
                mapped: Boolean(place),
                steps: [],
            });
        }

        const location = locations.get(key);
        location.steps.push(index);

        const path = place && previousPlace?.paths?.find(path => path.to === place.id && path.points.length >= 2);
        previousPlace = place;
        return { ...step, index, location, path: path?.points || [] };
    });

    return { route, locations: [...locations.values()].filter((location) => location.mapped) };
}
