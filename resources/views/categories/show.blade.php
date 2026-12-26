<x-layout :title="$category->name">
    <p class="back"><a href="{{ route('categories.index') }}">Alle Kategorien</a></p>
    <div class="category-head">
        <div>
            <h1>{{ $category->name }}</h1>
            @if ($category->description)
                <p class="lead">{{ $category->description }}</p>
            @endif
        </div>
        <x-category-picture :$category :solved="$tasks->where('solved', true)->count()" :total="$tasks->count()" />
    </div>

    @if ($tasks->isEmpty())
        <p class="card">In dieser Kategorie gibt es noch keine Aufgaben.</p>
    @else
        <x-task-list :$tasks />
    @endif
</x-layout>
