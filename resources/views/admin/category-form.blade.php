<x-layout :title="$category->exists ? 'Kategorie bearbeiten' : 'Neue Kategorie'">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <form class="card medium" method="post"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <h1>{{ $category->exists ? 'Kategorie bearbeiten' : 'Neue Kategorie' }}</h1>
        <x-field name="name" label="Name" :value="$category->name" maxlength="255" required />
        <x-field name="description" label="Beschreibung" type="textarea" :value="$category->description" />
        <x-field name="position" label="Reihenfolge" type="number" min="0" max="10000" :value="$category->position" help="Kleinere Zahlen stehen weiter vorn" required />
        <button class="button">Speichern</button>
    </form>
    @if ($category->exists)
        <form class="medium" method="post" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Kategorie wirklich löschen?">
            @csrf @method('DELETE')
            <button class="link danger">Kategorie löschen</button>
        </form>
    @endif
</x-layout>
