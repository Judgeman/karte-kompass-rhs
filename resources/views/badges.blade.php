@php use App\Support\{Ascent, Badges}; @endphp
<x-layout title="Abzeichen">
    <h1>Abzeichen</h1>
    <p class="lead">
        @if (count($earned) === count(Badges::ALL))
            Du hast alle {{ count(Badges::ALL) }} Abzeichen. Stark!
        @else
            Auf jedem Gipfel wartet ein eigenes Abzeichen. Welches, erfährst du erst oben. Du hast {{ count($earned) }} von {{ count(Badges::ALL) }}.
        @endif
    </p>
    <ul class="grid badges">
        @foreach (Badges::ALL as $peak => $badge)
            <li @class(['card', 'open' => ! isset($earned[$peak])])>
                <x-badge :$peak :reached="isset($earned[$peak])" />
                @isset($earned[$peak])
                    <h2>{{ $badge['title'] }}</h2>
                    <p><strong>{{ $peak }}</strong><br>erreicht am {{ $earned[$peak]->format('d.m.Y') }}</p>
                    <p>{{ $badge['story'] }}</p>
                @else
                    <h2>{{ $peak }}</h2>
                    <p>Noch {{ Ascent::PEAKS[$peak] - $ascent->height() }} Höhenmeter</p>
                @endisset
            </li>
        @endforeach
    </ul>
</x-layout>
