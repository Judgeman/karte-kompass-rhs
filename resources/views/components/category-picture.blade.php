@props(['category', 'solved' => 0, 'total' => 0])
<div {{ $attributes->class(['picture']) }}>
    @if ($category->picture === 'hill')
        {{-- Ohne Aufgaben, etwa in der Verwaltung, als leere Vorschau --}}
        <x-hill :seed="$category->id ?? 1" :$solved :total="$total ?: 8" />
    @else
        <x-dynamic-component :component="'picture.'.$category->picture" />
    @endif
</div>
