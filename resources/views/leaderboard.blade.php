<x-layout :$title>
    <h1>{{ $title }}</h1>
    <x-ranking-ascent :$ranking />
    <section class="card">
        <ol class="ranking standings">
            @foreach ($ranking as ['rank' => $rank, 'user' => $user, 'points' => $points, 'badges' => $badges])
                <li>
                    <span @class(['rank', 'top' => $rank <= 3])><span class="sr-only">Platz </span>{{ $rank }}</span>
                    <strong class="ranking-name">{{ $user->name }}@if ($overall) <small>Platz {{ $overall[$user->id] }} von {{ count($overall) }} insgesamt</small>@endif</strong>
                    <span class="points">{{ $points }} {{ $points === 1 ? 'Punkt' : 'Punkte' }} <small>{{ $badges }} Abzeichen</small></span>
                </li>
            @endforeach
        </ol>
    </section>
</x-layout>
