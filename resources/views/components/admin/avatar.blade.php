@props(['name', 'size' => 36, 'photo' => null])
@php
    $initials = collect(preg_split('/\s+/', trim($name)))->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
@if ($photo)
    <img {{ $attributes->merge(['class' => 'avatar avatar--img']) }} src="{{ $photo }}" alt="{{ $name }}" style="--size: {{ $size }}px">
@else
    <span {{ $attributes->merge(['class' => 'avatar']) }} style="--size: {{ $size }}px">{{ $initials }}</span>
@endif
