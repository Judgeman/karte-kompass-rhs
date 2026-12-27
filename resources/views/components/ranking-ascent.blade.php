@props(['ranking'])
{{-- Der Aufstieg mit einer Fahne für jeden der ersten drei. Ohne Punkte steht dort niemand. --}}
@php $climbers = $ranking->where('points', '>', 0)->take(3); @endphp
@if ($climbers->isNotEmpty())
    <div class="panorama"><x-ascent :$climbers /></div>
@endif
