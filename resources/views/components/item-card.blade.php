{{-- Card para itens normalizados vindos das fontes externas (álbum, artista ou música) --}}
@props(['item'])
@php
    $kind = $item['kind'];
    $href = $item['url_local_or_resolve'] ?? '#';
    $title = $kind === 'artist' ? $item['name'] : $item['title'];
    $image = $kind === 'artist' ? ($item['image'] ?? null) : ($item['cover'] ?? null);
    $sub = match ($kind) {
        'artist' => 'Artista',
        'album' => trim(($item['artist'] ?? '').(($item['year'] ?? null) ? ' · '.$item['year'] : ''), ' ·'),
        'track' => trim(($item['artist'] ?? '').(($item['album'] ?? null) ? ' · '.$item['album'] : ''), ' ·'),
    };
    $tag = $kind === 'album' && ($item['type'] ?? 'album') !== 'album' ? \App\Support\Music\Normalizer::typeLabel($item['type']) : null;
@endphp
<a href="{{ $href }}" class="card {{ $kind === 'artist' ? 'round' : '' }}">
    <x-cover :src="$image" :alt="$title" :size="400" :round="$kind === 'artist'">@if($tag)<span class="tag">{{ $tag }}</span>@endif</x-cover>
    <div class="card-title">{{ $title }}</div>
    <div class="card-sub">{{ $sub }}</div>
</a>
