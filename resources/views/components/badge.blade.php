@props(['peak', 'reached' => true])
@php
    $badge = App\Support\Badges::ALL[$peak];
    $height = App\Support\Ascent::PEAKS[$peak];
    // Dasselbe Abzeichen kann mehrmals auf einer Seite stehen
    $clip = 'badge-'.Str::random(8);
@endphp
<svg viewBox="0 0 200 212" role="img" aria-label="{{ $reached ? "Abzeichen {$badge['title']}" : 'Geheimes Abzeichen' }}" {{ $attributes->class(['badge', 'locked' => ! $reached]) }}>
    <clipPath id="{{ $clip }}"><circle cx="100" cy="100" r="82"/></clipPath>
    <circle class="badge-edge" cx="100" cy="100" r="97"/>
    <circle class="badge-rim" cx="100" cy="100" r="89.500"/>
    <g clip-path="url(#{{ $clip }})">{{-- Bis zum Gipfel bleibt das Motiv geheim, auch im Quelltext --}}@include('components.badge.'.($reached ? $badge['picture'] : 'geheim'))</g>
    <circle class="badge-line" cx="100" cy="100" r="82"/>
    <path class="badge-fold" d="M34 172L18 164V194L34 200ZM166 172L182 164V194L166 200Z"/>
    <path class="badge-ribbon" d="M30 164Q100 186 170 164V194Q100 216 30 194Z"/>
    <text x="100" y="197">{{ $height }} m</text>
</svg>
