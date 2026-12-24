/**
 * Umrechnung zwischen geografischen Koordinaten (WGS84), UTM und UTMREF.
 * Gegenstück zu app/Support/Utmref.php, dort stehen die Einzelheiten.
 */
(() => {
    'use strict';

    const BANDS = 'CDEFGHJKLMNPQRSTUVWX';
    const COLUMNS = ['ABCDEFGH', 'JKLMNPQR', 'STUVWXYZ'];
    const ROWS = 'ABCDEFGHJKLMNPQRSTUV';
    const RAD = Math.PI / 180;

    const f = 1 / 298.257223563;
    const n = f / (2 - f);
    const e = Math.sqrt(f * (2 - f));
    const scaledRadius = 0.9996 * (6378137 / (1 + n)) * (1 + n ** 2 / 4 + n ** 4 / 64);
    const alpha = [
        n / 2 - (2 / 3) * n ** 2 + (5 / 16) * n ** 3 + (41 / 180) * n ** 4,
        (13 / 48) * n ** 2 - (3 / 5) * n ** 3 + (557 / 1440) * n ** 4,
        (61 / 240) * n ** 3 - (103 / 140) * n ** 4,
        (49561 / 161280) * n ** 4,
    ];
    const beta = [
        n / 2 - (2 / 3) * n ** 2 + (37 / 96) * n ** 3 - (1 / 360) * n ** 4,
        (1 / 48) * n ** 2 + (1 / 15) * n ** 3 - (437 / 1440) * n ** 4,
        (17 / 480) * n ** 3 - (37 / 840) * n ** 4,
        (4397 / 161280) * n ** 4,
    ];

    const zone = (lng) => Math.min(60, Math.max(1, Math.floor((lng + 180) / 6) + 1));
    const centralMeridian = (z) => z * 6 - 183;

    function toUtm(lat, lng, z) {
        const phi = lat * RAD;
        const lambda = (lng - centralMeridian(z)) * RAD;
        const t = Math.sinh(Math.atanh(Math.sin(phi)) - e * Math.atanh(e * Math.sin(phi)));
        const xi0 = Math.atan2(t, Math.cos(lambda));
        const eta0 = Math.asinh(Math.sin(lambda) / Math.hypot(t, Math.cos(lambda)));
        let xi = xi0;
        let eta = eta0;
        alpha.forEach((a, i) => {
            const k = 2 * (i + 1);
            xi += a * Math.sin(k * xi0) * Math.cosh(k * eta0);
            eta += a * Math.cos(k * xi0) * Math.sinh(k * eta0);
        });
        return [500000 + scaledRadius * eta, scaledRadius * xi];
    }

    function fromUtm(easting, northing, z) {
        const xi = northing / scaledRadius;
        const eta = (easting - 500000) / scaledRadius;
        let xi0 = xi;
        let eta0 = eta;
        beta.forEach((b, i) => {
            const k = 2 * (i + 1);
            xi0 -= b * Math.sin(k * xi) * Math.cosh(k * eta);
            eta0 -= b * Math.cos(k * xi) * Math.sinh(k * eta);
        });
        const psi = Math.atanh(Math.sin(xi0) / Math.cosh(eta0));
        let phi = Math.asin(Math.tanh(psi));
        for (let i = 0; i < 6; i++) phi = Math.asin(Math.tanh(psi + e * Math.atanh(e * Math.sin(phi))));
        return [phi / RAD, centralMeridian(z) + Math.atan2(Math.sinh(eta0), Math.cos(xi0)) / RAD];
    }

    const gridZone = (lat, lng) => zone(lng) + BANDS[Math.min(19, Math.max(0, Math.floor((lat + 80) / 8)))];

    /** Buchstaben des 100-km-Quadrats */
    function square(easting, northing, z) {
        const row = Math.floor(northing / 100000) + (z % 2 === 0 ? 5 : 0);
        return (COLUMNS[(z - 1) % 3][Math.floor(easting / 100000) - 1] ?? '?') + ROWS[((row % 20) + 20) % 20];
    }

    /** Ziffern innerhalb des 100-km-Quadrats, 1 bis 5 Stellen */
    function digits(value, count) {
        const rest = value - Math.floor(value / 100000) * 100000;
        return String(Math.floor(rest / 10 ** (5 - count))).padStart(count, '0');
    }

    function format(lat, lng, count = 5) {
        const z = zone(lng);
        const [easting, northing] = toUtm(lat, lng, z);
        return `${gridZone(lat, lng)} ${square(easting, northing, z)} ${digits(easting, count)} ${digits(northing, count)}`;
    }

    /** Mitte des bezeichneten Quadrats als [Breite, Länge] oder null */
    function parse(value) {
        const m = value.trim().replace(/\s+/g, ' ').toUpperCase()
            .match(/^(\d{1,2}) ?([C-HJ-NP-X]) ?([A-HJ-NP-Z])([A-HJ-NP-V]) ?(\d+)(?: (\d+))?$/);
        if (!m) return null;
        const half = m[5].length / 2;
        const [east, north] = m[6] ? [m[5], m[6]] : [m[5].slice(0, half), m[5].slice(half)];
        const z = Number(m[1]);
        if (east.length !== north.length || east.length > 5 || z < 1 || z > 60) return null;
        const column = COLUMNS[(z - 1) % 3].indexOf(m[3]);
        if (column < 0) return null;

        const size = 10 ** (5 - east.length);
        const row = ROWS.indexOf(m[4]) - (z % 2 === 0 ? 5 : 0);
        const easting = (column + 1) * 100000 + (Number(east) + 0.5) * size;
        const south = BANDS.indexOf(m[2]) * 8 - 80;
        const northEdge = m[2] === 'X' ? 84 : south + 8;
        for (let cycle = -5; cycle <= 5; cycle++) {
            const northing = (row + 20 * cycle) * 100000 + (Number(north) + 0.5) * size;
            if (Math.abs(northing) > 9400000) continue;
            const position = fromUtm(easting, northing, z);
            if (position[0] > south - 1 && position[0] < northEdge + 1) return position;
        }
        return null;
    }

    globalThis.Utmref = { zone, toUtm, fromUtm, gridZone, square, digits, format, parse };
})();
