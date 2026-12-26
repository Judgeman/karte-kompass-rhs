@props(['points'])
@php
    use App\Support\Ascent;
    $ascent = new Ascent($points);
    $ridge = array_map(fn (int $step) => Ascent::ridge($step / 200), range(0, 200));
    $line = implode(' ', array_map(fn (array $point) => implode(',', $point), $ridge));
    [$x, $y] = Ascent::ridge($ascent->progress());
@endphp
{{-- Verzerrt sich mit der Breite, deshalb liegen Beschriftung und Markierungen als HTML darüber --}}
<div class="ascent" data-ascent="{{ round($ascent->progress(), 4) }}" style="--x: {{ $x }}%; --y: {{ $y }}%" aria-hidden="true">
    <svg viewBox="0 0 100 100" preserveAspectRatio="none">
        <path class="far" d="M0 62 C8 52 14 50 21 56 S35 40 44 45 S58 30 67 36 S84 18 100 24 V100 H0Z"/>
        <path class="near" d="M0 78 C10 68 17 70 25 72 S40 56 50 60 S66 44 76 48 S92 34 100 32 V100 H0Z"/>
        <path class="ridge" d="M0 88 L{{ $line }} L100 27 V100 H0Z"/>
        <polyline class="way" points="{{ $line }}"/>
    </svg>
    <svg class="walked" viewBox="0 0 100 100" preserveAspectRatio="none"><polyline points="{{ $line }}"/></svg>
    @foreach (array_keys(Ascent::PEAKS) as $index => $name)
        @php [$left, $top] = Ascent::ridge(($index + 1) / count(Ascent::PEAKS)); @endphp
        <span @class(['peak', 'reached' => isset($ascent->reached()[$name]), 'next' => $name === $ascent->next()])
            style="left: {{ $left }}%; top: {{ $top }}%"><span>{{ $name }}<br>{{ Ascent::PEAKS[$name] }} m</span></span>
    @endforeach
    <svg class="walker" viewBox="-12 -34 24 36"><path d="M0 0V-31"/><path class="flag" d="M0 -31 L18 -25 L0 -19Z"/><circle r="4.5"/></svg>
</div>
