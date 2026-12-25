<x-layout :title="$category->name">
    <p class="back"><a href="{{ route('categories.index') }}">Alle Kategorien</a></p>
    <h1>{{ $category->name }}</h1>
    @if ($category->description)
        <p class="lead">{{ $category->description }}</p>
    @endif

    @if ($tasks->isEmpty())
        <p class="card">In dieser Kategorie gibt es noch keine Aufgaben.</p>
    @else
        <x-task-list :$tasks />
    @endif
</x-layout>
