@props(['slide'])
{{-- Eine Folie im Format 16:9, auf schmalen Bildschirmen als normaler Text. Braucht slides.css. --}}
@php
    $text = trim((string) $slide->body) !== '';
    $aside = trim((string) $slide->aside) !== '';
    $images = $slide->images;
    $parts = (int) $text + (int) $aside + (int) $images->isNotEmpty();
@endphp
<div {{ $attributes->class(['slide', "layout-{$slide->layout}", 'only-images' => $parts === 1 && $images->isNotEmpty()]) }}>
    <div class="slide-page">
        @if ($slide->title)
            <h2 class="slide-title">{{ $slide->title }}</h2>
        @endif
        @if ($parts > 0)
            <div class="slide-content" style="--parts: {{ $parts }}">
                @if ($text)
                    <div class="slide-text">{{ App\Models\Slide::html($slide->body) }}</div>
                @endif
                @if ($aside)
                    <div class="slide-text">{{ App\Models\Slide::html($slide->aside) }}</div>
                @endif
                @if ($images->isNotEmpty())
                    <div class="slide-images">
                        @foreach ($images as $image)
                            <img src="{{ $image->url() }}" alt="{{ $image->alt ?: 'Bild zu „'.$slide->label().'“' }}" width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy">
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
