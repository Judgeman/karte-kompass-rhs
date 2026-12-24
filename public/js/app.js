(() => {
    'use strict';

    const SVG = 'http://www.w3.org/2000/svg';
    const norm = (deg) => ((deg % 360) + 360) % 360;

    /* ---------- Kompassring ---------- */

    function svg(tag, attributes, text) {
        const node = document.createElementNS(SVG, tag);
        for (const [key, value] of Object.entries(attributes)) node.setAttribute(key, value);
        if (text !== undefined) node.textContent = text;
        return node;
    }

    /** Kompassring mit 5°-Teilung. Der Pfeil lässt sich über setAngle(grad) drehen. */
    function createDial() {
        const root = svg('svg', { viewBox: '-120 -120 240 240', class: 'dial' });
        root.append(
            svg('circle', { r: 118, class: 'face' }),
            svg('circle', { r: 105, class: 'ring' }),
            svg('circle', { r: 118, class: 'edge' }),
            svg('circle', { r: 92, class: 'edge' }),
        );
        const cardinals = { 0: 'N', 90: 'O', 180: 'S', 270: 'W' };
        for (let deg = 0; deg < 360; deg += 5) {
            const major = deg % 30 === 0;
            const rad = (deg * Math.PI) / 180;
            const [x, y] = [Math.sin(rad), -Math.cos(rad)];
            const inner = major ? 110 : deg % 10 === 0 ? 112 : 115;
            root.append(svg('line', {
                x1: x * inner, y1: y * inner, x2: x * 118, y2: y * 118, class: major ? 'tick major' : 'tick',
            }));
            if (major) root.append(svg('text', { x: x * 101, y: y * 101 }, deg));
            if (deg in cardinals) {
                root.append(svg('text', { x: x * 80, y: y * 80, class: deg ? 'cardinal' : 'cardinal north' }, cardinals[deg]));
            }
        }
        const needle = svg('g', { class: 'needle' });
        needle.append(
            svg('line', { y1: 0, y2: -104 }),
            svg('path', { d: 'M0 -118 l7 20 h-14 z' }),
            svg('line', { y1: -30, y2: -116, class: 'grab' }),
        );
        root.append(needle);

        let angle = 0;
        return {
            root,
            needle,
            get angle() { return angle; },
            setAngle(deg) {
                angle = norm(deg);
                needle.setAttribute('transform', `rotate(${angle})`);
            },
        };
    }

    function makeTurnable(dial) {
        const { root, needle } = dial;
        const turn = (deg) => {
            dial.setAngle(deg);
            needle.setAttribute('aria-valuenow', Math.round(dial.angle) % 360);
        };
        needle.setAttribute('tabindex', '0');
        needle.setAttribute('role', 'slider');
        needle.setAttribute('aria-label', 'Richtungspfeil, mit den Pfeiltasten drehen');
        needle.setAttribute('aria-valuemin', '0');
        needle.setAttribute('aria-valuemax', '359');
        turn(0);

        needle.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            needle.focus({ preventScroll: true });
            needle.setPointerCapture(event.pointerId);
        });
        needle.addEventListener('pointermove', (event) => {
            if (!needle.hasPointerCapture(event.pointerId)) return;
            const box = root.getBoundingClientRect();
            const dx = event.clientX - (box.left + box.width / 2);
            const dy = event.clientY - (box.top + box.height / 2);
            turn((Math.atan2(dx, -dy) * 180) / Math.PI);
        });
        needle.addEventListener('keydown', (event) => {
            const step = { ArrowRight: 1, ArrowUp: 1, ArrowLeft: -1, ArrowDown: -1, PageUp: 10, PageDown: -10 }[event.key];
            if (!step) return;
            event.preventDefault();
            event.stopPropagation();
            turn(dial.angle + step);
        });
    }

    /* ---------- Karte ---------- */

    function createMap(element) {
        const tiles = JSON.parse(document.body.dataset.tiles);
        const map = L.map(element, { maxZoom: tiles.max_zoom, scrollWheelZoom: true });
        map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
        L.tileLayer(tiles.tile_url, { attribution: tiles.attribution, maxZoom: tiles.max_zoom }).addTo(map);
        L.control.scale({ imperial: false }).addTo(map);
        addGrid(map);
        return map;
    }

    function formatDegrees(minutes, positive, negative, decimals) {
        const abs = Math.abs(minutes);
        // Erst runden, damit nie 60,0' entsteht
        const total = Number(abs.toFixed(decimals));
        const deg = Math.floor(total / 60);
        const min = (total - deg * 60).toFixed(decimals).replace('.', ',');
        return `${minutes < 0 ? negative : positive} ${deg}°${total % 60 === 0 && decimals === 0 ? '' : ` ${min}'`}`;
    }

    /** Koordinatengitter in Grad und Minuten, dessen Weite sich dem Zoom anpasst. */
    function addGrid(map) {
        const steps = [0.05, 0.1, 0.2, 0.5, 1, 2, 5, 10, 30, 60, 120, 300, 600, 1800];
        const layer = L.layerGroup().addTo(map);
        const style = { color: '#1f658f', weight: 1, opacity: 0.65, interactive: false };

        const stepFor = (pixelsPerMinute, minPixels) =>
            steps.find((step) => step * pixelsPerMinute >= minPixels) ?? steps[steps.length - 1];
        const decimalsFor = (step) => (step < 0.1 ? 2 : step < 1 ? 1 : 0);
        const label = (text, position, anchor) => L.marker(position, {
            interactive: false,
            keyboard: false,
            icon: L.divIcon({ className: 'grid-label', html: text, iconSize: null, iconAnchor: anchor }),
        }).addTo(layer);

        function draw() {
            layer.clearLayers();
            const size = map.getSize();
            if (!size.x || !size.y) return;
            const bounds = map.getBounds();
            const south = Math.max(bounds.getSouth(), -85);
            const north = Math.min(bounds.getNorth(), 85);
            const west = bounds.getWest();
            const east = bounds.getEast();

            const latStep = stepFor(size.y / ((north - south) * 60), 70);
            for (let i = Math.ceil((south * 60) / latStep); i * latStep <= north * 60; i++) {
                const lat = (i * latStep) / 60;
                L.polyline([[lat, west], [lat, east]], style).addTo(layer);
                const y = map.latLngToContainerPoint([lat, west]).y;
                if (y < size.y - 60 && y > 90) {
                    label(formatDegrees(i * latStep, 'N', 'S', decimalsFor(latStep)), map.containerPointToLatLng([4, y]), [0, 9]);
                }
            }

            const lngStep = stepFor(size.x / ((east - west) * 60), 95);
            for (let i = Math.ceil((west * 60) / lngStep); i * lngStep <= east * 60; i++) {
                const lng = (i * lngStep) / 60;
                L.polyline([[south, lng], [north, lng]], style).addTo(layer);
                const x = map.latLngToContainerPoint([south, lng]).x;
                if (x > 85 && x < size.x - 40) {
                    label(formatDegrees(i * lngStep, 'E', 'W', decimalsFor(lngStep)), map.containerPointToLatLng([x, 6]), [30, 0]);
                }
            }
        }

        map.on('moveend resize', draw);
        map.whenReady(draw);
    }

    /** Fadenkreuz-Markierung; die Mitte des Kreises ist der genaue Punkt. */
    function pin(position, text, options = {}) {
        const html = `<svg width="26" height="26" viewBox="-13 -13 26 26" aria-hidden="true">
            <circle r="9" fill="none" stroke="#fff" stroke-width="6"/><circle r="9" fill="none" stroke="#b92a24" stroke-width="3"/>
            <circle r="2" fill="#b92a24" stroke="#fff"/></svg>`;
        const marker = L.marker(position, {
            icon: L.divIcon({ className: 'pin', html, iconSize: [26, 26] }),
            title: text ?? '',
            alt: text ?? 'Markierung',
            ...options,
        });
        if (text) {
            marker.bindTooltip(text, { permanent: true, direction: 'bottom', offset: [0, 12], className: 'pin-label' });
        }
        return marker;
    }

    function setupTaskMap(element) {
        const data = JSON.parse(element.dataset.map);
        const map = createMap(element);

        if (element.dataset.taskMap === 'bearing') {
            const dialSize = map.getSize().x < 500 ? 220 : 240;
            // Am Standort genug Rand lassen, damit der ganze Ring sichtbar ist
            const ring = dialSize / 2 + 5;
            const targetIsEast = data.to[1] >= data.from[1];
            map.fitBounds([data.from, data.to], {
                paddingTopLeft: [targetIsEast ? ring : 45, ring],
                paddingBottomRight: [targetIsEast ? 45 : ring, ring],
            });
            const dial = createDial();
            makeTurnable(dial);
            const holder = document.createElement('div');
            holder.append(dial.root);
            holder.style.cssText = 'width:100%;height:100%';
            const compass = L.marker(data.from, {
                keyboard: false,
                icon: L.divIcon({ className: 'compass', html: holder, iconSize: [dialSize, dialSize] }),
            }).addTo(map);
            L.DomEvent.disableClickPropagation(compass.getElement());
            pin(data.from, null, { interactive: false }).addTo(map);
            pin(data.to, 'Ziel', { interactive: false }).addTo(map);
            return;
        }

        map.setView([data.view.lat, data.view.lng], data.view.zoom);

        if (data.marker) {
            pin(data.marker, null, { interactive: false }).addTo(map);
            return;
        }

        const form = element.closest('form');
        const { lat, lng } = form.elements;
        let marker = null;
        const place = (position) => {
            const point = L.latLng(position).wrap();
            lat.value = point.lat.toFixed(6);
            lng.value = point.lng.toFixed(6);
            if (marker) {
                marker.setLatLng(position);
                return;
            }
            marker = pin(position, 'Dein Punkt', { draggable: true }).addTo(map);
            marker.on('dragend', () => place(marker.getLatLng()));
        };
        if (lat.value && lng.value) place([Number(lat.value), Number(lng.value)]);
        map.on('click', (event) => place(event.latlng));
    }

    /* ---------- Aufgabenformular im Adminbereich ---------- */

    function setupAdminMap(element) {
        const fieldset = element.closest('fieldset');
        const input = (key) => fieldset.querySelector(`[name="config[${key}]"]`);
        const map = createMap(element);
        const isBearing = element.dataset.adminMap === 'bearing';
        const points = (isBearing
            ? [['from_lat', 'from_lng', 'Standort'], ['to_lat', 'to_lng', 'Ziel']]
            : [['lat', 'lng', 'Gesuchter Punkt']]
        ).map(([latKey, lngKey, text]) => ({ lat: input(latKey), lng: input(lngKey), text, marker: null }));

        const show = (point) => {
            const position = [point.lat.valueAsNumber, point.lng.valueAsNumber];
            if (position.some(Number.isNaN)) return;
            if (point.marker) {
                point.marker.setLatLng(position);
                return;
            }
            point.marker = pin(position, point.text, { draggable: true }).addTo(map);
            point.marker.on('dragend', () => write(point, point.marker.getLatLng()));
        };
        const write = (point, position) => {
            const wrapped = position.wrap();
            point.lat.value = wrapped.lat.toFixed(6);
            point.lng.value = wrapped.lng.toFixed(6);
            show(point);
        };

        if (isBearing) {
            map.setView([51.2, 10.3], 6);
        } else {
            map.setView([Number(input('view_lat').value), Number(input('view_lng').value)], Number(input('view_zoom').value));
            map.on('moveend', () => {
                const center = map.getCenter().wrap();
                input('view_lat').value = center.lat.toFixed(6);
                input('view_lng').value = center.lng.toFixed(6);
                input('view_zoom').value = map.getZoom();
            });
        }

        points.forEach((point) => {
            show(point);
            [point.lat, point.lng].forEach((field) => field.addEventListener('change', () => show(point)));
        });
        if (isBearing && points.every((point) => point.marker)) {
            map.fitBounds(points.map((point) => point.marker.getLatLng()), { padding: [60, 60] });
        }

        map.on('click', (event) => {
            const free = points.find((point) => !point.marker);
            // Bei zwei Punkten nur noch verschieben, sonst wäre unklar, welcher gemeint ist
            if (free) write(free, event.latlng);
            else if (!isBearing) write(points[0], event.latlng);
        });
    }

    function setupTaskForm(form) {
        const type = form.elements.type;
        const hint = form.querySelector('[data-type-hint]');
        const update = () => {
            hint.textContent = type.selectedOptions[0].dataset.hint;
            form.querySelectorAll('[data-types]').forEach((fieldset) => {
                const active = fieldset.dataset.types.split(' ').includes(type.value);
                fieldset.hidden = !active;
                fieldset.disabled = !active;
                const element = fieldset.querySelector('[data-admin-map]');
                // Leaflet braucht ein sichtbares Element, deshalb erst jetzt anlegen
                if (active && element && !element.dataset.ready) {
                    element.dataset.ready = '1';
                    setupAdminMap(element);
                }
            });
        };
        type.addEventListener('change', update);
        update();
    }

    /* ---------- Start ---------- */

    document.querySelectorAll('[data-dial-preview]').forEach((element) => {
        const dial = createDial();
        dial.setAngle(42);
        element.append(dial.root);
    });
    document.querySelectorAll('[data-task-map]').forEach(setupTaskMap);
    document.querySelectorAll('[data-task-form]').forEach(setupTaskForm);
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
})();
