@props(['src' => null, 'size' => 300, 'alt' => '', 'round' => false, 'label' => null, 'eager' => false])
@php $url = \App\Support\Music\Images::cover($src, $size); @endphp
<div {{ $attributes->class(['cover', 'round' => $round]) }}>
    @if(! $url)<span class="ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($label ?: $alt, 0, 1)) ?: '♪' }}</span>@endif
    @if($url)<img src="{{ $url }}" alt="{{ $alt }}" width="{{ $size }}" height="{{ $size }}" @if(! $eager) loading="lazy" @endif decoding="async" referrerpolicy="no-referrer">@endif
    {{ $slot }}
</div>
