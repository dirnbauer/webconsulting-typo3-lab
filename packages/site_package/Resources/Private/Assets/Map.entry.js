import { map, marker, divIcon, tileLayer, control } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import './Map.css';

function showMap(element) {
    const { lat, lng, zoom, tiles, marker: exact, zoomIn, zoomOut } = element.dataset;
    const center = [Number(lat), Number(lng)];
    const level = Number(zoom);
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const view = map(element, {
        zoomControl: false, scrollWheelZoom: false, zoomAnimation: !reduced,
        fadeAnimation: !reduced, inertia: !reduced, maxBoundsViscosity: 1,
        minZoom: Math.max(2, level - 3), maxZoom: Math.min(19, level + 3),
    });
    // Keep panning within two initial tiles of the location. The external
    // link opens the full map. At low zoom the viewport may exceed the bounds.
    const origin = view.project(center, level);
    const bounds = [view.unproject(origin.subtract([512, 512]), level), view.unproject(origin.add([512, 512]), level)];
    view.setView(center, level).setMaxBounds(bounds);
    view.attributionControl.setPrefix(false);
    control.zoom({ position: 'topright', zoomInTitle: zoomIn, zoomOutTitle: zoomOut }).addTo(view);
    const layer = tileLayer(tiles + '/{z}/{x}/{y}', {
        noWrap: true, updateWhenIdle: true, referrerPolicy: 'origin',
        attribution: '© <a href="https://www.openstreetmap.org/copyright" rel="noreferrer">OpenStreetMap</a> contributors',
    });
    layer.on('tileload', () => element.classList.add('lab-map--ready'));
    layer.addTo(view);
    if (exact === '1') {
        marker(center, {
            interactive: false, keyboard: false,
            icon: divIcon({ className: 'lab-map__pin', iconSize: [28, 28], iconAnchor: [14, 34] }),
        }).addTo(view);
    }
    new ResizeObserver(() => view.invalidateSize({ animate: false })).observe(element);
}

const observer = new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
        if (!isIntersecting) continue;
        observer.unobserve(target);
        showMap(target);
    }
});
document.querySelectorAll('.lab-map[data-tiles]').forEach(element => observer.observe(element));
