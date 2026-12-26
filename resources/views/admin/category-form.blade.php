<x-layout :title="$category->exists ? 'Kategorie bearbeiten' : 'Neue Kategorie'">
    <p class="back"><a href="{{ route('admin.dashboard') }}">Verwaltung</a></p>
    <form class="card medium" method="post"
        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <h1>{{ $category->exists ? 'Kategorie bearbeiten' : 'Neue Kategorie' }}</h1>
        <x-field name="name" label="Name" :value="$category->name" maxlength="255" required />
        <x-field name="description" label="Beschreibung" type="textarea" :value="$category->description" />
        <fieldset>
            <legend>Bild</legend>
            <div class="picture-choice">
                @foreach (App\Models\Category::PICTURES as $picture => $label)
                    <label>
                        <input type="radio" name="picture" value="{{ $picture }}" @checked(old('picture', $category->picture) === $picture) required>
                        <x-category-picture :category="(clone $category)->fill(['picture' => $picture])" />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('picture') <p class="error">{{ $message }}</p> @enderror
        </fieldset>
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
