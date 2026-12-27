@php
    $title = $leaderboard->exists ? 'Bestenliste bearbeiten' : 'Neue Bestenliste';
    $chosen = $errors->any() ? (array) old('users') : $chosen;
@endphp
<x-layout :$title>
    <p class="back"><a href="{{ route('admin.leaderboards.index') }}">Bestenlisten</a></p>
    <h1>{{ $title }}</h1>

    <form class="card" method="post" action="{{ $leaderboard->exists ? route('admin.leaderboards.update', $leaderboard) : route('admin.leaderboards.store') }}">
        @csrf @if ($leaderboard->exists) @method('PUT') @endif
        <x-field name="title" label="Titel" :value="$leaderboard->title" maxlength="255" placeholder="z. B. Lehrgang Frühjahr" help="Steht als Überschrift auf der geteilten Seite." required />
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked($errors->any() ? old('is_active') : $leaderboard->is_active)> Link ist an</label>
        <label class="check"><input type="checkbox" name="requires_login" value="1" @checked($errors->any() ? old('requires_login') : $leaderboard->requires_login)> Nur für angemeldete Benutzer (sonst reicht der Link)</label>
        <label class="check"><input type="checkbox" name="shows_overall" value="1" @checked($errors->any() ? old('shows_overall') : $leaderboard->shows_overall)> Platz unter allen Teilnehmern mit anzeigen</label>
        <fieldset>
            <legend>Personen</legend>
            @error('users') <p class="error">{{ $message }}</p> @enderror
            @error('users.*') <p class="error">{{ $message }}</p> @enderror
            <div class="people">
                @foreach ($users as $user)
                    <label class="check"><input type="checkbox" name="users[]" value="{{ $user->id }}" @checked(in_array($user->id, $chosen))> <span>{{ $user->name }} <small>{{ (int) $user->solutions_sum_points }} Punkte</small></span></label>
                @endforeach
            </div>
        </fieldset>
        <button class="button">Speichern</button>
    </form>
</x-layout>
