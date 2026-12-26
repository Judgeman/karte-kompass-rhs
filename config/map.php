<?php

return [
    'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'attribution' => env('MAP_ATTRIBUTION', '© OpenStreetMap-Mitwirkende'),
    'max_zoom' => (int) env('MAP_MAX_ZOOM', 19),

    // Damit beginnt die freie Karte: Rotenburg an der Fulda
    'start' => ['lat' => 50.9965, 'lng' => 9.7285],
];
