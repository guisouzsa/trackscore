{{-- Logo oficial: estrela facetada. Único ponto de uso da marca na aplicação. --}}
@props(['word' => true, 'size' => 30, 'white' => false])
@php
    $dark = $white ? '#DCE8FF' : '#0A1F44';
    $light = $white ? '#FFFFFF' : '#1F5FD6';
@endphp
<span {{ $attributes->class(['logo', 'logo-white' => $white]) }}>
    <svg class="logo-mark" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
        <path fill="{{ $dark }}" d="M32,32L24.59,21.81L32,3Z"/>
        <path fill="{{ $light }}" d="M32,32L32,3L39.41,21.81Z"/>
        <path fill="{{ $dark }}" d="M32,32L39.41,21.81L59.58,23.04Z"/>
        <path fill="{{ $light }}" d="M32,32L59.58,23.04L43.98,35.89Z"/>
        <path fill="{{ $dark }}" d="M32,32L43.98,35.89L49.05,55.46Z"/>
        <path fill="{{ $light }}" d="M32,32L49.05,55.46L32,44.60Z"/>
        <path fill="{{ $dark }}" d="M32,32L32,44.60L14.95,55.46Z"/>
        <path fill="{{ $light }}" d="M32,32L14.95,55.46L20.02,35.89Z"/>
        <path fill="{{ $dark }}" d="M32,32L20.02,35.89L4.42,23.04Z"/>
        <path fill="{{ $light }}" d="M32,32L4.42,23.04L24.59,21.81Z"/>
    </svg>
    @if($word)<span class="logo-word">Track Score</span>@else<span class="sr-only">Track Score</span>@endif
</span>
