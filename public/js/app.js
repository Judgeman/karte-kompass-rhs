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

    function makeTurnable(dial, onTurn) {
        const { root, needle } = dial;
        const turn = (deg) => {
            dial.setAngle(deg);
            needle.setAttribute('aria-valuenow', Math.round(dial.angle) % 360);
            onTurn?.(dial.angle);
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

    /** gridMode: 'utmref' oder 'geo' */
    function createMap(element, gridMode, scaleBar = true, options = {}) {
        const tiles = JSON.parse(document.body.dataset.tiles);
        const map = L.map(element, { maxZoom: tiles.max_zoom, scrollWheelZoom: true, ...options });
        map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
        L.tileLayer(tiles.tile_url, { attribution: tiles.attribution, maxZoom: tiles.max_zoom }).addTo(map);
        if (scaleBar) L.control.scale({ imperial: false }).addTo(map);
        map.gridMode = gridMode;
        addGrid(map);
        return map;
    }

    /** Zeichnet das Koordinatengitter bei jeder Kartenbewegung neu. */
    function addGrid(map) {
        const layer = L.layerGroup().addTo(map);
        const info = L.control({ position: 'topright' });
        info.onAdd = () => L.DomUtil.create('div', 'grid-info');
        info.addTo(map);

        map.redrawGrid = () => {
            layer.clearLayers();
            info.getContainer().hidden = true;
            const size = map.getSize();
            if (!size.x || !size.y) return;
            const bounds = map.getBounds();
            const view = {
                south: bounds.getSouth(), north: bounds.getNorth(), west: bounds.getWest(), east: bounds.getEast(), size,
            };
            const showInfo = (text) => {
                info.getContainer().hidden = false;
                info.getContainer().textContent = text;
            };
            (map.gridMode === 'utmref' ? drawUtmrefGrid : drawDegreeGrid)(map, layer, view, showInfo);
        };
        map.on('moveend resize', map.redrawGrid);
        map.whenReady(map.redrawGrid);
    }

    function gridLine(layer, points, strong = false) {
        L.polyline(points, {
            color: strong ? '#143f5a' : '#1f658f', weight: strong ? 2.5 : 1, opacity: 0.7, interactive: false,
        }).addTo(layer);
    }

    /** Beschriftung an einer Pixelposition der Karte. */
    function gridLabel(map, layer, text, x, y, className = '') {
        L.marker(map.containerPointToLatLng([x, y]), {
            interactive: false,
            keyboard: false,
            icon: L.divIcon({ className: `grid-label ${className}`, html: `<span>${text}</span>`, iconSize: [0, 0] }),
        }).addTo(layer);
    }

    const LEFT = 'at-left';
    const TOP = 'at-top';
    /** Hält Beschriftungen von Zoomknöpfen, Maßstab und Planquadrat-Anzeige fern. */
    const labelFits = (size, axis, value) =>
        axis === 'x' ? value > 70 && value < size.x - 95 : value > 85 && value < size.y - 45;

    function formatDegrees(minutes, positive, negative, decimals) {
        // Erst runden, damit nie 60,0' entsteht
        const total = Number(Math.abs(minutes).toFixed(decimals));
        const deg = Math.floor(total / 60);
        const min = (total - deg * 60).toFixed(decimals).replace('.', ',');
        return `${minutes < 0 ? negative : positive} ${deg}°${total % 60 === 0 && decimals === 0 ? '' : ` ${min}'`}`;
    }

    /** Gitter in Grad und Minuten, dessen Weite sich dem Zoom anpasst */
    function drawDegreeGrid(map, layer, view) {
        const steps = [0.05, 0.1, 0.2, 0.5, 1, 2, 5, 10, 30, 60, 120, 300, 600, 1800];
        const stepFor = (pixelsPerMinute, minPixels) =>
            steps.find((step) => step * pixelsPerMinute >= minPixels) ?? steps[steps.length - 1];
        const decimalsFor = (step) => (step < 0.1 ? 2 : step < 1 ? 1 : 0);
        const south = Math.max(view.south, -85);
        const north = Math.min(view.north, 85);

        const latStep = stepFor(view.size.y / ((north - south) * 60), 70);
        for (let i = Math.ceil((south * 60) / latStep); i * latStep <= north * 60; i++) {
            const lat = (i * latStep) / 60;
            gridLine(layer, [[lat, view.west], [lat, view.east]]);
            const { y } = map.latLngToContainerPoint([lat, view.west]);
            if (labelFits(view.size, 'y', y)) {
                gridLabel(map, layer, formatDegrees(i * latStep, 'N', 'S', decimalsFor(latStep)), 4, y, LEFT);
            }
        }
        const lngStep = stepFor(view.size.x / ((view.east - view.west) * 60), 95);
        for (let i = Math.ceil((view.west * 60) / lngStep); i * lngStep <= view.east * 60; i++) {
            const lng = (i * lngStep) / 60;
            gridLine(layer, [[south, lng], [north, lng]]);
            const { x } = map.latLngToContainerPoint([south, lng]);
            if (labelFits(view.size, 'x', x)) {
                gridLabel(map, layer, formatDegrees(i * lngStep, 'E', 'W', decimalsFor(lngStep)), x, 6, TOP);
            }
        }
    }

    /**
     * UTM-Gitter mit den Ziffern, wie sie in der UTMREF-Koordinate stehen. Die Linien sind leicht
     * geneigt, weil die Karte nach geografisch Nord ausgerichtet ist und das Gitter nach Gitternord.
     */
    function drawUtmrefGrid(map, layer, view, showInfo) {
        const south = Math.max(view.south, -80);
        const north = Math.min(view.north, 84);
        const centerLat = (south + north) / 2;
        const metersPerPixel = (map.distance([centerLat, view.west], [centerLat, view.east])) / view.size.x;
        const step = map.gridStep ?? [10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000]
            .find((candidate) => candidate / metersPerPixel >= 45);
        if (!step || south >= north || view.east - view.west > 90) {
            showInfo('Für das UTMREF-Gitter näher heranzoomen');
            return;
        }
        const digitCount = 5 - Math.floor(Math.log10(step));
        const squares = [];

        for (let zone = Utmref.zone(view.west); zone <= Utmref.zone(view.east); zone++) {
            const west = Math.max(view.west, zone * 6 - 186);
            const east = Math.min(view.east, zone * 6 - 180);
            if (west >= east) continue;
            if (west > view.west) gridLine(layer, [[south, west], [north, west]], true);

            // Umgebendes UTM-Rechteck des sichtbaren Zonenteils
            const eastings = [];
            const northings = [];
            for (let i = 0; i <= 4; i++) {
                for (let j = 0; j <= 4; j++) {
                    const [e, n] = Utmref.toUtm(south + ((north - south) * i) / 4, west + ((east - west) * j) / 4, zone);
                    eastings.push(e);
                    northings.push(n);
                }
            }
            const [e0, e1] = [Math.min(...eastings), Math.max(...eastings)];
            const [n0, n1] = [Math.min(...northings), Math.max(...northings)];

            const line = (pointAt, value, axis) => {
                const points = clipToZone(Array.from({ length: 13 }, (_, i) => pointAt(i / 12)), west, east);
                if (points.length < 2) return;
                const strong = step < 100000 && value % 100000 === 0;
                gridLine(layer, points, strong);
                if (step === 100000) return;
                const pixels = points.map((point) => map.latLngToContainerPoint(point));
                const text = Utmref.digits(value, digitCount);
                if (axis === 'x') {
                    const x = crossing(pixels, 'y', 'x', 15);
                    if (x !== null && labelFits(view.size, 'x', x)) gridLabel(map, layer, text, x, 6, TOP);
                } else {
                    const y = crossing(pixels, 'x', 'y', 15);
                    if (y !== null && labelFits(view.size, 'y', y)) gridLabel(map, layer, text, 4, y, LEFT);
                }
            };
            for (let e = Math.ceil(e0 / step) * step; e <= e1; e += step) {
                line((t) => Utmref.fromUtm(e, n0 + (n1 - n0) * t, zone), e, 'x');
            }
            for (let n = Math.ceil(n0 / step) * step; n <= n1; n += step) {
                line((t) => Utmref.fromUtm(e0 + (e1 - e0) * t, n, zone), n, 'y');
            }

            // Sichtbare 100-km-Quadrate mit der Mitte ihres sichtbaren Teils
            for (let e = Math.floor(e0 / 100000) * 100000; e < e1; e += 100000) {
                for (let n = Math.floor(n0 / 100000) * 100000; n < n1; n += 100000) {
                    const [left, right] = [Math.max(e, e0), Math.min(e + 100000, e1)];
                    const [lat, lng] = Utmref.fromUtm(
                        (left + right) / 2, (Math.max(n, n0) + Math.min(n + 100000, n1)) / 2, zone,
                    );
                    if (lat < south || lat > north || lng < west || lng > east) continue;
                    squares.push({ lat, lng, width: right - left, name: `${Utmref.gridZone(lat, lng)} ${Utmref.square(e + 1, n + 1, zone)}` });
                }
            }
        }

        if (squares.length === 1) {
            showInfo(squares[0].name);
        } else {
            // Schmale Reststücke an den Zonengrenzen bleiben ohne Namen, sonst überdecken sich die Schilder
            const placed = [];
            squares.sort((a, b) => b.width - a.width).forEach(({ lat, lng, name }) => {
                const { x, y } = map.latLngToContainerPoint([lat, lng]);
                const free = placed.every((other) => Math.abs(other.x - x) > 62 || Math.abs(other.y - y) > 22);
                if (!free || x < 75 || x > view.size.x - 35 || y < 20 || y > view.size.y - 45) return;
                placed.push({ x, y });
                gridLabel(map, layer, name, x, y, 'square');
            });
        }
    }

    /** Schneidet einen Linienzug auf den Längenbereich einer Zone zu. */
    function clipToZone(points, west, east) {
        const inside = ([, lng]) => lng >= west - 1e-9 && lng <= east + 1e-9;
        const cut = (a, b) => {
            const edge = (inside(a) ? b : a)[1] < west ? west : east;
            const t = (edge - a[1]) / (b[1] - a[1]);
            return [a[0] + (b[0] - a[0]) * t, edge];
        };
        const result = [];
        points.forEach((point, i) => {
            const previous = points[i - 1];
            if (previous && inside(previous) !== inside(point)) result.push(cut(previous, point));
            else if (previous && !inside(point) && (previous[1] - west) * (point[1] - east) < 0 && (previous[1] < west) !== (point[1] < west)) {
                result.push(...[west, east].map((edge) => {
                    const t = (edge - previous[1]) / (point[1] - previous[1]);
                    return [previous[0] + (point[0] - previous[0]) * t, edge];
                }));
            }
            if (inside(point)) result.push(point);
        });
        return result;
    }

    /** Wert auf der Achse `other`, an dem der Linienzug auf der Achse `along` die Marke `at` kreuzt */
    function crossing(pixels, along, other, at) {
        for (let i = 1; i < pixels.length; i++) {
            const [a, b] = [pixels[i - 1], pixels[i]];
            if ((a[along] - at) * (b[along] - at) <= 0 && a[along] !== b[along]) {
                return a[other] + ((b[other] - a[other]) * (at - a[along])) / (b[along] - a[along]);
            }
        }
        return null;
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

    const formatCentimetres = (metres, scale) => `${(metres * 100 / scale).toFixed(1).replace('.', ',')} cm`;

    function handleIcon(color) {
        return L.divIcon({
            className: 'handle',
            iconSize: [44, 44],
            html: `<svg width="44" height="44" viewBox="-22 -22 44 44" aria-hidden="true">
                <circle r="17" fill="rgb(255 255 255 / .35)" stroke="#fff" stroke-width="7"/><circle r="17" fill="none" stroke="${color}" stroke-width="4"/>
                <path d="M-14 0H-4M4 0H14M0-14V-4M0 4V14" stroke="#143f5a" stroke-width="1.5"/></svg>`,
        });
    }

    /** Fähnchen, dessen Mastfuß auf dem genauen Punkt steht */
    function flagIcon() {
        return L.divIcon({
            className: 'handle',
            iconSize: [44, 56],
            iconAnchor: [14, 50],
            html: `<svg width="44" height="56" viewBox="-14 -50 44 56" aria-hidden="true">
                <path d="M0 0V-42" stroke="#fff" stroke-width="6" stroke-linecap="round"/><path d="M0-44L27-34 0-24Z" fill="#b92a24" stroke="#fff" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M0 0V-43" stroke="#17261e" stroke-width="2.5" stroke-linecap="round"/><circle r="4" fill="#b92a24" stroke="#fff" stroke-width="2"/></svg>`,
        });
    }

    /** Griff, der sich ziehen und mit den Pfeiltasten verschieben lässt. onMove folgt jeder Bewegung. */
    function createHandle(map, name, icon, zIndexOffset, onMove) {
        const marker = L.marker(map.getCenter(), {
            draggable: true, zIndexOffset, icon, title: name, alt: `${name}. Mit den Pfeiltasten verschieben.`,
        });
        const arrows = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] };
        marker.on('drag', onMove);
        // Leaflet legt das Element bei jedem Einblenden neu an
        marker.on('add', () => marker.getElement().addEventListener('keydown', (event) => {
            if (!arrows[event.key]) return;
            event.preventDefault();
            event.stopPropagation();
            const move = L.point(arrows[event.key]).multiplyBy(event.shiftKey ? 20 : 2);
            marker.setLatLng(map.layerPointToLatLng(map.latLngToLayerPoint(marker.getLatLng()).add(move)));
            onMove();
        }));
        return marker;
    }

    /**
     * Lineal mit zwei Enden, das die Strecke in Zentimetern einer gedruckten Karte anzeigt.
     * getScale liefert deren Maßstabszahl, onChange bekommt Zentimeter als Text und Meter in der Natur.
     */
    function createRuler(map, getScale, onChange) {
        const layer = L.layerGroup();
        const body = L.polyline([], { color: '#fff', weight: 12, opacity: .85, interactive: false }).addTo(layer);
        const marks = L.polyline([], { color: '#143f5a', weight: 2, interactive: false }).addTo(layer);
        const label = L.tooltip({ permanent: true, direction: 'top', offset: [0, -10], className: 'ruler-label' });
        const draw = () => {
            if (!map.hasLayer(layer)) return;
            const [start, end] = ends.map((marker) => marker.getLatLng());
            const [a, b] = [start, end].map((position) => map.latLngToLayerPoint(position));
            const metres = map.distance(start, end);
            const centimetres = metres * 100 / getScale();
            const length = a.distanceTo(b);
            const lines = [[start, end]];
            // Striche für jeden vollen Zentimeter, solange sie sich nicht drängen
            if (length / centimetres >= 5) {
                const step = b.subtract(a).divideBy(centimetres);
                const side = L.point(-step.y, step.x).divideBy(length / centimetres);
                for (let i = 0; i <= centimetres; i += 1) {
                    const tick = a.add(step.multiplyBy(i));
                    const reach = side.multiplyBy(i % 5 === 0 ? 6 : 4);
                    lines.push([tick.subtract(reach), tick.add(reach)].map((point) => map.layerPointToLatLng(point)));
                }
            }
            body.setLatLngs([start, end]);
            marks.setLatLngs(lines);
            const text = formatCentimetres(metres, getScale());
            label.setLatLng(map.layerPointToLatLng(a.add(b).divideBy(2))).setContent(text);
            if (!layer.hasLayer(label)) layer.addLayer(label);
            onChange(text, metres);
        };
        const ends = ['linkes', 'rechtes'].map((side) => createHandle(map, `Lineal, ${side} Ende`, handleIcon('#1f658f'), 1000, draw).addTo(layer));
        /** Holt das Lineal in den Ausschnitt, height ist der Anteil von oben */
        const reset = (height) => {
            const { x, y } = map.getSize();
            ends[0].setLatLng(map.containerPointToLatLng([x * .25, y * height]));
            ends[1].setLatLng(map.containerPointToLatLng([x * .75, y * height]));
            draw();
        };
        map.on('click', ({ latlng }) => {
            if (!map.hasLayer(layer)) return;
            const distance = (marker) => map.distance(marker.getLatLng(), latlng);
            (distance(ends[0]) <= distance(ends[1]) ? ends[0] : ends[1]).setLatLng(latlng);
            draw();
        });
        map.on('zoomend', draw);
        return { layer, draw, reset };
    }

    /** Kompassring mit drehbarem Pfeil. onTurn bekommt die Richtung in Grad. */
    function createCompass(position, size, onTurn) {
        const dial = createDial();
        makeTurnable(dial, onTurn);
        const holder = document.createElement('div');
        holder.append(dial.root);
        holder.style.cssText = 'width:100%;height:100%';
        const marker = L.marker(position, {
            keyboard: false,
            icon: L.divIcon({ className: 'compass', html: holder, iconSize: [size, size] }),
        });
        marker.on('add', () => L.DomEvent.disableClickPropagation(marker.getElement()));
        return marker;
    }

    function setupTaskMap(element) {
        const data = JSON.parse(element.dataset.map);
        // Beim Messen mit dem Lineal würde der Maßstabsbalken die Umrechnung vorwegnehmen
        const map = createMap(element, data.grid, element.dataset.taskMap !== 'number');

        if (element.dataset.taskMap === 'number') {
            const form = element.closest('form');
            const reading = form.querySelector('[data-ruler-reading]');
            map.fitBounds([data.from, data.to], { padding: [50, 50] });
            pin(data.from, 'A', { interactive: false }).addTo(map);
            pin(data.to, 'B', { interactive: false }).addTo(map);
            const ruler = createRuler(map, () => data.scale, (text) => { reading.textContent = text; });
            ruler.layer.addTo(map);
            ruler.reset(.5);
            form.querySelector('[data-ruler-reset]').addEventListener('click', () => ruler.reset(.5));
            return;
        }

        if (element.dataset.taskMap === 'bearing') {
            const dialSize = map.getSize().x < 500 ? 220 : 240;
            // Am Standort genug Rand lassen, damit der ganze Ring sichtbar ist
            const ring = dialSize / 2 + 5;
            const targetIsEast = data.to[1] >= data.from[1];
            map.fitBounds([data.from, data.to], {
                paddingTopLeft: [targetIsEast ? ring : 45, ring],
                paddingBottomRight: [targetIsEast ? 45 : ring, ring],
            });
            createCompass(data.from, dialSize).addTo(map);
            pin(data.from, null, { interactive: false }).addTo(map);
            pin(data.to, 'Ziel', { interactive: false }).addTo(map);
            return;
        }

        map.setView([data.view.lat, data.view.lng], data.view.zoom);

        if (element.dataset.taskMap === 'field') {
            // Der eigene Standort wird bewusst nicht gezeigt, sonst wäre die Orientierung keine Übung mehr
            if (data.from) {
                pin(data.from, 'Start', { interactive: false }).addTo(map);
                map.panInside(data.from, { padding: [50, 50] });
            }
            setupFlag(map, element);
            return;
        }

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

    /**
     * Ein Fähnchen, mit dem sich Benutzer die Zielstelle merken. Es bleibt samt Ausschnitt auf dem Gerät gespeichert,
     * weil Handys die Seite neu laden, wenn man sie länger weglegt.
     */
    function setupFlag(map, element) {
        const tools = element.closest('form').querySelector('[data-flag-tools]');
        const storageKey = element.dataset.flagKey;
        const show = (isSet) => tools.querySelectorAll('[data-flag-set]').forEach((part) => { part.hidden = (part.dataset.flagSet === 'yes') !== isSet; });
        const save = () => {
            if (!map.hasLayer(flag)) return;
            const [at, centre] = [flag.getLatLng(), map.getCenter()];
            try {
                localStorage.setItem(storageKey, JSON.stringify({ at: [at.lat, at.lng], centre: [centre.lat, centre.lng], zoom: map.getZoom() }));
            } catch { /* Dann hält das Fähnchen nur bis zum nächsten Laden */ }
        };
        const flag = createHandle(map, 'Dein Fähnchen', flagIcon(), 900, save);
        const place = (position) => {
            flag.setLatLng(position).addTo(map);
            show(true);
            save();
        };

        try {
            const { at, centre, zoom } = JSON.parse(localStorage.getItem(storageKey)) ?? {};
            if ([...at ?? [], ...centre ?? [], zoom].filter(Number.isFinite).length === 5) {
                map.setView(centre, zoom, { animate: false });
                place(at);
            }
        } catch { /* Ohne gespeichertes Fähnchen beginnt die Karte wie eingestellt */ }

        // Steht es schon, bewegt es nur noch Ziehen, sonst verrutscht es bei jeder versehentlichen Berührung
        let tap;
        map.on('click', ({ latlng }) => {
            clearTimeout(tap);
            // Doppeltippen vergrößert die Karte und soll kein Fähnchen setzen
            tap = setTimeout(() => { if (!map.hasLayer(flag)) place(latlng); }, 300);
        });
        map.on('dblclick', () => clearTimeout(tap));
        map.on('moveend', save);
        tools.querySelector('[data-flag-place]').addEventListener('click', () => place(map.getCenter()));
        tools.querySelector('[data-flag-find]').addEventListener('click', () => map.setView(flag.getLatLng(), map.getZoom()));
        tools.querySelector('[data-flag-remove]').addEventListener('click', () => {
            flag.remove();
            show(false);
            try {
                localStorage.removeItem(storageKey);
            } catch { /* Dann war auch nichts gespeichert */ }
        });
    }

    /* ---------- Freie Karte ---------- */

    function setupPracticeMap(section) {
        const find = (name) => section.querySelector(`[data-${name}]`);
        const element = find('practice-map');
        const buttons = [...section.querySelectorAll('[data-scale]')];
        const fixedScales = buttons.map((button) => Number(button.dataset.scale));
        const storageKey = 'freie-karte';
        // CSS rechnet mit 96 Pixeln je Zoll, das ist auf jedem Gerät die beste verfügbare Annahme
        const metresPerPixel = 0.0254 / 96;
        // Nur ohne feste Zoomstufen lässt sich ein Maßstab genau treffen
        const map = createMap(element, 'utmref', false, { zoomSnap: 0, zoomDelta: .5, minZoom: 6 });

        let start = { ...JSON.parse(element.dataset.practiceMap), scale: fixedScales[0] };
        try {
            const saved = JSON.parse(localStorage.getItem(storageKey));
            if ([saved?.lat, saved?.lng, saved?.scale].every(Number.isFinite)) start = saved;
        } catch { /* Ohne gespeicherten Ausschnitt geht es am Startpunkt los */ }
        const zoomFor = (scale, lat) =>
            Math.log2((2 * Math.PI * L.CRS.Earth.R * Math.cos((lat * Math.PI) / 180)) / (256 * scale * metresPerPixel));
        map.setView([start.lat, start.lng], zoomFor(start.scale, start.lat));

        let scale = start.scale;
        const updateScale = () => {
            const exact = (2 * Math.PI * L.CRS.Earth.R * Math.cos((map.getCenter().lat * Math.PI) / 180))
                / (256 * 2 ** map.getZoom() * metresPerPixel);
            // Beim Verschieben nach Norden oder Süden ändert er sich minimal, das soll niemand sehen
            const fixed = fixedScales.find((candidate) => Math.abs(exact / candidate - 1) < .01);
            const digits = 10 ** Math.max(Math.floor(Math.log10(exact)) - 2, 0);
            scale = fixed ?? Math.round(exact / digits) * digits;
            find('scale-reading').textContent = `1:${scale.toLocaleString('de-DE')}`;
            buttons.forEach((button) => button.setAttribute('aria-pressed', Number(button.dataset.scale) === fixed));
            // Gedruckte Karten in diesen Maßstäben haben ein Gitter mit 1 km Abstand
            map.gridStep = fixed ? 1000 : undefined;
            map.redrawGrid();
            ruler.draw();
        };
        const ruler = createRuler(map, () => scale, (text, metres) => {
            find('ruler-reading').textContent = text;
            find('ruler-distance').textContent = `${Math.round(metres).toLocaleString('de-DE')} m`;
        });

        const compassLayer = L.layerGroup();
        const showPosition = () => {
            const position = stand.getLatLng();
            compass.setLatLng(position);
            const { lat, lng } = position.wrap();
            find('compass-position').textContent = Math.abs(lat) < 80 ? Utmref.format(lat, lng, 4) : '';
        };
        const compass = createCompass(map.getCenter(), 220, (angle) => {
            find('compass-angle').textContent = `${Math.round(angle) % 360}°`;
        }).addTo(compassLayer);
        const stand = createHandle(map, 'Standort des Kompasses', handleIcon('#b92a24'), 900, showPosition).addTo(compassLayer);
        map.on('click', ({ latlng }) => {
            // Ist das Lineal zu sehen, gehört der Klick ihm
            if (!map.hasLayer(compassLayer) || map.hasLayer(ruler.layer)) return;
            stand.setLatLng(latlng);
            showPosition();
        });
        const centreCompass = () => {
            stand.setLatLng(map.getCenter());
            showPosition();
        };

        const flagLayer = L.layerGroup();
        const flagKey = `${storageKey}-faehnchen`;
        const showFlag = () => {
            const { lat, lng } = flag.getLatLng().wrap();
            find('flag-position').textContent = Math.abs(lat) < 80 ? Utmref.format(lat, lng, 4) : '';
            try {
                localStorage.setItem(flagKey, JSON.stringify([lat, lng]));
            } catch { /* Dann hält es nur bis zum nächsten Laden */ }
        };
        const flag = createHandle(map, 'Dein Fähnchen', flagIcon(), 800, showFlag).addTo(flagLayer);
        const placeFlag = (position) => {
            flag.setLatLng(position);
            showFlag();
        };
        find('flag-find').addEventListener('click', () => map.setView(flag.getLatLng(), map.getZoom()));

        const tools = {
            // Unterhalb der Mitte, damit der Kompass das Lineal nicht verdeckt
            ruler: [ruler.layer, () => ruler.reset(.85)],
            compass: [compassLayer, centreCompass],
            flag: [flagLayer, () => placeFlag(map.getCenter())],
        };
        const positionLayer = L.layerGroup();
        const updateCheck = () => {
            const layers = [...Object.values(tools).map(([layer]) => layer), positionLayer];
            find('check').hidden = !layers.some((layer) => map.hasLayer(layer));
        };
        const showTool = (name, show) => {
            const [layer] = tools[name];
            if (show) layer.addTo(map);
            else layer.remove();
            section.querySelector(`[data-tool="${name}"]`).setAttribute('aria-pressed', show);
            section.querySelectorAll(`[data-for="${name}"]`).forEach((part) => { part.hidden = !show; });
            updateCheck();
        };
        section.querySelectorAll('[data-tool]').forEach((button) => {
            const name = button.dataset.tool;
            const [layer, reset] = tools[name];
            button.addEventListener('click', () => {
                const show = !map.hasLayer(layer);
                showTool(name, show);
                if (show) reset();
                else if (name === 'flag') {
                    try {
                        localStorage.removeItem(flagKey);
                    } catch { /* Dann war auch nichts gespeichert */ }
                }
            });
        });
        try {
            const saved = JSON.parse(localStorage.getItem(flagKey));
            if (saved?.length === 2 && saved.every(Number.isFinite)) {
                showTool('flag', true);
                placeFlag(saved);
            }
        } catch { /* Ohne gespeichertes Fähnchen bleibt es ausgeblendet */ }
        setupOwnPosition(section, map, positionLayer, updateCheck);
        section.querySelectorAll('[data-reset]').forEach((button) => {
            button.addEventListener('click', tools[button.dataset.reset][1]);
        });
        buttons.forEach((button) => button.addEventListener('click', () => {
            map.setZoom(zoomFor(Number(button.dataset.scale), map.getCenter().lat));
        }));

        map.on('moveend', () => {
            updateScale();
            const { lat, lng } = map.getCenter().wrap();
            try {
                localStorage.setItem(storageKey, JSON.stringify({ lat, lng, scale }));
            } catch { /* Dann beginnt der nächste Besuch wieder am Startpunkt */ }
        });
        updateScale();
    }

    /** Zeigt den Standort des Geräts und führt ihn nach, bis der Knopf wieder ausgeschaltet wird. */
    function setupOwnPosition(section, map, layer, onChange) {
        const find = (name) => section.querySelector(`[data-${name}]`);
        const button = find('locate');
        const status = find('position-status');
        const centre = find('position-centre');
        const parts = section.querySelectorAll('[data-for="position"]');
        const circle = L.circle([0, 0], { radius: 0, interactive: false, color: '#1f6f9f', weight: 1, fillOpacity: .12 }).addTo(layer);
        const dot = L.circleMarker([0, 0], { radius: 8, interactive: false, color: '#fff', weight: 3, fillColor: '#1f6f9f', fillOpacity: 1 }).addTo(layer);
        const follow = find('follow');
        let watch = null;
        let following = false;

        const setFollowing = (on) => {
            following = on;
            follow.setAttribute('aria-pressed', on);
            if (on) map.panTo(dot.getLatLng());
        };
        const say = (text, isError = false) => {
            status.className = isError ? 'error' : 'reading';
            status.textContent = text;
        };
        const stop = () => {
            navigator.geolocation?.clearWatch(watch);
            watch = null;
            setFollowing(false);
            layer.remove();
            button.setAttribute('aria-pressed', false);
            parts.forEach((part) => { part.hidden = true; });
            centre.hidden = true;
            onChange();
        };
        const show = ({ coords }) => {
            // Eine letzte Meldung kann noch nach dem Ausschalten eintreffen
            if (watch === null) return;
            const position = [coords.latitude, coords.longitude];
            circle.setLatLng(position).setRadius(coords.accuracy);
            dot.setLatLng(position);
            if (!map.hasLayer(layer)) {
                layer.addTo(map);
                map.panTo(position);
                parts.forEach((part) => { part.hidden = false; });
                centre.hidden = false;
                onChange();
            } else if (following && map.latLngToContainerPoint(position).distanceTo(map.getSize().divideBy(2)) > 15) {
                // Kleine GPS-Schwankungen sollen die Karte nicht zittern lassen
                map.panTo(position);
            }
            say(`Mein Standort: auf ± ${Math.round(coords.accuracy).toLocaleString('de-DE')} m genau`);
            find('own-position').textContent = Math.abs(coords.latitude) < 80 ? Utmref.format(...position, 4) : '';
        };
        const fail = (error) => {
            if (watch === null) return;
            if (error.code === 1) {
                stop();
                status.parentElement.hidden = false;
                say(blockedLocationHelp(error), true);
            } else if (!map.hasLayer(layer)) {
                say('Noch kein Standort gefunden. Schalte GPS ein und geh möglichst unter freien Himmel, die Suche läuft weiter.');
            }
        };

        button.addEventListener('click', () => {
            if (watch !== null) {
                stop();
                return;
            }
            status.parentElement.hidden = false;
            if (!window.isSecureContext || !navigator.geolocation) {
                say('Die Standortabfrage funktioniert nur über eine sichere Verbindung (https). Sag bitte deinem Admin Bescheid.', true);
                return;
            }
            button.setAttribute('aria-pressed', true);
            say('Standort wird bestimmt …');
            watch = navigator.geolocation.watchPosition(show, fail, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
        });
        find('position-centre-button').addEventListener('click', () => map.panTo(dot.getLatLng()));
        follow.addEventListener('click', () => setFollowing(!following));
        // Wer die Karte selbst verschiebt, will sich woanders umsehen
        map.on('dragstart', () => setFollowing(false));
        find('flag-find').addEventListener('click', () => setFollowing(false));
    }

    /* ---------- Geländeaufgabe mit GPS ---------- */

    /** Wartet bis zu 20 Sekunden auf eine genaue Position und liefert sonst die beste gemessene. */
    function locate(onProgress) {
        const goodEnough = 10;
        return new Promise((resolve, reject) => {
            let best = null;
            let watch = null;
            let timer = null;
            const finish = (error) => {
                clearTimeout(timer);
                navigator.geolocation.clearWatch(watch);
                if (best) resolve(best);
                else reject(error ?? { code: 3 });
            };
            timer = setTimeout(finish, 20000);
            watch = navigator.geolocation.watchPosition(({ coords }) => {
                if (!best || coords.accuracy < best.accuracy) best = coords;
                onProgress(best.accuracy);
                if (best.accuracy <= goodEnough) finish();
            }, (error) => {
                // Verweigerte Freigabe ist endgültig, bei allem anderen weiter warten
                if (error.code === 1) finish(error);
            }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
        });
    }

    /** Der Browser meldet jede Sperre gleich, deshalb die möglichen Ursachen eingrenzen. */
    function blockedLocationHelp(error) {
        if (window.self !== window.top) {
            return 'In einem eingebetteten Fenster gibt der Browser den Standort nicht heraus. Öffne diese Seite in einem eigenen Browser-Tab.';
        }
        if ((document.permissionsPolicy ?? document.featurePolicy)?.allowsFeature('geolocation') === false) {
            return 'Der Server verbietet die Standortabfrage (Permissions-Policy). Sag bitte deinem Admin Bescheid.';
        }
        const system = /Android/.test(navigator.userAgent)
            ? 'Android-Einstellungen → Standort → App-Berechtigungen → dein Browser'
            : /iPhone|iPad/.test(navigator.userAgent)
                ? 'iPhone-Einstellungen → Datenschutz & Sicherheit → Ortungsdienste → dein Browser'
                : 'Einstellungen deines Geräts → Datenschutz → Standort → dein Browser';
        return 'Dein Browser gibt den Standort nicht heraus. Oft fehlt die Freigabe für den Browser selbst: '
            + `${system}. Prüfe auch die Freigabe für diese Seite im Browser und lade die Seite danach neu. `
            + `(Meldung: ${error.message || 'keine'})`;
    }

    /**
     * Holt ein frisches Formular-Token, weil nach einem langen Marsch die Sitzung abgelaufen sein kann.
     * Liefert false, wenn der Benutzer abgemeldet ist; die Anmeldung führt danach hierher zurück.
     */
    async function refreshToken(form) {
        const response = await fetch(window.location.href, { cache: 'no-store' });
        if (response.redirected) {
            window.location.reload();
            return false;
        }
        if (!response.ok) throw new Error(`Status ${response.status}`);
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        form.elements._token.value = page.querySelector('[data-field-task] [name="_token"]').value;
        return true;
    }

    function setupFieldTask(form) {
        const button = form.querySelector('button:not([type="button"])');
        const status = form.querySelector('[data-field-status]');
        const say = (text, isError = true) => {
            form.querySelector('[data-field-error]')?.remove();
            status.hidden = false;
            status.className = isError ? 'error' : 'help';
            status.textContent = text;
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (!window.isSecureContext || !navigator.geolocation) {
                say('Die Standortabfrage funktioniert nur über eine sichere Verbindung (https). Sag bitte deinem Admin Bescheid.');
                return;
            }
            button.disabled = true;
            try {
                say('Verbindung wird geprüft …', false);
                if (!await refreshToken(form)) return;
            } catch {
                say('Keine Verbindung zum Server. Bleib am Ziel und versuch es gleich noch einmal. Das kostet keine Punkte.');
                button.disabled = false;
                return;
            }
            try {
                say('Standort wird bestimmt, bleib bitte stehen …', false);
                const position = await locate((accuracy) => say(`Standort wird bestimmt, bleib bitte stehen … (±\u00a0${Math.round(accuracy)}\u00a0m)`, false));
                form.elements.lat.value = position.latitude;
                form.elements.lng.value = position.longitude;
                form.elements.accuracy.value = position.accuracy;
                form.submit();
            } catch (error) {
                say(error.code === 1
                    ? `${blockedLocationHelp(error)} Das kostet keine Punkte.`
                    : 'Dein Standort ließ sich nicht bestimmen. Schalte GPS ein, geh möglichst unter freien Himmel und versuch es noch einmal.');
                button.disabled = false;
            }
        });
        // Beim Zurückblättern stellt der Browser die Seite mit gesperrtem Knopf wieder her
        window.addEventListener('pageshow', () => { button.disabled = false; });
    }

    /* ---------- Aufgabenformular im Adminbereich ---------- */

    function setupAdminMap(element) {
        const fieldset = element.closest('fieldset');
        const input = (key) => fieldset.querySelector(`[name="config[${key}]"]`);
        const grid = fieldset.querySelector('[name="config[grid]"]');
        const map = createMap(element, grid.value);
        grid.addEventListener('change', () => {
            map.gridMode = grid.value;
            map.redrawGrid();
        });
        const kind = element.dataset.adminMap;
        const points = {
            point: [['lat', 'lng', 'Gesuchter Punkt']],
            bearing: [['from_lat', 'from_lng', 'Standort'], ['to_lat', 'to_lng', 'Ziel']],
            field: [['from_lat', 'from_lng', 'Ausgangspunkt'], ['lat', 'lng', 'Ziel']],
            ruler: [['from_lat', 'from_lng', 'A'], ['to_lat', 'to_lng', 'B']],
        }[kind].map(([latKey, lngKey, text]) => ({ lat: input(latKey), lng: input(lngKey), text, marker: null,
            utmref: fieldset.querySelector(`[data-utmref="${latKey} ${lngKey}"]`),
        }));

        // Bei Geländeaufgaben gibt es den Ausgangspunkt nur, wenn eine Marschrichtung vorgegeben wird
        const activePoints = () => points.filter((point) => !point.lat.closest('[data-mode]')?.disabled);

        const showDistance = () => {
            const [from, to] = points.map((point) => point.marker?.getLatLng());
            if (kind !== 'ruler' || !from || !to) return;
            const metres = map.distance(from, to);
            fieldset.querySelector('[data-distance]').textContent = `Von A nach B sind es ${Math.round(metres).toLocaleString('de-DE')} m Luftlinie, `
                + `das Lineal zeigt ${formatCentimetres(metres, input('scale').value)}. Erlaube bei der Lösung etwas Abweichung, 2 mm auf der Karte sind hier ${input('scale').value / 500} m.`;
        };
        if (kind === 'ruler') input('scale').addEventListener('change', showDistance);

        const show = (point) => {
            if (!activePoints().includes(point)) return;
            const position = [point.lat.valueAsNumber, point.lng.valueAsNumber];
            if (position.some(Number.isNaN)) return;
            point.utmref.value = Utmref.format(...position);
            point.utmref.setCustomValidity('');
            if (point.marker) {
                point.marker.setLatLng(position);
                showDistance();
                return;
            }
            point.marker = pin(position, point.text, { draggable: true }).addTo(map);
            point.marker.on('dragend', () => write(point, point.marker.getLatLng()));
            showDistance();
        };
        const write = (point, position) => {
            const wrapped = position.wrap();
            point.lat.value = wrapped.lat.toFixed(6);
            point.lng.value = wrapped.lng.toFixed(6);
            show(point);
        };

        if (!input('view_zoom')) {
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

        const focusPoints = (position) => {
            const markers = activePoints().filter((point) => point.marker).map((point) => point.marker.getLatLng());
            if (markers.length === 2) {
                map.fitBounds(markers, { padding: [60, 60] });
            } else if (map.getZoom() < 13) {
                map.setView(position, 13, { animate: false });
                // Aus der Mitte rücken, sonst verriete der Startausschnitt die Lösung
                if (kind === 'point') map.panBy([110, 70], { animate: false });
            } else {
                map.panInside(position, { padding: [60, 60] });
            }
        };

        const mode = fieldset.querySelector('[name="config[mode]"]');
        const updateMode = () => {
            fieldset.querySelectorAll('[data-mode]').forEach((optional) => {
                optional.disabled = mode.value !== optional.dataset.mode;
                optional.hidden = optional.disabled;
            });
            points.forEach((point) => {
                if (activePoints().includes(point)) {
                    show(point);
                } else {
                    point.marker?.remove();
                    point.marker = null;
                }
            });
        };
        if (mode) {
            updateMode();
            mode.addEventListener('change', updateMode);
        }

        points.forEach((point) => {
            show(point);
            [point.lat, point.lng].forEach((field) => field.addEventListener('change', () => show(point)));
            point.utmref.addEventListener('change', () => {
                const position = point.utmref.value.trim() ? Utmref.parse(point.utmref.value) : null;
                if (position) {
                    write(point, L.latLng(position));
                    focusPoints(position);
                } else {
                    point.utmref.setCustomValidity(point.utmref.value.trim() ? 'Bitte vollständig angeben, zum Beispiel 32U ME 12345 67890' : '');
                    point.utmref.reportValidity();
                }
            });
        });
        if (['bearing', 'ruler'].includes(kind) && points.every((point) => point.marker)) focusPoints();

        map.on('click', (event) => {
            const active = activePoints();
            const free = active.find((point) => !point.marker);
            // Bei zwei Punkten nur noch verschieben, sonst wäre unklar, welcher gemeint ist
            if (free) write(free, event.latlng);
            else if (active.length === 1) write(active[0], event.latlng);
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
                if (active && element && !element.closest('[hidden]') && !element.dataset.ready) {
                    element.dataset.ready = '1';
                    setupAdminMap(element);
                }
            });
        };
        form.querySelectorAll('[data-toggles]').forEach((checkbox) => checkbox.addEventListener('change', () => {
            const fields = document.getElementById(checkbox.dataset.toggles);
            fields.hidden = !checkbox.checked;
            fields.disabled = !checkbox.checked;
            update();
        }));
        type.addEventListener('change', update);
        update();
    }

    /* ---------- Bewegung ---------- */

    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /** Ruft step mit 0 bis 1 auf, zum Ende hin langsamer */
    function animate(duration, step) {
        const start = performance.now();
        const frame = (now) => {
            const share = Math.min(Math.max((now - start) / duration, 0), 1);
            step(1 - (1 - share) ** 3);
            if (share < 1) requestAnimationFrame(frame);
        };
        requestAnimationFrame(frame);
    }

    /** Die Nadel pendelt sich ein wie bei einem echten Kompass und folgt dann dem Mauszeiger */
    function swingNeedle(dial, element) {
        let angle = -70;
        let target = 42;
        let speed = 0;
        let running = false;
        const frame = () => {
            speed = (speed + (norm(target - angle + 180) - 180) * .012) * .955;
            angle += speed;
            dial.setAngle(angle);
            running = Math.abs(speed) > .02 || Math.abs(norm(target - angle + 180) - 180) > .1;
            if (running) requestAnimationFrame(frame);
        };
        const start = () => {
            if (running) return;
            running = true;
            requestAnimationFrame(frame);
        };
        window.addEventListener('pointermove', (event) => {
            if (event.pointerType !== 'mouse') return;
            const box = element.getBoundingClientRect();
            const [x, y] = [event.clientX - box.x - box.width / 2, event.clientY - box.y - box.height / 2];
            if (Math.hypot(x, y) < 20) return;
            target = (Math.atan2(x, -y) * 180) / Math.PI;
            start();
        });
        start();
    }

    /** Lässt die Fahne vom letzten Stand zum neuen hinaufwandern */
    function climb(element) {
        const ridge = element.querySelector('.way').getAttribute('points').split(' ').map((point) => point.split(',').map(Number));
        const to = Number(element.dataset.ascent);
        let from = 0;
        try {
            from = Math.min(Number(sessionStorage.getItem('ascent')) || 0, to);
            sessionStorage.setItem('ascent', to);
        } catch { /* Ohne Speicher beginnt der Weg eben unten */ }
        if (from === to) return;
        animate(1800, (share) => {
            const position = (from + (to - from) * share) * (ridge.length - 1);
            const index = Math.min(Math.floor(position), ridge.length - 2);
            const [x, y] = [0, 1].map((axis) => ridge[index][axis] + (ridge[index + 1][axis] - ridge[index][axis]) * (position - index));
            element.style.setProperty('--x', `${x}%`);
            element.style.setProperty('--y', `${y}%`);
        });
    }

    /** Konfetti fliegt aus der Mitte des Elements. Im Vollbild muss es im Dialog liegen, sonst verdeckt er es. */
    function throwConfetti(source, { peak = false, parent = document.body } = {}) {
        const colors = ['#f6c630', '#b92a24', '#7fb069', '#1f658f', '#fff'];
        const layer = document.createElement('div');
        layer.className = 'confetti';
        layer.setAttribute('aria-hidden', 'true');
        const origin = source.getBoundingClientRect();
        const flights = Array.from({ length: peak ? 110 : 40 }, (_, index) => {
            const piece = document.createElement('i');
            piece.style.background = colors[index % colors.length];
            piece.style.left = `${origin.x + origin.width / 2}px`;
            piece.style.top = `${origin.y + origin.height / 2}px`;
            layer.append(piece);
            const direction = Math.random() * 2 * Math.PI;
            const reach = (peak ? 160 : 90) + Math.random() * (peak ? 420 : 200);
            const [x, y] = [Math.cos(direction) * reach, Math.sin(direction) * reach * .7 - 80];
            return [piece, x, y];
        });
        parent.append(layer);
        Promise.all(flights.map(([piece, x, y]) => piece.animate([
            { transform: 'translate(0, 0) rotate(0)', opacity: 1 },
            { transform: `translate(${x}px, ${y}px) rotate(${x * 2}deg)`, opacity: 1, offset: .35, easing: 'ease-in' },
            { opacity: 1, offset: .75 },
            { transform: `translate(${x * 1.15}px, ${y + 420}px) rotate(${x * 5}deg)`, opacity: 0 },
        ], { duration: 1500 + Math.random() * 900, easing: 'cubic-bezier(.1, .8, .3, 1)', fill: 'forwards' }).finished)).catch(() => {}).finally(() => layer.remove());
    }

    /** Vollbildfeier für ein neues Abzeichen, der Server liefert sie nur direkt nach dem Lösen mit */
    function openParty(dialog) {
        dialog.showModal();
        // Der Fokus auf „Weiter“ scrollt auf kleinen Bildschirmen am Abzeichen vorbei
        dialog.scrollTop = 0;
        if (calm) return;
        const burst = () => dialog.open && dialog.querySelectorAll('.party-medal').forEach((medal) => throwConfetti(medal, { peak: true, parent: dialog }));
        // Das Abzeichen landet nach gut einer Sekunde
        [1000, 2100, 3300].forEach((delay) => setTimeout(burst, delay));
    }

    /* ---------- Start ---------- */

    if (!calm) {
        document.querySelectorAll('[data-count-from]').forEach((element) => {
            const [from, to] = [Number(element.dataset.countFrom), Number(element.textContent)];
            animate(900, (share) => { element.textContent = Math.round(from + (to - from) * share); });
        });
        document.querySelectorAll('[data-ascent]').forEach(climb);
        if (window.matchMedia('(hover: none)').matches) {
            // Ohne Maus bewegen sich die Bilder der Kategorien einmal, sobald sie ganz zu sehen sind
            const observer = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target }) => {
                if (!isIntersecting) return;
                target.closest('.category').classList.add('play');
                observer.unobserve(target);
            }), { threshold: 1 });
            document.querySelectorAll('.category .picture').forEach((picture) => observer.observe(picture));
        }
        document.querySelectorAll('[data-celebrate="solved"]').forEach((element) => throwConfetti(element.querySelector('.gain')));
    }
    document.querySelectorAll('[data-party]').forEach(openParty);

    document.querySelectorAll('[data-dial-preview]').forEach((element) => {
        const dial = createDial();
        dial.setAngle(42);
        element.append(dial.root);
        if (!calm) swingNeedle(dial, element);
    });
    document.querySelectorAll('[data-task-map]').forEach(setupTaskMap);
    document.querySelectorAll('[data-practice]').forEach(setupPracticeMap);
    document.querySelectorAll('[data-field-task]').forEach(setupFieldTask);
    document.querySelectorAll('[data-task-form]').forEach(setupTaskForm);
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                button.textContent = 'Kopiert';
                setTimeout(() => { button.textContent = 'Link kopieren'; }, 2000);
            } catch {
                // Ohne HTTPS gibt der Browser die Zwischenablage nicht frei
                window.prompt('Link zum Kopieren:', button.dataset.copy);
            }
        });
    });
    document.querySelectorAll('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));
    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    // Muss nach data-confirm stehen, damit ein Abbruch der Rückfrage erkannt wird
    document.querySelectorAll('[data-fresh-token]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (event.defaultPrevented) return;
            event.preventDefault();
            try {
                if (await refreshToken(form)) form.submit();
            } catch {
                window.alert('Keine Verbindung zum Server. Versuch es gleich noch einmal.');
            }
        });
    });
})();
