@props(['name', 'label', 'value' => null, 'type' => 'text', 'help' => null, 'id' => null])
{{-- name in Punktschreibweise, z. B. config.lat --}}
@php
    $id ??= 'f-'.str_replace('.', '-', $name);
    $html = preg_replace('/\.([^.]+)/', '[$1]', $name);
    $current = $type === 'password' ? null : old($name, $value);
    $describedBy = trim(($help ? "$id-help " : '').($errors->has($name) ? "$id-error" : ''));
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $html }}" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['rows' => 4]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $html }}" type="{{ $type }}" value="{{ $current }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes }}>
    @endif
    @if ($help)
        <p class="help" id="{{ $id }}-help">{{ $help }}</p>
    @endif
    @error($name)
        <p class="error" id="{{ $id }}-error">{{ $message }}</p>
    @enderror
</div>
