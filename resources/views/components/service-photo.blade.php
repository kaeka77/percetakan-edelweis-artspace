@props(['kind', 'alt' => '', 'eager' => false])

@php
    $isUpload = str_starts_with($kind, 'store-media/');
    $stockPhoto = match ($kind) {
        'sablon' => 'service-screen-printing.webp',
        'desain' => 'service-design.webp',
        default => 'service-printing.webp',
    };
    $photoUrl = $isUpload ? route('store.photo', basename($kind)) : asset('media/'.$stockPhoto);
@endphp

<div {{ $attributes->class(['service-photo']) }}>
    <img src="{{ $photoUrl }}" alt="{{ $isUpload ? $alt : '' }}" @unless($eager) loading="lazy" @endunless decoding="async">
</div>
