@props(['seed', 'solved', 'total'])
{{-- Berg aus Höhenlinien, mit dem Fortschritt von unten nach oben ausgemalt. Die Form hängt nur von seed ab. --}}
@php
    $rings = max(6, min($total, 10));
    $filled = $solved > 0 ? max(1, intdiv($solved * $rings, $total)) : 0;
    $tints = [[190, 217, 168], [240, 220, 140], [205, 145, 80]];
    $tint = function (float $level) use ($tints) {
        [$from, $to, $share] = $level < .5 ? [$tints[0], $tints[1], $level * 2] : [$tints[1], $tints[2], $level * 2 - 1];

        return 'rgb('.implode(' ', array_map(fn ($a, $b) => round($a + ($b - $a) * $share), $from, $to)).')';
    };
    $shape = function (int $ring) use ($rings, $seed) {
        $size = 1 - $ring / $rings * .88;
        $points = [];
        for ($step = 0; $step < 48; $step++) {
            $angle = 2 * M_PI * $step / 48;
            $bend = 1 + .13 * sin(2 * $angle + $seed * 1.7) + .08 * sin(3 * $angle + $seed * 2.9 + $ring * .18) + .035 * sin(5 * $angle + $seed * 4.1 + $ring * .5);
            $points[] = round(60 + cos($seed * 2.4) * 11 * (1 - $size) + cos($angle) * 54 * $size * $bend / 1.12, 1)
                .' '.round(45 + sin($seed * 2.4) * 8 * (1 - $size) + sin($angle) * 40 * $size * $bend / 1.12, 1);
        }

        return 'M'.implode('L', $points).'Z';
    };
@endphp
<svg {{ $attributes->class(['hill', 'complete' => $solved === $total]) }} viewBox="0 0 120 90" aria-hidden="true">
    @for ($ring = 0; $ring < $rings; $ring++)
        <path d="{{ $shape($ring) }}" @if ($ring < $filled) style="fill: {{ $tint($rings > 1 ? $ring / ($rings - 1) : 1) }}" @endif/>
    @endfor
    @if ($solved === $total)
        <g transform="translate({{ round(60 + cos($seed * 2.4) * 10, 1) }} {{ round(45 + sin($seed * 2.4) * 7, 1) }})"><path class="pole" d="M0 0V-22"/><path class="flag" d="M0 -22 L15 -17 L0 -12Z"/></g>
    @endif
</svg>
